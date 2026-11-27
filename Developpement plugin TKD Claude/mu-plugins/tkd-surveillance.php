<?php
/**
 * Plugin Name: TKD Surveillance
 * Description: Contrôle le site après chaque mise à jour (WordPress, extensions, thème, version de PHP) : extensions actives, base de données du club, adresses de l'application, shortcodes, tâches automatiques, pages clés, erreurs fatales. Rapport par e-mail et dans Outils → Surveillance du site.
 * Version:     1.0.0
 * Author:      TKD Claira
 *
 * Extension « toujours active » (wp-content/mu-plugins/), indépendante des autres extensions :
 * elle continue de fonctionner et de prévenir même si sp_build ou un add-on plante.
 * Créée le 27/11/2026 (chantier « surveillance des mises à jour », voir sp-build/EVOLUTION.md).
 *
 * Principe :
 *  - après une mise à jour (hook upgrader_process_complete) ou un changement constaté
 *    (version de WordPress, de PHP, d'une extension, du thème, liste des extensions actives),
 *    un contrôle est programmé ~1 minute plus tard (le temps que le site soit rechargé) ;
 *  - le contrôle compare l'état du site à une RÉFÉRENCE (dernier état sans erreur) et fait
 *    des vérifications directes (pages, base de données, erreurs fatales) ;
 *  - rapport : e-mail (contrôles automatiques), page Outils → Surveillance du site,
 *    bandeau rouge dans l'admin en cas d'erreur, test dans Outils → Santé du site.
 * Aucun réglage de WordPress n'est modifié. Pour la retirer : supprimer ce fichier par FTP.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'TKD_Surveillance' ) ) :

final class TKD_Surveillance {

	const VERSION      = '1.0.0';
	const OPT_REF      = 'tkd_surv_reference';      // [contexte => état de référence]
	const OPT_HIST     = 'tkd_surv_historique';     // 20 derniers rapports
	const OPT_EMPR     = 'tkd_surv_empreinte';      // versions constatées au dernier passage
	const OPT_A_LANCER = 'tkd_surv_a_lancer';       // contrôle demandé : [depuis, origine]
	const OPT_FATALES  = 'tkd_surv_erreurs';        // 30 dernières erreurs fatales PHP
	const OPT_DEST     = 'tkd_surv_destinataires';  // e-mails du rapport (vide = admin du site)
	const OPT_VU       = 'tkd_surv_vu';             // horodatage du rapport en erreur déjà consulté
	const CRON_HEURE   = 'tkd_surv_horaire';
	const CRON_LANCER  = 'tkd_surv_lancer';
	const VERROU       = 'tkd_surv_verrou';
	const PAGE         = 'tkd-surveillance';

	/** Préfixes des éléments propres au club (shortcodes, tâches, adresses REST). */
	const PREFIXES = [ 'sp_', 'sp-', 'spcal', 'tkd', 'claira', 'spcompta' ];

	/** Erreurs PHP qui arrêtent la page. */
	const FATALES = [ E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ];

	private static $auth_relais = '';   // en-tête Authorization du navigateur (contrôle manuel)

	public static function init(): void {
		// WordPress traite lui-même les erreurs fatales et arrête la page (wp_die) : une fonction
		// d'arrêt enregistrée après la sienne ne serait jamais appelée. On passe donc par son filtre,
		// et par une fonction d'arrêt seulement si son gestionnaire est désactivé.
		add_filter( 'wp_should_handle_php_error', [ __CLASS__, 'filtre_fatale' ], 1, 2 );
		register_shutdown_function( [ __CLASS__, 'capturer_fatale' ] );
		add_action( 'upgrader_process_complete', [ __CLASS__, 'apres_mise_a_jour' ], 99, 2 );
		add_action( 'init', [ __CLASS__, 'planifier' ], 99 );
		add_action( self::CRON_HEURE, [ __CLASS__, 'tache_horaire' ] );
		add_action( self::CRON_LANCER, [ __CLASS__, 'lancer_demande' ] );
		add_action( 'admin_init', [ __CLASS__, 'admin_init' ] );
		add_action( 'admin_menu', [ __CLASS__, 'menu' ] );
		add_action( 'admin_notices', [ __CLASS__, 'bandeau' ] );
		add_action( 'admin_post_tkd_surv_lancer', [ __CLASS__, 'handle_lancer' ] );
		add_action( 'admin_post_tkd_surv_reference', [ __CLASS__, 'handle_reference' ] );
		add_action( 'admin_post_tkd_surv_reglages', [ __CLASS__, 'handle_reglages' ] );
		add_filter( 'site_status_tests', [ __CLASS__, 'sante' ] );
	}

	/* =====================================================================================
	 * Déclencheurs
	 * =================================================================================== */

	private static $fatale_notee = false;

	/** Filtre de WordPress appelé sur une erreur fatale : on la note, sans changer sa décision. */
	public static function filtre_fatale( $traiter, $erreur ) {
		if ( is_array( $erreur ) ) self::noter_fatale( $erreur );
		return $traiter;
	}

	public static function capturer_fatale(): void {
		$e = error_get_last();
		if ( $e ) self::noter_fatale( $e );
	}

	/** Mémorise une erreur fatale (fichier, ligne, adresse sans paramètres), une seule fois par page. */
	private static function noter_fatale( array $e ): void {
		if ( self::$fatale_notee || ! in_array( (int) ( $e['type'] ?? 0 ), self::FATALES, true ) ) return;
		self::$fatale_notee = true;
		try {
			if ( ! function_exists( 'get_option' ) ) return;
			$liste   = (array) get_option( self::OPT_FATALES, [] );
			$uri     = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
			$liste[] = [
				'ts'      => time(),
				'message' => mb_substr( (string) $e['message'], 0, 600 ),
				'fichier' => str_replace( wp_normalize_path( ABSPATH ), '', wp_normalize_path( (string) $e['file'] ) ),
				'ligne'   => (int) $e['line'],
				'adresse' => mb_substr( strtok( $uri, '?' ) ?: '', 0, 200 ),   // sans paramètres : liens personnels
			];
			update_option( self::OPT_FATALES, array_slice( $liste, -30 ), false );
		} catch ( \Throwable $t ) {
			// rien : ne jamais aggraver une page déjà en erreur
		}
	}

	/** Une mise à jour vient d'être faite (tableau de bord, mise à jour automatique…). */
	public static function apres_mise_a_jour( $upgrader, $infos ): void {
		$infos = (array) $infos;
		$type  = (string) ( $infos['type'] ?? '' );
		if ( $type === 'translation' || $type === '' ) return;
		$noms = [ 'core' => 'WordPress', 'plugin' => 'extension', 'theme' => 'thème' ];
		$quoi = $noms[ $type ] ?? $type;
		$elements = array_merge( (array) ( $infos['plugins'] ?? [] ), (array) ( $infos['themes'] ?? [] ) );
		if ( ! empty( $infos['plugin'] ) ) $elements[] = $infos['plugin'];
		$elements = array_map( static fn( $p ) => dirname( (string) $p ) === '.' ? (string) $p : dirname( (string) $p ), $elements );
		self::demander( 'mise à jour : ' . $quoi . ( $elements ? ' (' . implode( ', ', array_unique( $elements ) ) . ')' : '' ) );
	}

	/** Programme un contrôle ~90 s plus tard (le site doit d'abord être rechargé). */
	private static function demander( string $origine ): void {
		$deja = get_option( self::OPT_A_LANCER );
		if ( is_array( $deja ) ) $origine = $deja['origine'] . ' ; ' . $origine;
		update_option( self::OPT_A_LANCER, [ 'depuis' => time(), 'origine' => mb_substr( $origine, 0, 500 ) ], false );
		wp_clear_scheduled_hook( self::CRON_LANCER );
		wp_schedule_single_event( time() + 90, self::CRON_LANCER );
	}

	public static function planifier(): void {
		if ( ! wp_next_scheduled( self::CRON_HEURE ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON_HEURE );
		}
	}

	/** Toutes les heures : changement de versions non signalé (PHP changé par OVH, envoi FTP…). */
	public static function tache_horaire(): void {
		self::detecter_changement();
		$a = get_option( self::OPT_A_LANCER );
		if ( is_array( $a ) && (int) $a['depuis'] < time() - 120 ) self::lancer_demande();
	}

	public static function admin_init(): void {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) return;
		if ( get_transient( 'tkd_surv_admin_vu' ) ) return;
		set_transient( 'tkd_surv_admin_vu', 1, 15 * MINUTE_IN_SECONDS );
		self::detecter_changement();
		// Contrôle demandé mais la tâche WordPress n'est pas passée (cron arrêté) : on le fait ici.
		$a = get_option( self::OPT_A_LANCER );
		if ( is_array( $a ) && (int) $a['depuis'] < time() - 300 ) self::lancer_demande();
	}

	/** Compare les versions à celles du dernier passage ; programme un contrôle si elles ont changé. */
	private static function detecter_changement(): void {
		$actuelle = self::empreinte();
		$avant    = get_option( self::OPT_EMPR );
		update_option( self::OPT_EMPR, $actuelle, false );
		if ( ! is_array( $avant ) ) return;   // première installation : rien à comparer
		$diff = self::diff_empreintes( $avant, $actuelle );
		if ( $diff ) self::demander( 'changement constaté : ' . implode( ' ; ', $diff ) );
	}

	/** Versions de WordPress, PHP, MySQL, thème et extensions actives. */
	private static function empreinte(): array {
		global $wpdb, $wp_version;
		if ( ! function_exists( 'get_plugins' ) ) require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$tout   = get_plugins();
		$actifs = [];
		foreach ( (array) get_option( 'active_plugins', [] ) as $p ) {
			$actifs[ (string) $p ] = (string) ( $tout[ $p ]['Version'] ?? '?' );
		}
		ksort( $actifs );
		$theme = wp_get_theme();
		return [
			'wordpress'  => (string) $wp_version,
			'php'        => PHP_VERSION,
			'mysql'      => (string) $wpdb->db_version(),
			'theme'      => $theme->get_stylesheet() . ' ' . $theme->get( 'Version' ),
			'extensions' => $actifs,
		];
	}

	private static function diff_empreintes( array $a, array $b ): array {
		$d = [];
		foreach ( [ 'wordpress' => 'WordPress', 'php' => 'PHP', 'mysql' => 'MySQL', 'theme' => 'thème' ] as $k => $nom ) {
			if ( ( $a[ $k ] ?? '' ) !== ( $b[ $k ] ?? '' ) ) $d[] = $nom . ' ' . ( $a[ $k ] ?? '?' ) . ' → ' . ( $b[ $k ] ?? '?' );
		}
		$ea = (array) ( $a['extensions'] ?? [] );
		$eb = (array) ( $b['extensions'] ?? [] );
		foreach ( $eb as $p => $v ) {
			if ( ! isset( $ea[ $p ] ) ) $d[] = self::nom_ext( $p ) . ' activée (' . $v . ')';
			elseif ( $ea[ $p ] !== $v ) $d[] = self::nom_ext( $p ) . ' ' . $ea[ $p ] . ' → ' . $v;
		}
		foreach ( $ea as $p => $v ) {
			if ( ! isset( $eb[ $p ] ) ) $d[] = self::nom_ext( $p ) . ' désactivée';
		}
		return $d;
	}

	private static function nom_ext( string $p ): string {
		return dirname( $p ) === '.' ? $p : dirname( $p );
	}

	/** Contrôle programmé (après mise à jour ou changement). */
	public static function lancer_demande(): void {
		$a = get_option( self::OPT_A_LANCER );
		if ( ! is_array( $a ) ) return;
		delete_option( self::OPT_A_LANCER );
		$r = self::controler( (string) $a['origine'], (int) $a['depuis'] );
		if ( $r ) self::envoyer( $r );
	}

	/* =====================================================================================
	 * Contrôle
	 * =================================================================================== */

	/**
	 * Lance tous les contrôles et enregistre le rapport. $depuis : erreurs fatales comptées depuis
	 * ce moment (par défaut depuis le rapport précédent).
	 */
	public static function controler( string $origine, int $depuis = 0 ): ?array {
		if ( get_transient( self::VERROU ) ) return null;
		set_transient( self::VERROU, 1, 5 * MINUTE_IN_SECONDS );
		$debut = microtime( true );
		try {
			$contexte = is_admin() ? 'admin' : 'tache';
			$refs     = (array) get_option( self::OPT_REF, [] );
			$ref      = is_array( $refs[ $contexte ] ?? null ) ? $refs[ $contexte ] : null;
			$etat     = self::etat();
			$hist     = (array) get_option( self::OPT_HIST, [] );
			if ( ! $depuis ) {
				$dernier = $hist ? end( $hist ) : null;
				$depuis  = $dernier ? (int) $dernier['ts'] : time() - DAY_IN_SECONDS;
			}

			$res = [];
			$res[] = self::c_versions( $etat );
			$res   = array_merge( $res, self::c_extensions( $etat, $ref ) );
			$res[] = self::c_base();
			$res[] = self::c_comparaison( 'Adresses de l\'application (REST)', $etat['rest'], $ref['rest'] ?? null, 'espace(s) d\'adresses' );
			$res[] = self::c_comparaison( 'Shortcodes', $etat['shortcodes'], $ref['shortcodes'] ?? null, 'shortcode(s)' );
			$res[] = self::c_cron( $etat, $ref );
			$res   = array_merge( $res, self::c_pages() );
			$res[] = self::c_fatales( $depuis );

			$bilan = 'ok';
			foreach ( $res as $l ) {
				if ( $l['statut'] === 'erreur' ) { $bilan = 'erreur'; break; }
				if ( $l['statut'] === 'attention' ) $bilan = 'attention';
			}
			// Référence : créée au premier passage, mise à jour après chaque contrôle sans erreur.
			if ( $bilan !== 'erreur' || $ref === null ) {
				$refs[ $contexte ] = $etat + [ 'date' => current_time( 'd/m/Y H:i' ) ];
				update_option( self::OPT_REF, $refs, false );
			}
			$rapport = [
				'ts'        => time(),
				'date'      => current_time( 'd/m/Y H:i' ),
				'origine'   => $origine,
				'contexte'  => $contexte,
				'bilan'     => $bilan,
				'resultats' => $res,
				'duree'     => round( microtime( true ) - $debut, 1 ),
				'premier'   => $ref === null,
			];
			$hist[] = $rapport;
			update_option( self::OPT_HIST, array_slice( $hist, -20 ), false );
			update_option( self::OPT_EMPR, self::empreinte(), false );
			return $rapport;
		} catch ( \Throwable $t ) {
			$rapport = [
				'ts' => time(), 'date' => current_time( 'd/m/Y H:i' ), 'origine' => $origine, 'contexte' => '',
				'bilan' => 'erreur', 'duree' => 0, 'premier' => false,
				'resultats' => [ self::ligne( 'erreur', 'Contrôle interrompu', $t->getMessage() . ' (' . basename( $t->getFile() ) . ':' . $t->getLine() . ')' ) ],
			];
			$hist   = (array) get_option( self::OPT_HIST, [] );
			$hist[] = $rapport;
			update_option( self::OPT_HIST, array_slice( $hist, -20 ), false );
			return $rapport;
		} finally {
			delete_transient( self::VERROU );
		}
	}

	private static function ligne( string $statut, string $titre, string $detail ): array {
		return [ 'statut' => $statut, 'titre' => $titre, 'detail' => $detail ];
	}

	private static function est_du_club( string $nom ): bool {
		$n = ltrim( strtolower( $nom ), '/' );
		foreach ( self::PREFIXES as $p ) {
			if ( strpos( $n, $p ) === 0 ) return true;
		}
		return false;
	}

	/** État comparable d'un passage à l'autre. */
	private static function etat(): array {
		global $shortcode_tags;
		$rest = [];
		if ( function_exists( 'rest_get_server' ) ) {
			foreach ( rest_get_server()->get_routes() as $route => $h ) {
				$ns = explode( '/', trim( (string) $route, '/' ) );
				if ( count( $ns ) >= 2 ) {
					$cle = $ns[0] . '/' . $ns[1];
					$rest[ $cle ] = ( $rest[ $cle ] ?? 0 ) + 1;
				}
			}
		}
		$cron = [];
		// Tâches récurrentes du club seulement : une tâche ponctuelle (envoi programmé) disparaît normalement une fois faite.
		foreach ( (array) _get_cron_array() as $ts => $hooks ) {
			foreach ( (array) $hooks as $hook => $occ ) {
				if ( ! self::est_du_club( (string) $hook ) ) continue;
				foreach ( (array) $occ as $o ) {
					if ( ! empty( $o['schedule'] ) ) $cron[ (string) $hook ] = min( (int) $ts, $cron[ (string) $hook ] ?? PHP_INT_MAX );
				}
			}
		}
		$sc = array_keys( (array) $shortcode_tags );
		sort( $sc );
		$e = self::empreinte();
		return [
			'extensions' => $e['extensions'],
			'rest'       => $rest,
			'shortcodes' => array_fill_keys( $sc, 1 ),
			'cron'       => $cron,
		];
	}

	private static function c_versions( array $etat ): array {
		$e = self::empreinte();
		return self::ligne( 'info', 'Versions', 'WordPress ' . $e['wordpress'] . ' · PHP ' . $e['php'] . ' · MySQL ' . $e['mysql']
			. ' · thème ' . $e['theme'] . ' · ' . count( $etat['extensions'] ) . ' extensions actives' );
	}

	/** Extensions : désactivées depuis la référence, en pause (mode de récupération), exigences non remplies. */
	private static function c_extensions( array $etat, ?array $ref ): array {
		$out = [];
		if ( $ref ) {
			$parties = array_diff_key( (array) $ref['extensions'], $etat['extensions'] );
			if ( $parties ) {
				$out[] = self::ligne( 'erreur', 'Extensions désactivées', 'Actives lors du dernier contrôle, inactives maintenant (WordPress désactive une extension qui plante pendant une mise à jour) : '
					. implode( ', ', array_map( [ __CLASS__, 'nom_ext' ], array_keys( $parties ) ) ) . '.' );
			}
			$chang = [];
			foreach ( $etat['extensions'] as $p => $v ) {
				if ( isset( $ref['extensions'][ $p ] ) && $ref['extensions'][ $p ] !== $v ) $chang[] = self::nom_ext( $p ) . ' ' . $ref['extensions'][ $p ] . ' → ' . $v;
			}
			if ( $chang ) $out[] = self::ligne( 'info', 'Extensions mises à jour', implode( ' · ', $chang ) );
		}
		if ( function_exists( 'wp_paused_plugins' ) ) {
			$pause = array_keys( (array) wp_paused_plugins()->get_all() );
			if ( $pause ) $out[] = self::ligne( 'erreur', 'Extensions en pause', 'WordPress a mis en pause après une erreur fatale : ' . implode( ', ', $pause ) . '.' );
		}
		// Exigences déclarées par les extensions du club (Requires PHP / Requires at least).
		global $wp_version;
		$ko  = [];
		$tout = get_plugins();
		foreach ( array_keys( $etat['extensions'] ) as $p ) {
			if ( ! self::est_du_club( self::nom_ext( $p ) ) ) continue;
			$d = $tout[ $p ] ?? [];
			if ( ! empty( $d['RequiresPHP'] ) && version_compare( PHP_VERSION, $d['RequiresPHP'], '<' ) ) $ko[] = self::nom_ext( $p ) . ' demande PHP ' . $d['RequiresPHP'];
			if ( ! empty( $d['RequiresWP'] ) && version_compare( $wp_version, $d['RequiresWP'], '<' ) ) $ko[] = self::nom_ext( $p ) . ' demande WordPress ' . $d['RequiresWP'];
		}
		if ( $ko ) $out[] = self::ligne( 'erreur', 'Versions requises', implode( ' · ', $ko ) );
		$club = array_filter( array_keys( $etat['extensions'] ), static fn( $p ) => self::est_du_club( self::nom_ext( $p ) ) );
		if ( ! $out || count( array_filter( $out, static fn( $l ) => $l['statut'] === 'erreur' ) ) === 0 ) {
			array_unshift( $out, self::ligne( 'ok', 'Extensions', count( $etat['extensions'] ) . ' actives, dont ' . count( $club ) . ' du club : '
				. implode( ', ', array_map( [ __CLASS__, 'nom_ext' ], $club ) ) . '.' ) );
		}
		return $out;
	}

	/** Base de données du club : journal de vérification de sp_build (SP_Cal_Schema). */
	private static function c_base(): array {
		$journal = get_option( 'sp_cal_schema_journal' );
		if ( ! is_array( $journal ) || ! $journal ) {
			return self::ligne( 'attention', 'Base de données du club', 'Journal de vérification de sp_build introuvable (sp_build inactif ?).' );
		}
		$d = end( $journal );
		if ( ! empty( $d['erreurs'] ) ) {
			return self::ligne( 'erreur', 'Base de données du club', 'Dernière vérification (' . ( $d['date'] ?? '?' ) . ') : ' . implode( ' · ', (array) $d['erreurs'] ) );
		}
		return self::ligne( 'ok', 'Base de données du club', 'Dernière vérification le ' . ( $d['date'] ?? '?' ) . ', sans erreur (' . (int) ( $d['etapes'] ?? 0 ) . ' modules).' );
	}

	/** Compare une liste (adresses REST, shortcodes) avec la référence : un élément disparu du club = erreur. */
	private static function c_comparaison( string $titre, array $actuel, ?array $ref, string $unite ): array {
		if ( $ref === null ) return self::ligne( 'info', $titre, count( $actuel ) . ' ' . $unite . ' (référence enregistrée).' );
		$partis = array_keys( array_diff_key( $ref, $actuel ) );
		$club   = array_values( array_filter( $partis, [ __CLASS__, 'est_du_club' ] ) );
		$autres = array_values( array_diff( $partis, $club ) );
		$moins  = [];   // adresses REST du club : nombre de routes en baisse
		foreach ( $actuel as $k => $n ) {
			if ( is_int( $n ) && isset( $ref[ $k ] ) && is_int( $ref[ $k ] ) && $n < $ref[ $k ] && self::est_du_club( $k ) ) $moins[] = $k . ' (' . $ref[ $k ] . ' → ' . $n . ' routes)';
		}
		if ( $club || $moins ) {
			return self::ligne( 'erreur', $titre, 'Du club, disparus depuis le dernier contrôle : ' . implode( ', ', array_merge( $club, $moins ) )
				. ( $autres ? ' · autres : ' . implode( ', ', $autres ) : '' ) . '.' );
		}
		if ( $autres ) return self::ligne( 'attention', $titre, 'Disparus (extensions tierces) : ' . implode( ', ', $autres ) . '.' );
		return self::ligne( 'ok', $titre, count( $actuel ) . ' ' . $unite . ', rien de disparu.' );
	}

	/** Tâches automatiques du club : disparues ou en retard de plus d'un jour. */
	private static function c_cron( array $etat, ?array $ref ): array {
		$retard = [];
		foreach ( $etat['cron'] as $hook => $ts ) {
			if ( $ts < time() - DAY_IN_SECONDS ) $retard[] = $hook;
		}
		$partis = $ref ? array_keys( array_diff_key( (array) $ref['cron'], $etat['cron'] ) ) : [];
		if ( $partis ) return self::ligne( 'erreur', 'Tâches automatiques', 'Plus programmées : ' . implode( ', ', $partis ) . ( $retard ? ' · en retard : ' . implode( ', ', $retard ) : '' ) . '.' );
		if ( $retard ) return self::ligne( 'attention', 'Tâches automatiques', 'En retard de plus d\'un jour (le site reçoit-il des visites ?) : ' . implode( ', ', $retard ) . '.' );
		return self::ligne( 'ok', 'Tâches automatiques', count( $etat['cron'] ) . ' tâches du club programmées, à l\'heure.' );
	}

	/** Pages clés, appelées comme un visiteur. */
	private static function c_pages(): array {
		$pages = [
			'Accueil'               => home_url( '/' ),
			'Application /app/'     => home_url( '/app/' ),
			'Manifeste de l\'application' => add_query_arg( 'spcal_manifest', '1', home_url( '/' ) ),
			'Page de connexion'     => wp_login_url(),
			'Index des adresses REST' => rest_url(),
		];
		global $wpdb;
		$adh = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = 'page' AND post_content LIKE '%sp\\_inscription\\_adhesion%' ORDER BY ID LIMIT 1" );
		if ( $adh ) $pages['Formulaire d\'adhésion'] = get_permalink( $adh );

		$args = [ 'timeout' => 20, 'redirection' => 3, 'user-agent' => 'TKD Surveillance/' . self::VERSION, 'headers' => [] ];
		if ( self::$auth_relais !== '' ) $args['headers']['Authorization'] = self::$auth_relais;

		$ok = []; $ko = []; $protege = false;
		foreach ( $pages as $nom => $url ) {
			$r = wp_remote_get( $url, $args );
			if ( is_wp_error( $r ) ) { $ko[] = $nom . ' : ' . $r->get_error_message(); continue; }
			$code  = (int) wp_remote_retrieve_response_code( $r );
			$corps = (string) wp_remote_retrieve_body( $r );
			if ( $code === 401 ) { $protege = true; continue; }
			$plante = preg_match( '/erreur critique|critical error|Fatal error|Parse error|Erreur fatale/i', $corps );
			if ( $code >= 200 && $code < 300 && ! $plante ) $ok[] = $nom;
			else $ko[] = $nom . ' : ' . ( $plante ? 'message d\'erreur PHP dans la page' : 'code ' . $code );
		}
		$out = [];
		if ( $ko ) $out[] = self::ligne( 'erreur', 'Pages', 'En panne : ' . implode( ' · ', $ko ) . ( $ok ? ' · en état : ' . implode( ', ', $ok ) : '' ) . '.' );
		elseif ( $ok ) $out[] = self::ligne( 'ok', 'Pages', 'Répondent normalement : ' . implode( ', ', $ok ) . '.' );
		if ( $protege ) {
			$out[] = self::ligne( 'attention', 'Pages', 'Site protégé par mot de passe : pages non vérifiées automatiquement. Lancer le contrôle depuis Outils → Surveillance du site, connecté au site, pour les vérifier.' );
		}
		return $out;
	}

	private static function c_fatales( int $depuis ): array {
		$liste = array_filter( (array) get_option( self::OPT_FATALES, [] ), static fn( $e ) => (int) $e['ts'] >= $depuis );
		if ( ! $liste ) return self::ligne( 'ok', 'Erreurs fatales PHP', 'Aucune depuis le ' . wp_date( 'd/m/Y H:i', $depuis ) . '.' );
		$txt = [];
		foreach ( array_slice( array_reverse( $liste ), 0, 5 ) as $e ) {
			$txt[] = wp_date( 'd/m H:i', (int) $e['ts'] ) . ' — ' . $e['fichier'] . ':' . $e['ligne'] . ' — ' . mb_substr( $e['message'], 0, 200 );
		}
		return self::ligne( 'erreur', 'Erreurs fatales PHP', count( $liste ) . ' depuis le ' . wp_date( 'd/m/Y H:i', $depuis ) . ' : ' . implode( ' | ', $txt ) );
	}

	/* =====================================================================================
	 * Rapport
	 * =================================================================================== */

	const GESTES = [
		'Ouvrir l\'application /app/ avec un lien adhérent : carte et QR code s\'affichent.',
		'Espace entraîneur : ouvrir le pointage d\'un cours.',
		'Calendrier public : la semaine s\'affiche.',
		'Formulaire d\'adhésion : la page s\'ouvre (sans l\'envoyer).',
		'Admin → Adhérents : le tableau et une fiche s\'ouvrent.',
		'Après une mise à jour d\'Elementor : ouvrir une page dans l\'éditeur.',
	];

	private static function destinataires(): array {
		$d = array_filter( array_map( 'trim', explode( ',', (string) get_option( self::OPT_DEST, '' ) ) ), 'is_email' );
		return $d ?: [ (string) get_option( 'admin_email' ) ];
	}

	private static function envoyer( array $r ): void {
		$icone = [ 'ok' => '✅', 'attention' => '⚠️', 'erreur' => '❌' ][ $r['bilan'] ] ?? '';
		$titre = [ 'ok' => 'tout est en ordre', 'attention' => 'à regarder', 'erreur' => 'problème détecté' ][ $r['bilan'] ] ?? '';
		$sujet = '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] Surveillance du site : ' . $icone . ' ' . $titre;
		$corps = 'Site : ' . home_url( '/' ) . "\nContrôle du " . $r['date'] . ' — ' . $r['origine'] . "\n\n";
		foreach ( $r['resultats'] as $l ) {
			$corps .= self::icone( $l['statut'] ) . ' ' . $l['titre'] . ' : ' . $l['detail'] . "\n";
		}
		$corps .= "\nÀ vérifier à la main (quelques minutes) :\n";
		foreach ( self::GESTES as $g ) $corps .= '- ' . $g . "\n";
		$corps .= "\nDétail et historique : " . admin_url( 'tools.php?page=' . self::PAGE ) . "\n";
		wp_mail( self::destinataires(), $sujet, $corps );
	}

	private static function icone( string $s ): string {
		return [ 'ok' => '✅', 'attention' => '⚠️', 'erreur' => '❌', 'info' => 'ℹ️' ][ $s ] ?? '';
	}

	/* =====================================================================================
	 * Administration
	 * =================================================================================== */

	public static function menu(): void {
		add_management_page( 'Surveillance du site', 'Surveillance du site', 'manage_options', self::PAGE, [ __CLASS__, 'page' ] );
	}

	private static function dernier(): ?array {
		$h = (array) get_option( self::OPT_HIST, [] );
		return $h ? end( $h ) : null;
	}

	public static function bandeau(): void {
		if ( ! current_user_can( 'manage_options' ) || sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ) === self::PAGE ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple lecture de la page affichée
		$d = self::dernier();
		if ( ! $d || $d['bilan'] !== 'erreur' || (int) get_option( self::OPT_VU ) === (int) $d['ts'] ) return;
		echo '<div class="notice notice-error"><p>❌ <strong>Surveillance du site :</strong> problème détecté le ' . esc_html( $d['date'] )
			. ' (' . esc_html( $d['origine'] ) . '). <a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">Voir le rapport</a></p></div>';
	}

	public static function handle_lancer(): void {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Accès refusé.' );
		check_admin_referer( 'tkd_surv_lancer' );
		// Site de test protégé par mot de passe : on relaie l'identification du navigateur pour
		// les pages appelées (jamais enregistrée). Pas de nettoyage : il altérerait un mot de passe.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) self::$auth_relais = (string) wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] );
		elseif ( ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) self::$auth_relais = (string) wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] );
		elseif ( isset( $_SERVER['PHP_AUTH_USER'] ) ) self::$auth_relais = 'Basic ' . base64_encode( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) . ':' . wp_unslash( $_SERVER['PHP_AUTH_PW'] ?? '' ) );
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		delete_option( self::OPT_A_LANCER );
		$r = self::controler( 'contrôle manuel', 0 );
		self::$auth_relais = '';
		if ( $r && ! empty( $_POST['mail'] ) ) self::envoyer( $r );
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . ( $r ? '' : '&occupe=1' ) ) );
		exit;
	}

	public static function handle_reference(): void {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Accès refusé.' );
		check_admin_referer( 'tkd_surv_reference' );
		$etat = self::etat() + [ 'date' => current_time( 'd/m/Y H:i' ) ];
		update_option( self::OPT_REF, [ 'admin' => $etat ], false );   // la référence des tâches sera refaite au prochain contrôle automatique
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . '&reference=1' ) );
		exit;
	}

	public static function handle_reglages(): void {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Accès refusé.' );
		check_admin_referer( 'tkd_surv_reglages' );
		$liste = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['destinataires'] ?? '' ) ) ) ) ), 'is_email' );
		update_option( self::OPT_DEST, implode( ', ', $liste ), false );
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::PAGE . '&reglages=1' ) );
		exit;
	}

	private static function bouton( string $action, string $texte, string $classe = 'button', string $extra = '' ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0;">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML fixe construit dans cette classe
		echo '<button type="submit" class="' . esc_attr( $classe ) . '">' . esc_html( $texte ) . '</button></form>';
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$d = self::dernier();
		if ( $d && $d['bilan'] === 'erreur' ) update_option( self::OPT_VU, (int) $d['ts'], false );
		$couleur = [ 'ok' => '#16a34a', 'attention' => '#f59e0b', 'erreur' => '#dc2626' ];

		echo '<div class="wrap"><h1>🩺 Surveillance du site</h1>';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- messages de retour, simple affichage
		if ( isset( $_GET['occupe'] ) ) echo '<div class="notice notice-warning"><p>Un contrôle est déjà en cours, réessayez dans une minute.</p></div>';
		if ( isset( $_GET['reference'] ) ) echo '<div class="notice notice-success"><p>État actuel enregistré comme référence.</p></div>';
		if ( isset( $_GET['reglages'] ) ) echo '<div class="notice notice-success"><p>Destinataires enregistrés.</p></div>';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		echo '<p>Le site est contrôlé automatiquement environ une minute après chaque mise à jour (WordPress, extensions, thème) et dès qu\'un changement de version est constaté (y compris PHP, changé par OVH). '
			. 'Le rapport est envoyé par e-mail à : <strong>' . esc_html( implode( ', ', self::destinataires() ) ) . '</strong>.</p>';
		$a = get_option( self::OPT_A_LANCER );
		if ( is_array( $a ) ) echo '<p>⏳ Contrôle programmé (' . esc_html( $a['origine'] ) . ').</p>';

		self::bouton( 'tkd_surv_lancer', '🔎 Lancer le contrôle maintenant', 'button button-primary', '<label style="margin-right:8px;"><input type="checkbox" name="mail" value="1"> m\'envoyer le rapport</label>' );

		if ( $d ) {
			echo '<div style="border-left:4px solid ' . esc_attr( $couleur[ $d['bilan'] ] ?? '#999' ) . ';background:#fff;padding:12px 16px;margin:12px 0;max-width:1000px;">';
			echo '<h2 style="margin-top:0;">' . esc_html( self::icone( $d['bilan'] ) ) . ' Dernier contrôle : ' . esc_html( $d['date'] ) . ' <span style="font-weight:normal;font-size:13px;">— '
				. esc_html( $d['origine'] ) . ' (' . esc_html( (string) $d['duree'] ) . ' s)</span></h2>';
			if ( ! empty( $d['premier'] ) ) echo '<p class="description">Premier contrôle : l\'état actuel sert de référence pour les suivants.</p>';
			echo '<table class="widefat striped"><tbody>';
			foreach ( $d['resultats'] as $l ) {
				echo '<tr><td style="width:24px;">' . esc_html( self::icone( $l['statut'] ) ) . '</td><td style="width:230px;"><strong>' . esc_html( $l['titre'] ) . '</strong></td><td>' . esc_html( $l['detail'] ) . '</td></tr>';
			}
			echo '</tbody></table></div>';
		} else {
			echo '<p>Aucun contrôle pour l\'instant : lancez le premier, il servira de référence.</p>';
		}

		echo '<h2>À vérifier à la main après une mise à jour</h2><p class="description">Ce qu\'un contrôle automatique ne peut pas voir (affichage, boutons).</p><ol>';
		foreach ( self::GESTES as $g ) echo '<li>' . esc_html( $g ) . '</li>';
		echo '</ol>';

		$hist = array_reverse( (array) get_option( self::OPT_HIST, [] ) );
		if ( count( $hist ) > 1 ) {
			echo '<h2>Historique</h2><table class="widefat striped" style="max-width:1000px;"><thead><tr><th>Date</th><th>Origine</th><th>Bilan</th></tr></thead><tbody>';
			foreach ( $hist as $h ) {
				$pb = array_filter( (array) $h['resultats'], static fn( $l ) => in_array( $l['statut'], [ 'erreur', 'attention' ], true ) );
				echo '<tr><td>' . esc_html( $h['date'] ) . '</td><td>' . esc_html( $h['origine'] ) . '</td><td>' . esc_html( self::icone( $h['bilan'] ) . ' '
					. ( $pb ? implode( ' · ', array_map( static fn( $l ) => $l['titre'], $pb ) ) : 'en ordre' ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}

		$fat = array_reverse( (array) get_option( self::OPT_FATALES, [] ) );
		echo '<h2>Dernières erreurs fatales PHP</h2>';
		if ( $fat ) {
			echo '<table class="widefat striped" style="max-width:1000px;"><tbody>';
			foreach ( array_slice( $fat, 0, 10 ) as $e ) {
				echo '<tr><td style="width:110px;">' . esc_html( wp_date( 'd/m/Y H:i', (int) $e['ts'] ) ) . '</td><td><code>' . esc_html( $e['fichier'] . ':' . $e['ligne'] ) . '</code> '
					. esc_html( $e['adresse'] ) . '<br>' . esc_html( $e['message'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p>Aucune enregistrée.</p>';
		}

		echo '<h2>Réglages</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="tkd_surv_reglages">';
		wp_nonce_field( 'tkd_surv_reglages' );
		echo '<p><label>Destinataires du rapport (séparés par des virgules, vide = adresse de l\'administrateur du site)<br><input type="text" name="destinataires" class="regular-text" style="width:500px;" value="'
			. esc_attr( (string) get_option( self::OPT_DEST, '' ) ) . '"></label></p><p><button type="submit" class="button">Enregistrer</button></p></form>';
		$refs = (array) get_option( self::OPT_REF, [] );
		echo '<p class="description">Référence (dernier état sans erreur) : '
			. esc_html( implode( ' · ', array_map( static fn( $k, $v ) => ( $k === 'admin' ? 'contrôle manuel' : 'contrôle automatique' ) . ' du ' . ( $v['date'] ?? '?' ), array_keys( $refs ), $refs ) ) ?: 'aucune' )
			. '. Après un changement voulu (extension retirée exprès…), enregistrer l\'état actuel comme référence :</p>';
		self::bouton( 'tkd_surv_reference', 'Enregistrer l\'état actuel comme référence' );
		echo '<p class="description">TKD Surveillance ' . esc_html( self::VERSION ) . ' (wp-content/mu-plugins/tkd-surveillance.php).</p></div>';
	}

	/** Outils → Santé du site : résultat du dernier contrôle. */
	public static function sante( array $tests ): array {
		$tests['direct']['tkd_surveillance'] = [
			'label' => 'Surveillance du site (TKD)',
			'test'  => static function () {
				$d      = self::dernier();
				$statut = ! $d ? 'recommended' : ( $d['bilan'] === 'erreur' ? 'critical' : ( $d['bilan'] === 'attention' ? 'recommended' : 'good' ) );
				$label  = ! $d ? 'Aucun contrôle de surveillance pour l\'instant'
					: ( $d['bilan'] === 'ok' ? 'Dernier contrôle de surveillance sans problème (' . $d['date'] . ')' : 'Dernier contrôle de surveillance : à regarder (' . $d['date'] . ')' );
				return [
					'label'       => $label,
					'status'      => $statut,
					'badge'       => [ 'label' => 'TKD Claira', 'color' => $statut === 'good' ? 'green' : ( $statut === 'critical' ? 'red' : 'orange' ) ],
					'description' => '<p>Contrôle des extensions du club, de la base de données, des adresses de l\'application et des pages après chaque mise à jour.</p>',
					'actions'     => '<p><a href="' . esc_url( admin_url( 'tools.php?page=' . self::PAGE ) ) . '">Voir le rapport</a></p>',
					'test'        => 'tkd_surveillance',
				];
			},
		];
		return $tests;
	}
}

TKD_Surveillance::init();

endif;
