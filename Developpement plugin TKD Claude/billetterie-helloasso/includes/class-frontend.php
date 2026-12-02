<?php
defined( 'ABSPATH' ) || exit;

class BHA_Frontend {

	public static function init() {
		add_shortcode( 'billetterie', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_stream_pdf' ) );
		add_action( 'template_redirect', array( __CLASS__, 'no_cache' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'bha-front', BHA_URL . 'assets/css/front.css', array(), BHA_VERSION );
		wp_register_script( 'bha-plan', BHA_URL . 'assets/js/plan.js', array(), BHA_VERSION, true );
		wp_register_script( 'bha-front', BHA_URL . 'assets/js/front.js', array( 'bha-plan' ), BHA_VERSION, true );
	}

	/**
	 * Les pages de billetterie ne doivent jamais être mises en cache (disponibilités, retours de paiement).
	 * DONOTCACHEPAGE est respecté par WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache… ;
	 * LiteSpeed Cache a sa propre action.
	 */
	public static function no_cache() {
		$post = get_queried_object();
		$is_ticket_page = ( $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'billetterie' ) )
			|| isset( $_GET['bha_order'] ) || isset( $_GET['bha_event'] ) || isset( $_GET['bha_pdf'] );
		if ( ! $is_ticket_page ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'billetterie' );
		nocache_headers();
	}

	/** URLs de retour HelloAsso, basées sur la page qui contient le shortcode. */
	public static function return_urls( $order ) {
		$base = $order->return_url ? $order->return_url : home_url( '/' );
		$mk   = function ( $ret ) use ( $base, $order ) {
			return add_query_arg( array( 'bha_order' => $order->order_key, 'bha_ret' => $ret ), $base );
		};
		return array(
			'return' => $mk( 'return' ),
			'back'   => $mk( 'back' ),
			'error'  => $mk( 'error' ),
			'done'   => $mk( 'return' ),
		);
	}

	public static function pdf_url( $order ) {
		return add_query_arg( 'bha_pdf', $order->order_key, home_url( '/' ) );
	}

	/** Téléchargement des billets : /?bha_pdf=<clé secrète de commande> */
	public static function maybe_stream_pdf() {
		if ( empty( $_GET['bha_pdf'] ) ) {
			return;
		}
		$order = BHA_DB::get_order_by_key( sanitize_text_field( wp_unslash( $_GET['bha_pdf'] ) ) );
		if ( ! $order || 'paid' !== $order->status ) {
			wp_die( 'Billets introuvables ou commande non payée.', 'Billetterie', array( 'response' => 404 ) );
		}
		self::send_pdf( BHA_PDF::render( $order ), 'billets-commande-' . (int) $order->id . '.pdf' );
	}

	public static function send_pdf( $pdf, $filename, $inline = true ) {
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $pdf ) );
		header( 'X-Robots-Tag: noindex' );
		echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	/**
	 * [billetterie]          → liste des événements à venir
	 * [billetterie id="3"]   → billetterie d'un événement
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'billetterie' );
		wp_enqueue_style( 'bha-front' );

		if ( ! empty( $_GET['bha_order'] ) ) {
			return self::render_return();
		}

		$id = (int) $atts['id'];
		if ( ! $id && ! empty( $_GET['bha_event'] ) ) {
			$id = (int) $_GET['bha_event'];
		}
		return $id ? self::render_event( $id, ! (int) $atts['id'] ) : self::render_list();
	}

	private static function render_list() {
		$events = BHA_DB::get_events( true );
		if ( ! $events ) {
			return '<div class="bha"><p>Aucun événement en vente pour le moment.</p></div>';
		}
		$html = '<div class="bha bha-list">';
		foreach ( $events as $e ) {
			$open  = BHA_DB::sales_open( $e );
			$html .= '<a class="bha-card' . ( $open ? '' : ' is-closed' ) . '" href="' . esc_url( add_query_arg( 'bha_event', $e->id ) ) . '">'
				. '<span class="bha-card-date">' . esc_html( ucfirst( BHA_DB::format_date( $e->starts_at ) ) ) . '</span>'
				. '<strong class="bha-card-title">' . esc_html( $e->title ) . '</strong>'
				. ( $e->venue ? '<span class="bha-card-venue">' . esc_html( $e->venue ) . '</span>' : '' )
				. '<span class="bha-card-cta">' . ( $open ? 'Réserver →' : 'Ventes en ligne terminées' ) . '</span></a>';
		}
		return $html . '</div>';
	}

	/** Configuration du widget de réservation (public ou administration). */
	public static function widget_config( $event, $mode = 'online', $return_url = '' ) {
		$layout = $event->layout_data;
		return array(
			'mode'          => $mode,
			'seatMode'      => 'online' === $mode ? ( $event->seat_mode ?? 'both' ) : 'both',
			'eventId'       => (int) $event->id,
			'layout'        => $layout,
			'avail'         => BHA_DB::availability( $event ),
			'maxPerOrder'   => 'online' === $mode ? (int) $event->max_per_order : 500,
			'fee'           => 'online' === $mode ? (int) BHA_Settings::get( 'fee_cents' ) : 0,
			'feeLabel'      => BHA_Settings::get( 'fee_label' ),
			'phoneRequired' => 'online' === $mode && (bool) BHA_Settings::get( 'phone_required' ),
			'holdMinutes'   => (int) BHA_Settings::get( 'hold_minutes' ),
			'api'           => esc_url_raw( rest_url( BHA_Rest::NS ) ),
			'nonce'         => 'online' === $mode ? '' : wp_create_nonce( 'wp_rest' ),
			'returnUrl'     => $return_url,
			'entrances'     => 'online' === $mode ? array() : array_map(
				function ( $x ) {
					return array( 'id' => $x['id'], 'name' => $x['name'] );
				},
				$event->entrances_data
			),
			'termsUrl'      => 'online' === $mode ? BHA_Settings::terms_url() : '',
		);
	}

	private static function render_event( $id, $show_back ) {
		$event = BHA_DB::get_event( $id );
		if ( ! $event || 'published' !== $event->status ) {
			return '<div class="bha"><p>Cet événement n\'est pas disponible.</p></div>';
		}
		BHA_Orders::release_expired_holds( true );
		$open = BHA_DB::sales_open( $event );

		wp_enqueue_script( 'bha-front' );
		$config = self::widget_config( $event, 'online', $show_back ? add_query_arg( 'bha_event', $event->id, get_permalink() ) : get_permalink() );
		$end    = BHA_DB::sales_end( $event );

		ob_start();
		?>
		<div class="bha bha-event">
			<?php if ( $show_back ) : ?>
				<p><a class="bha-back" href="<?php echo esc_url( remove_query_arg( 'bha_event' ) ); ?>">← Tous les événements</a></p>
			<?php endif; ?>
			<header class="bha-head">
				<h2 class="bha-title"><?php echo esc_html( $event->title ); ?></h2>
				<p class="bha-meta"><?php echo esc_html( ucfirst( BHA_DB::format_date( $event->starts_at ) ) ); ?><?php echo $event->venue ? ' · ' . esc_html( $event->venue ) : ''; ?></p>
				<?php if ( $event->description ) : ?>
					<div class="bha-desc"><?php echo wp_kses_post( wpautop( $event->description ) ); ?></div>
				<?php endif; ?>
			</header>
			<?php if ( ! $open ) : ?>
				<p class="bha-notice">La billetterie en ligne de cet événement est fermée.</p>
			<?php else : ?>
				<?php if ( $event->sales_end_at ) : ?>
					<p class="bha-small">Vente en ligne jusqu'au <?php echo esc_html( BHA_DB::format_date( $event->sales_end_at ) ); ?>.</p>
				<?php endif; ?>
				<?php echo self::widget_markup( $config ); // phpcs:ignore ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/** Structure HTML du widget ; le contenu (plan, panier) est construit par front.js. */
	public static function widget_markup( $config ) {
		$admin = 'online' !== $config['mode'];
		ob_start();
		?>
		<div class="bha-widget" data-bha-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="bha-auto" hidden>
				<div class="bha-auto-tabs" role="tablist"></div>
				<div class="bha-auto-panel">
					<label>Zone <select class="bha-auto-zone"></select></label>
					<label>Nombre de places <input type="number" class="bha-auto-qty" min="1" value="2"></label>
					<button type="button" class="bha-auto-btn">Trouver les meilleures places</button>
				</div>
				<p class="bha-auto-msg" role="status"></p>
			</div>
			<div class="bha-legend" aria-hidden="true"></div>
			<div class="bha-map-wrap"><div class="bha-plan" role="group" aria-label="Plan de salle"></div></div>
			<form class="bha-form" novalidate>
				<h3><?php echo $admin ? 'Billets à créer' : 'Votre sélection'; ?></h3>
				<p class="bha-hint">Cliquez sur les places libres du plan<?php echo $admin ? ' (les places bloquées sont aussi utilisables ici)' : ''; ?>.</p>
				<div class="bha-cart"></div>
				<?php if ( ! $admin ) : ?>
					<div class="bha-promo">
						<input type="text" class="bha-promo-input" placeholder="Code promo" autocomplete="off" aria-label="Code promo">
						<button type="button" class="bha-promo-btn">Appliquer</button>
						<span class="bha-promo-msg" role="status"></span>
					</div>
				<?php endif; ?>
				<div class="bha-totals"></div>
				<h3><?php echo $admin ? 'Destinataire (reçoit les billets par e-mail)' : 'Vos coordonnées'; ?></h3>
				<div class="bha-fields">
					<label>Prénom *<input name="first_name" required autocomplete="given-name"></label>
					<label>Nom *<input name="last_name" required autocomplete="family-name"></label>
					<label>E-mail *<?php echo $admin ? '' : ' <small>(vos billets y seront envoyés)</small>'; ?><input type="email" name="email" required autocomplete="email"></label>
					<label>Téléphone<?php echo $config['phoneRequired'] ? ' *' : ''; ?><input type="tel" name="phone" <?php echo $config['phoneRequired'] ? 'required' : ''; ?> autocomplete="tel"></label>
					<?php if ( $admin ) : ?>
						<label class="bha-full">Type
							<select name="mode">
								<option value="invitation">Invitation (gratuite)</option>
								<option value="manual">Vente hors ligne au tarif choisi</option>
							</select>
						</label>
						<?php if ( ! empty( $config['entrances'] ) ) : ?>
							<label class="bha-full bha-invite-gate">Porte d'accès
								<select name="entrance">
									<option value="">Selon la place</option>
									<?php foreach ( $config['entrances'] as $x ) : ?>
										<option value="<?php echo esc_attr( $x['id'] ); ?>"><?php echo esc_html( $x['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
								<small>Si une porte est choisie, les billets de cette invitation ne passent que par elle.</small>
							</label>
						<?php endif; ?>
						<div class="bha-full bha-manual-discount" hidden>
							<label>Nature du paiement *
								<select name="payment">
									<option value="">— Choisir —</option>
									<?php foreach ( BHA_Orders::PAYMENTS as $k => $label ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label>Remise
								<span class="bha-discount-row">
									<input type="number" name="discount" min="0" step="0.01" value="" placeholder="0">
									<select name="discount_type"><option value="percent">%</option><option value="amount">€</option></select>
								</span>
							</label>
							<small>Remise individuelle sur cette vente (ex. 10 % pour un bénévole).</small>
						</div>
						<label class="bha-full">Message personnel (ajouté à l'e-mail)<textarea name="message" rows="3"></textarea></label>
					<?php else : ?>
						<label class="bha-hp" aria-hidden="true">Site web<input name="website" tabindex="-1" autocomplete="off"></label>
						<label class="bha-check bha-full bha-terms">
							<input type="checkbox" name="accept_terms" value="1" required>
							<span>J'accepte les <?php if ( $config['termsUrl'] ) : ?><a href="<?php echo esc_url( $config['termsUrl'] ); ?>" target="_blank" rel="noopener" title="Conditions générales de vente (s'ouvre dans un nouvel onglet)">CGV</a><?php else : ?>CGV<?php endif; ?> *</span>
						</label>
					<?php endif; ?>
				</div>
				<p class="bha-error" role="alert" hidden></p>
				<button type="submit" class="bha-pay" disabled><?php echo $admin ? 'Créer et envoyer les billets' : 'Payer avec HelloAsso'; ?></button>
				<?php if ( ! $admin ) : ?>
					<p class="bha-small">Paiement sécurisé par HelloAsso. Vos places sont bloquées <?php echo (int) $config['holdMinutes']; ?> minutes pendant le paiement. Un billet PDF nominatif par participant vous est envoyé par e-mail dès le paiement validé.</p>
				<?php endif; ?>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_return() {
		$order = BHA_DB::get_order_by_key( sanitize_text_field( wp_unslash( $_GET['bha_order'] ) ) );
		$ret   = sanitize_key( $_GET['bha_ret'] ?? 'return' );
		if ( ! $order ) {
			return '<div class="bha"><p class="bha-notice">Commande introuvable.</p></div>';
		}
		$event = BHA_DB::get_event( $order->event_id );
		$again = $event ? add_query_arg( 'bha_event', $event->id, remove_query_arg( array( 'bha_order', 'bha_ret', 'checkoutIntentId', 'code', 'orderId', 'error' ) ) ) : home_url( '/' );

		// Dans tous les cas on demande à HelloAsso l'état réel du paiement.
		$check = true;
		if ( 'paid' !== $order->status ) {
			$check = BHA_Orders::check_and_confirm( $order );
			$order = BHA_DB::get_order( $order->id );
		}

		if ( 'paid' === $order->status ) {
			$tickets = BHA_DB::order_tickets( $order->id );
			ob_start();
			?>
			<div class="bha bha-done">
				<div class="bha-success">✓</div>
				<h2>Merci <?php echo esc_html( $order->first_name ); ?>, votre réservation est confirmée !</h2>
				<p>Vos billets ont été envoyés à <strong><?php echo esc_html( $order->email ); ?></strong> (un PDF par participant). Pensez à vérifier vos courriers indésirables.</p>
				<?php if ( $event ) : ?>
					<p class="bha-meta"><strong><?php echo esc_html( $event->title ); ?></strong> — <?php echo esc_html( BHA_DB::format_date( $event->starts_at ) ); ?></p>
				<?php endif; ?>
				<ul class="bha-done-list">
					<?php foreach ( $tickets as $t ) : ?>
						<li><strong><?php echo esc_html( BHA_DB::attendee( $t, $order ) ); ?></strong> — <?php echo esc_html( BHA_DB::where( $t ) . ' · ' . $t->price_name ); ?><?php echo 'conflict' === $t->status ? ' <em>(place indisponible : l\'association va vous contacter)</em>' : ''; ?></li>
					<?php endforeach; ?>
				</ul>
				<p><a class="bha-pay" href="<?php echo esc_url( self::pdf_url( $order ) ); ?>" target="_blank" rel="noopener">Télécharger mes billets (PDF)</a></p>
			</div>
			<?php
			return ob_get_clean();
		}

		if ( 'refunded' === $order->status ) {
			return '<div class="bha"><p class="bha-notice">Cette commande a été remboursée : ses billets ne sont plus valables.</p></div>';
		}

		if ( 'return' === $ret && 'pending' === $order->status ) {
			// Le paiement peut mettre quelques secondes à être confirmé par HelloAsso.
			return '<div class="bha"><p class="bha-notice">Votre paiement est en cours de vérification… Cette page va se rafraîchir automatiquement.</p>'
				. '<script>setTimeout(function(){location.reload();},4000);</script></div>';
		}

		if ( 'return' === $ret ) {
			return '<div class="bha"><p class="bha-notice">Nous n\'avons pas encore pu confirmer votre paiement. Si votre compte a été débité, vous recevrez vos billets par e-mail dans l\'heure ; sinon l\'association vous contactera.</p></div>';
		}

		// HelloAsso injoignable : on ne libère rien et on n'affirme rien sur le débit.
		if ( is_wp_error( $check ) ) {
			return '<div class="bha"><p class="bha-notice">Nous n\'arrivons pas à vérifier votre paiement auprès d\'HelloAsso pour le moment. Si vous avez payé, vos billets arriveront par e-mail ; sinon vos places seront libérées automatiquement.</p></div>';
		}

		if ( 'pending' === $order->status ) {
			BHA_Orders::cancel( $order, 'back' === $ret ? 'Paiement abandonné par l\'acheteur' : 'Erreur de paiement HelloAsso' );
		}
		$msg = 'error' === $ret ? 'Le paiement n\'a pas pu aboutir.' : 'Le paiement a été annulé.';
		return '<div class="bha"><p class="bha-notice">' . esc_html( $msg ) . ' Vos places ont été libérées. HelloAsso n\'a enregistré aucun paiement pour cette commande.</p>'
			. '<p><a class="bha-pay" href="' . esc_url( $again ) . '">Revenir à la billetterie</a></p></div>';
	}
}
