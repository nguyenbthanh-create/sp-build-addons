<?php
defined( 'ABSPATH' ) || exit;

/**
 * Accès aux données.
 *
 * Plan de salle (events.layout, JSON, version 2). Unités = cases de la grille.
 * {
 *   "v": 2,
 *   "stage": {"label":"SCÈNE","x":0,"y":0,"w":16,"h":2},
 *   "zones": [ {"id":"z1","name":"Tribune","color":"#3b7dd8",
 *               "prices":[{"id":"p1","name":"Adulte","price":1000},{"id":"p2","name":"Enfant","price":500}]} ],
 *   "sections": [
 *     {"id":"s1","name":"Parterre","type":"seats","style":"flat|gradin","x":0,"y":3,
 *      "rows":[{"label":"A","start":1,"step":1,"dir":"ltr","cells":[{"z":"z1"},{"z":"z1","n":"12","b":1},null]}]},
 *     {"id":"s2","name":"Fosse","type":"free","x":18,"y":3,"w":8,"h":6,"zone":"z1","capacity":200,"onsale":150}
 *   ]
 * }
 * Cellule : null = vide/allée ; z = zone tarifaire ; n = numéro personnalisé ; b = bloquée (pas en vente en ligne).
 * Identifiant d'une place numérotée : "<rang>-<numéro>" (les noms de rangs sont uniques dans tout le plan).
 * Bloc de tables (formule repas) : {"type":"tables","zone":"z3","tables":[{"size":8,"count":6,"onsale":6},{"size":4,"count":5,"onsale":4}]}
 *   Vente par table entière uniquement ; tables numérotées 1..N dans l'ordre des types ;
 *   billets identifiés "T:<bloc>:<n° table>:<convive>".
 * Bloc en placement libre : billets identifiés "F:<bloc>:<k>" avec k de 1 à capacity ;
 * k ≤ onsale est vendable en ligne, le reste est réservé aux invitations / ventes manuelles.
 */
class BHA_DB {

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'bha_' . $name;
	}

	public static function now() {
		return current_time( 'mysql' );
	}

	public static function local_dt( $mysql ) {
		return $mysql ? date_create_immutable( $mysql, wp_timezone() ) : null;
	}

	/* ====================== Événements ====================== */

	public static function get_event( $id ) {
		global $wpdb;
		$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'events' ) . ' WHERE id = %d', $id ) );
		if ( $e ) {
			$e->layout_data = self::decode_layout( $e->layout );
			$e->ticket_data = self::ticket_template( $e );
			$e->entrances_data = self::decode_entrances( $e->entrances ?? '' );
		}
		return $e;
	}

	public static function get_events( $only_published = false ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . self::t( 'events' );
		if ( $only_published ) {
			$sql .= $wpdb->prepare( " WHERE status = 'published' AND starts_at >= %s", gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS ) );
		}
		$sql .= ' ORDER BY starts_at ASC';
		return $wpdb->get_results( $sql );
	}

	public static function save_event( $data, $id = 0 ) {
		global $wpdb;
		if ( $id ) {
			$wpdb->update( self::t( 'events' ), $data, array( 'id' => $id ) );
			return $id;
		}
		$data['created_at'] = self::now();
		$wpdb->insert( self::t( 'events' ), $data );
		return (int) $wpdb->insert_id;
	}

	/** Date/heure de fin des ventes en ligne (par défaut : début de l'événement). */
	public static function sales_end( $event ) {
		return self::local_dt( $event->sales_end_at ? $event->sales_end_at : $event->starts_at );
	}

	public static function sales_open( $event ) {
		return 'published' === $event->status && self::sales_end( $event ) > date_create_immutable( 'now', wp_timezone() );
	}

	/* ====================== Entrées (contrôle par secteur) ====================== */

	/**
	 * Entrées : [ { id, name, all (toutes zones), sections: [ids de blocs], mode: block|warn,
	 * users: [comptes à qui l'entrée est réservée, vide = personne] } ].
	 * mode « block » : un billet d'un autre secteur est refusé (orientation vers la bonne entrée) ;
	 * mode « warn »  : avertissement, le contrôleur peut valider quand même.
	 */
	public static function decode_entrances( $json ) {
		$list = json_decode( (string) $json, true );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	public static function sanitize_entrances( $in, $layout ) {
		$valid = array();
		foreach ( (array) ( $layout['sections'] ?? array() ) as $s ) {
			$valid[ $s['id'] ] = true;
		}
		$out = array();
		$n   = 0;
		foreach ( (array) $in as $e ) {
			$name = sanitize_text_field( $e['name'] ?? '' );
			if ( '' === $name ) {
				continue;
			}
			$secs = array();
			foreach ( (array) ( $e['sections'] ?? array() ) as $sid ) {
				$sid = sanitize_key( $sid );
				if ( isset( $valid[ $sid ] ) ) {
					$secs[] = $sid;
				}
			}
			$users = array();
			foreach ( array_unique( array_map( 'intval', (array) ( $e['users'] ?? array() ) ) ) as $uid ) {
				if ( $uid > 0 && get_userdata( $uid ) ) {
					$users[] = $uid;
				}
			}
			$id    = sanitize_key( $e['id'] ?? '' );
			$out[] = array(
				'id'       => $id ? $id : 'e' . ( ++$n ) . substr( md5( $name . microtime() ), 0, 4 ),
				'name'     => mb_substr( $name, 0, 40 ),
				'all'      => ! empty( $e['all'] ) || ! $secs,
				'sections' => $secs,
				'mode'     => 'warn' === ( $e['mode'] ?? '' ) ? 'warn' : 'block',
				'users'    => $users,
			);
		}
		return wp_json_encode( $out );
	}

	public static function find_entrance( $event, $id ) {
		foreach ( $event->entrances_data as $e ) {
			if ( $e['id'] === $id ) {
				return $e;
			}
		}
		return null;
	}

	/** Bloc (id) auquel appartient un billet. */
	public static function ticket_section( $event, $t, $seats = null ) {
		$sid = (string) $t->seat_id;
		if ( 0 === strpos( $sid, 'F:' ) || 0 === strpos( $sid, 'T:' ) ) {
			return explode( ':', $sid )[1] ?? '';
		}
		$seats = null === $seats ? self::seats( $event ) : $seats;
		return $seats[ $sid ]['section'] ?? '';
	}

	/** Entrée acceptant un bloc ? $gate : porte imposée à l'invitation, qui remplace alors celle de la place. */
	public static function entrance_accepts( $entrance, $section_id, $gate = '' ) {
		if ( '' !== $gate ) {
			return $entrance['id'] === $gate;
		}
		return ! empty( $entrance['all'] ) || in_array( $section_id, (array) $entrance['sections'], true );
	}

	/** Noms des entrées qui acceptent un bloc (pour orienter) : celles du bloc, sinon celles « toutes zones ». */
	public static function entrances_for( $event, $section_id, $gate = '' ) {
		if ( '' !== $gate ) {
			$e = self::find_entrance( $event, $gate );
			return $e ? array( $e['name'] ) : array();
		}
		$names = array();
		$all   = array();
		foreach ( $event->entrances_data as $e ) {
			if ( ! empty( $e['all'] ) ) {
				$all[] = $e['name'];
			} elseif ( in_array( $section_id, (array) $e['sections'], true ) ) {
				$names[] = $e['name'];
			}
		}
		return $names ? $names : $all;
	}

	public static function log_scan( $event_id, $ticket_id, $result, $message, $ctx = array() ) {
		global $wpdb;
		$wpdb->insert(
			self::t( 'scans' ),
			array(
				'event_id'   => (int) $event_id,
				'ticket_id'  => (int) $ticket_id,
				'user_id'    => get_current_user_id(),
				'device'     => mb_substr( sanitize_text_field( $ctx['device'] ?? '' ), 0, 60 ),
				'entrance'   => sanitize_key( $ctx['entrance'] ?? '' ),
				'result'     => $result,
				'message'    => mb_substr( $message, 0, 250 ),
				'created_at' => self::now(),
			)
		);
	}

	/* ====================== Billet (textes) ====================== */

	public static function ticket_defaults( $event = null ) {
		return array(
			'presents'     => mb_strtoupper( BHA_Settings::get( 'asso_name' ) ) . ' PRÉSENTE',
			'title_main'   => $event ? $event->title : '',
			'title_sub'    => '',
			'tagline'      => '',
			'venue_name'   => $event ? $event->venue : '',
			'venue_detail' => '',
			'hours_1'      => '',
			'hours_2'      => '',
			'info'         => array(
				array( 'title' => 'Accès & horaires', 'text' => '' ),
				array( 'title' => 'Placement', 'text' => '' ),
				array( 'title' => 'Conditions', 'text' => '' ),
			),
			'notice_title' => 'Présentez ce billet imprimé ou sur votre téléphone.',
			'notice_text'  => 'Chaque QR code est unique et ne peut être scanné qu\'une seule fois à l\'entrée.',
		);
	}

	public static function ticket_template( $event ) {
		$t = json_decode( (string) ( $event->ticket ?? '' ), true );
		$d = self::ticket_defaults( $event );
		$t = is_array( $t ) ? wp_parse_args( $t, $d ) : $d;
		$t['info'] = array_slice( array_values( (array) $t['info'] ), 0, 3 );
		while ( count( $t['info'] ) < 3 ) {
			$t['info'][] = array( 'title' => '', 'text' => '' );
		}
		return $t;
	}

	public static function sanitize_ticket( $in ) {
		$out = array();
		foreach ( array( 'presents', 'title_main', 'title_sub', 'tagline', 'venue_name', 'venue_detail', 'hours_1', 'hours_2', 'notice_title', 'notice_text' ) as $k ) {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
		$out['info'] = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$out['info'][] = array(
				'title' => sanitize_text_field( $in['info'][ $i ]['title'] ?? '' ),
				'text'  => sanitize_textarea_field( $in['info'][ $i ]['text'] ?? '' ),
			);
		}
		return wp_json_encode( $out );
	}

	/* ====================== Plan de salle ====================== */

	public static function default_layout() {
		$rows = array();
		foreach ( range( 'A', 'H' ) as $r ) {
			$cells = array();
			for ( $i = 0; $i < 14; $i++ ) {
				$cells[] = 7 === $i ? null : array( 'z' => 'z1' );
			}
			$rows[] = array( 'label' => $r, 'start' => 1, 'step' => 1, 'dir' => 'ltr', 'cells' => $cells );
		}
		return array(
			'v'        => 2,
			'stage'    => array( 'label' => 'SCÈNE', 'x' => 2, 'y' => 0, 'w' => 12, 'h' => 2 ),
			'zones'    => array(
				array(
					'id'     => 'z1',
					'name'   => 'Parterre',
					'color'  => '#3b7dd8',
					'prices' => array(
						array( 'id' => 'p1', 'name' => 'Adulte', 'price' => 1500 ),
						array( 'id' => 'p2', 'name' => 'Enfant', 'price' => 800 ),
					),
				),
			),
			'sections' => array(
				array( 'id' => 's1', 'name' => 'Parterre', 'type' => 'seats', 'style' => 'flat', 'x' => 0, 'y' => 3, 'rows' => $rows ),
			),
		);
	}

	/** Décode un plan, en convertissant au besoin l'ancien format (v1). */
	public static function decode_layout( $json ) {
		$l = is_array( $json ) ? $json : json_decode( (string) $json, true );
		if ( ! is_array( $l ) ) {
			return array( 'v' => 2, 'stage' => array( 'label' => 'SCÈNE', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 2 ), 'zones' => array(), 'sections' => array() );
		}
		if ( empty( $l['v'] ) ) {
			// Format v1 : categories (1 prix chacune) + rows à plat.
			$zones = array();
			foreach ( (array) ( $l['categories'] ?? array() ) as $c ) {
				$zones[] = array(
					'id'     => $c['id'],
					'name'   => $c['name'],
					'color'  => $c['color'],
					'prices' => array( array( 'id' => 'p1', 'name' => $c['name'], 'price' => (int) $c['price'] ) ),
				);
			}
			$rows = array();
			$w    = 0;
			foreach ( (array) ( $l['rows'] ?? array() ) as $r ) {
				$cells = array();
				foreach ( (array) $r['cells'] as $c ) {
					$cells[] = is_string( $c ) ? array( 'z' => $c ) : null;
				}
				$w      = max( $w, count( $cells ) );
				$rows[] = array( 'label' => $r['label'], 'start' => 1, 'step' => 1, 'dir' => 'ltr', 'cells' => $cells );
			}
			$l = array(
				'v'        => 2,
				'stage'    => array( 'label' => $l['stage'] ?? 'SCÈNE', 'x' => 1, 'y' => 0, 'w' => max( 4, $w ), 'h' => 2 ),
				'zones'    => $zones,
				'sections' => array( array( 'id' => 's1', 'name' => 'Salle', 'type' => 'seats', 'style' => 'flat', 'x' => 0, 'y' => 3, 'rows' => $rows ) ),
			);
		}
		$l['stage']    = wp_parse_args( (array) ( $l['stage'] ?? array() ), array( 'label' => 'SCÈNE', 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 2 ) );
		$l['zones']    = (array) ( $l['zones'] ?? array() );
		$l['sections'] = (array) ( $l['sections'] ?? array() );
		return $l;
	}

	/**
	 * Valide et nettoie un plan reçu de l'éditeur.
	 * Renvoie [ json, erreurs[] ].
	 */
	public static function sanitize_layout( $json ) {
		$l      = self::decode_layout( $json );
		$errors = array();
		$int    = function ( $v, $min, $max ) {
			return max( $min, min( $max, (int) $v ) );
		};
		$key    = function ( $v ) {
			return substr( preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $v ) ), 0, 20 );
		};

		$zones = array();
		foreach ( $l['zones'] as $z ) {
			$id = $key( $z['id'] ?? '' );
			if ( ! $id || isset( $zones[ $id ] ) ) {
				continue;
			}
			$prices = array();
			foreach ( (array) ( $z['prices'] ?? array() ) as $p ) {
				$pid = $key( $p['id'] ?? '' );
				if ( ! $pid || isset( $prices[ $pid ] ) ) {
					continue;
				}
				$prices[ $pid ] = array(
					'id'    => $pid,
					'name'  => sanitize_text_field( $p['name'] ?? '' ),
					'price' => max( 0, (int) ( $p['price'] ?? 0 ) ),
				);
			}
			if ( ! $prices ) {
				$errors[] = 'La zone « ' . sanitize_text_field( $z['name'] ?? $id ) . ' » n\'a aucun tarif.';
			}
			$color        = sanitize_hex_color( $z['color'] ?? '' );
			$zones[ $id ] = array(
				'id'     => $id,
				'name'   => sanitize_text_field( $z['name'] ?? $id ),
				'color'  => $color ? $color : '#3b7dd8',
				'prices' => array_values( $prices ),
			);
		}

		$sections = array();
		$labels   = array();
		$sids     = array();
		foreach ( $l['sections'] as $s ) {
			$sid = $key( $s['id'] ?? '' );
			if ( ! $sid || isset( $sids[ $sid ] ) ) {
				continue;
			}
			$sids[ $sid ] = true;
			$base         = array(
				'id'   => $sid,
				'name' => sanitize_text_field( $s['name'] ?? '' ),
				'x'    => $int( $s['x'] ?? 0, 0, 300 ),
				'y'    => $int( $s['y'] ?? 0, 0, 300 ),
			);
			if ( 'tables' === ( $s['type'] ?? '' ) ) {
				$zone = $key( $s['zone'] ?? '' );
				if ( ! isset( $zones[ $zone ] ) ) {
					$errors[] = 'Le bloc de tables « ' . $base['name'] . ' » n\'a pas de zone tarifaire valide.';
					continue;
				}
				$types = array();
				foreach ( array_slice( (array) ( $s['tables'] ?? array() ), 0, 10 ) as $tt ) {
					$size  = $int( $tt['size'] ?? 0, 1, 30 );
					$count = $int( $tt['count'] ?? 0, 0, 500 );
					if ( $count < 1 ) {
						continue;
					}
					$types[] = array( 'size' => $size, 'count' => $count, 'onsale' => $int( $tt['onsale'] ?? $count, 0, $count ) );
				}
				$sections[] = $base + array(
					'type'   => 'tables',
					'w'      => $int( $s['w'] ?? 8, 2, 200 ),
					'h'      => $int( $s['h'] ?? 5, 2, 200 ),
					'zone'   => $zone,
					'label'  => sanitize_text_field( $s['label'] ?? '' ),
					'tables' => $types,
					// Menus enfants en supplément : tarif de la zone utilisé + maximum par table.
					'extra_price' => ( function () use ( $s, $zones, $zone, $key ) {
						$pid = $key( $s['extra_price'] ?? '' );
						return ( $pid && BHA_DB::find_price( $zones[ $zone ], $pid ) ) ? $pid : '';
					} )(),
					'extra_max'   => $int( $s['extra_max'] ?? 4, 0, 30 ),
				);
				continue;
			}
			if ( 'free' === ( $s['type'] ?? '' ) ) {
				$zone = $key( $s['zone'] ?? '' );
				if ( ! isset( $zones[ $zone ] ) ) {
					$errors[] = 'Le bloc « ' . $base['name'] . ' » n\'a pas de zone tarifaire valide.';
					continue;
				}
				$cap        = $int( $s['capacity'] ?? 0, 0, 20000 );
				$sections[] = $base + array(
					'type'     => 'free',
					'w'        => $int( $s['w'] ?? 6, 2, 200 ),
					'h'        => $int( $s['h'] ?? 4, 2, 200 ),
					'zone'     => $zone,
					'capacity' => $cap,
					'onsale'   => $int( $s['onsale'] ?? $cap, 0, $cap ),
				);
				continue;
			}
			$rows = array();
			foreach ( array_slice( (array) ( $s['rows'] ?? array() ), 0, 200 ) as $r ) {
				$label = substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $r['label'] ?? '' ) ), 0, 8 );
				if ( '' === $label ) {
					continue;
				}
				if ( isset( $labels[ $label ] ) ) {
					$errors[] = 'Le rang « ' . $label . ' » existe deux fois (les noms de rangs doivent être uniques sur tout le plan).';
					continue;
				}
				$labels[ $label ] = true;
				$cells            = array();
				foreach ( array_slice( (array) ( $r['cells'] ?? array() ), 0, 200 ) as $c ) {
					if ( is_array( $c ) && isset( $zones[ $key( $c['z'] ?? '' ) ] ) ) {
						$cell = array( 'z' => $key( $c['z'] ) );
						$n    = substr( preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $c['n'] ?? '' ) ), 0, 6 );
						if ( '' !== $n ) {
							$cell['n'] = $n;
						}
						if ( ! empty( $c['b'] ) ) {
							$cell['b'] = 1;
						}
						$cells[] = $cell;
					} else {
						$cells[] = null;
					}
				}
				$rows[] = array(
					'label' => $label,
					'shift' => $int( $r['shift'] ?? 0, 0, 160 ), // décalage en demi-places (quinconce)
					'start' => $int( $r['start'] ?? 1, 0, 9999 ),
					'step'  => 2 === (int) ( $r['step'] ?? 1 ) ? 2 : 1,
					'dir'   => 'rtl' === ( $r['dir'] ?? '' ) ? 'rtl' : 'ltr',
					'cells' => $cells,
				);
			}
			$sections[] = $base + array(
				'type'  => 'seats',
				'style' => 'gradin' === ( $s['style'] ?? '' ) ? 'gradin' : 'flat',
				'rows'  => $rows,
			);
		}

		$out = array(
			'v'        => 2,
			'stage'    => array(
				'label' => sanitize_text_field( $l['stage']['label'] ),
				'x'     => $int( $l['stage']['x'], 0, 300 ),
				'y'     => $int( $l['stage']['y'], 0, 300 ),
				'w'     => $int( $l['stage']['w'], 1, 300 ),
				'h'     => $int( $l['stage']['h'], 1, 100 ),
			),
			'zones'    => array_values( $zones ),
			'sections' => $sections,
		);

		// Doublons de numéros dans un même rang (numéros personnalisés).
		self::seats( $out );
		$dups = self::$last_duplicates;
		if ( $dups ) {
			$errors[] = 'Places en double : ' . implode( ', ', array_unique( $dups ) ) . '. Corrigez les numéros personnalisés.';
		}
		return array( wp_json_encode( $out ), $errors );
	}

	public static $last_duplicates = array();

	/** Numérotation d'un rang : renvoie [ index de cellule => numéro affiché ]. Même logique que plan.js. */
	public static function row_numbers( $row ) {
		$idx = array();
		foreach ( $row['cells'] as $i => $c ) {
			if ( $c ) {
				$idx[] = $i;
			}
		}
		if ( 'rtl' === ( $row['dir'] ?? 'ltr' ) ) {
			$idx = array_reverse( $idx );
		}
		$n    = (int) ( $row['start'] ?? 1 );
		$step = (int) ( $row['step'] ?? 1 ) ?: 1;
		$out  = array();
		foreach ( $idx as $i ) {
			$out[ $i ] = isset( $row['cells'][ $i ]['n'] ) && '' !== $row['cells'][ $i ]['n'] ? (string) $row['cells'][ $i ]['n'] : (string) $n;
			$n        += $step;
		}
		return $out;
	}

	public static function zones( $layout ) {
		$z = array();
		foreach ( $layout['zones'] as $zone ) {
			$z[ $zone['id'] ] = $zone;
		}
		return $z;
	}

	public static function find_price( $zone, $price_id ) {
		foreach ( (array) ( $zone['prices'] ?? array() ) as $p ) {
			if ( $p['id'] === $price_id ) {
				return $p;
			}
		}
		return null;
	}

	/** Places numérotées : id => infos. */
	public static function seats( $event ) {
		$layout = is_object( $event ) ? $event->layout_data : $event;
		$zones  = self::zones( $layout );
		$seats  = array();
		$dups   = array();
		foreach ( $layout['sections'] as $sec ) {
			if ( 'seats' !== ( $sec['type'] ?? 'seats' ) ) {
				continue;
			}
			foreach ( (array) $sec['rows'] as $r ) {
				foreach ( self::row_numbers( $r ) as $i => $num ) {
					$cell = $r['cells'][ $i ];
					if ( ! isset( $zones[ $cell['z'] ] ) ) {
						continue;
					}
					$id = $r['label'] . '-' . $num;
					if ( isset( $seats[ $id ] ) ) {
						$dups[] = $id;
						continue;
					}
					$z            = $zones[ $cell['z'] ];
					$seats[ $id ] = array(
						'id'           => $id,
						'label'        => 'Rang ' . $r['label'] . ' – Place ' . $num,
						'row'          => $r['label'],
						'num'          => $num,
						'section'      => $sec['id'],
						'section_name' => $sec['name'],
						'zone'         => $z['id'],
						'zone_name'    => $z['name'],
						'color'        => $z['color'],
						'blocked'      => ! empty( $cell['b'] ),
					);
				}
			}
		}
		self::$last_duplicates = $dups;
		return $seats;
	}

	/** Blocs en placement libre : id => bloc. */
	public static function free_sections( $event ) {
		$layout = is_object( $event ) ? $event->layout_data : $event;
		$out    = array();
		foreach ( $layout['sections'] as $sec ) {
			if ( 'free' === ( $sec['type'] ?? '' ) ) {
				$out[ $sec['id'] ] = $sec;
			}
		}
		return $out;
	}

	/** Blocs de tables : id => bloc. */
	public static function table_sections( $event ) {
		$layout = is_object( $event ) ? $event->layout_data : $event;
		$out    = array();
		foreach ( $layout['sections'] as $sec ) {
			if ( 'tables' === ( $sec['type'] ?? '' ) ) {
				$out[ $sec['id'] ] = $sec;
			}
		}
		return $out;
	}

	/** Liste des tables d'un bloc : [ n° => [ 'no', 'size', 'online' (en vente en ligne) ] ]. */
	public static function table_list( $sec ) {
		$out = array();
		$no  = 1;
		foreach ( (array) $sec['tables'] as $tt ) {
			for ( $i = 0; $i < (int) $tt['count']; $i++, $no++ ) {
				$out[ $no ] = array( 'no' => $no, 'size' => (int) $tt['size'], 'online' => $i < (int) $tt['onsale'] );
			}
		}
		return $out;
	}

	public static function capacity( $event ) {
		$n = count( self::seats( $event ) );
		foreach ( self::free_sections( $event ) as $f ) {
			$n += (int) $f['capacity'];
		}
		foreach ( self::table_sections( $event ) as $t ) {
			foreach ( $t['tables'] as $tt ) {
				$n += (int) $tt['size'] * (int) $tt['count'];
			}
		}
		return $n;
	}

	/** Verrous actifs (places numérotées retenues/vendues + cases de placement libre). */
	public static function locks( $event_id ) {
		global $wpdb;
		return $wpdb->get_col( $wpdb->prepare( 'SELECT seat_lock FROM ' . self::t( 'tickets' ) . ' WHERE event_id = %d AND seat_lock IS NOT NULL', $event_id ) );
	}

	/**
	 * Disponibilités pour l'affichage : places prises + places restantes par bloc libre.
	 */
	public static function availability( $event ) {
		$locks = self::locks( $event->id );
		$taken  = array();
		$used   = array();
		$tables = array();
		foreach ( $locks as $l ) {
			if ( 0 === strpos( $l, 'T:' ) ) {
				$p = explode( ':', $l );
				$tables[ $p[1] ][ (int) $p[2] ] = true;
			} elseif ( 0 === strpos( $l, 'F:' ) ) {
				$p = explode( ':', $l );
				$used[ $p[1] ][ (int) $p[2] ] = true;
			} else {
				$taken[] = $l;
			}
		}
		$free = array();
		foreach ( self::free_sections( $event ) as $id => $s ) {
			$u_online = 0;
			foreach ( array_keys( $used[ $id ] ?? array() ) as $k ) {
				if ( $k <= $s['onsale'] ) {
					$u_online++;
				}
			}
			$free[ $id ] = array(
				'online' => max( 0, (int) $s['onsale'] - $u_online ),
				'total'  => max( 0, (int) $s['capacity'] - count( $used[ $id ] ?? array() ) ),
			);
		}
		// Tables : restantes par taille (en ligne / au total) et n° des tables prises.
		$tab = array();
		foreach ( self::table_sections( $event ) as $id => $s ) {
			$sizes = array();
			foreach ( self::table_list( $s ) as $no => $t ) {
				$k = (string) $t['size'];
				if ( ! isset( $sizes[ $k ] ) ) {
					$sizes[ $k ] = array( 'size' => $t['size'], 'online' => 0, 'total' => 0 );
				}
				if ( ! isset( $tables[ $id ][ $no ] ) ) {
					$sizes[ $k ]['total']++;
					if ( $t['online'] ) {
						$sizes[ $k ]['online']++;
					}
				}
			}
			$tab[ $id ] = array(
				'sizes' => array_values( $sizes ),
				'taken' => array_keys( $tables[ $id ] ?? array() ),
			);
		}
		return array( 'taken' => $taken, 'free' => $free, 'tables' => $tab );
	}

	public static function event_stats( $event_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) n, SUM(price_cents) total FROM ' . self::t( 'tickets' ) . ' WHERE event_id = %d GROUP BY status', $event_id ), OBJECT_K );
		$get  = function ( $s, $f ) use ( $rows ) {
			return isset( $rows[ $s ] ) ? (int) $rows[ $s ]->$f : 0;
		};
		$inv  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'tickets' ) . ' t INNER JOIN ' . self::t( 'orders' ) . " o ON o.id = t.order_id WHERE t.event_id = %d AND o.kind = 'invitation' AND t.status IN ('valid','used')", $event_id ) );
		$net  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(GREATEST(0, CAST(total_cents AS SIGNED) - CAST(fees_cents AS SIGNED) - CAST(refunded_cents AS SIGNED))) FROM ' . self::t( 'orders' ) . " WHERE event_id = %d AND status IN ('paid','refunded')", $event_id ) );
		return array(
			'held'        => $get( 'held', 'n' ),
			'valid'       => $get( 'valid', 'n' ),
			'used'        => $get( 'used', 'n' ),
			'sold'        => $get( 'valid', 'n' ) + $get( 'used', 'n' ),
			'invitations' => $inv,
			'revenue'     => $net,
		);
	}

	/* ====================== Commandes & billets ====================== */

	public static function get_order( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'orders' ) . ' WHERE id = %d', $id ) );
	}

	public static function get_order_by_key( $key ) {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', (string) $key ) ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'orders' ) . ' WHERE order_key = %s', $key ) );
	}

	public static function get_order_by_intent( $intent_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'orders' ) . ' WHERE checkout_intent_id = %d', $intent_id ) );
	}

	public static function order_tickets( $order_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'tickets' ) . ' WHERE order_id = %d ORDER BY id', $order_id ) );
	}

	public static function get_ticket_by_code( $code ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'tickets' ) . ' WHERE code = %s', $code ) );
	}

	public static function attendee( $t, $order = null ) {
		$n = trim( $t->attendee_first . ' ' . mb_strtoupper( $t->attendee_last ) );
		if ( '' === $n && $order ) {
			$n = trim( $order->first_name . ' ' . mb_strtoupper( $order->last_name ) );
		}
		return $n;
	}

	public static function is_free_ticket( $t ) {
		return 0 === strpos( (string) $t->seat_id, 'F:' );
	}

	public static function is_table_ticket( $t ) {
		return 0 === strpos( (string) $t->seat_id, 'T:' );
	}

	/** Clé d'une table vendue (tous les convives d'une même table la partagent) : « T:<bloc>:<k> ». */
	public static function table_key( $t ) {
		$p = explode( ':', (string) $t->seat_id );
		return $p[0] . ':' . ( $p[1] ?? '' ) . ':' . ( $p[2] ?? '' );
	}

	/** Texte de placement d'un billet, ex. « Gradin · Rang K – Place 5 », « Fosse (placement libre) », « Tables VIP · Table 3 ». */
	public static function where( $t, $sep = ' · ' ) {
		if ( self::is_free_ticket( $t ) ) {
			return $t->section_name . ' (placement libre)';
		}
		if ( self::is_table_ticket( $t ) && '' === trim( (string) $t->seat_label ) ) {
			return $t->section_name . ' (table attribuée par l\'organisation)';
		}
		return trim( $t->section_name . $sep . $t->seat_label, ' ·–' );
	}

	public static function money( $cents ) {
		return number_format( $cents / 100, 2, ',', ' ' ) . ' €';
	}

	public static function format_date( $mysql, $with_time = true ) {
		$d = self::local_dt( $mysql );
		if ( ! $d ) {
			return (string) $mysql;
		}
		// Toujours en français, quelle que soit la langue du site.
		$days   = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
		$months = array( '', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
		$s      = $days[ (int) $d->format( 'w' ) ] . ' ' . (int) $d->format( 'j' ) . ( '1' === $d->format( 'j' ) ? 'er' : '' ) . ' ' . $months[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
		return $with_time ? $s . ' à ' . $d->format( 'G\hi' ) : $s;
	}
}
