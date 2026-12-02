<?php
defined( 'ABSPATH' ) || exit;

/**
 * Cycle de vie d'une commande :
 *   pending (places retenues N minutes) → paid (billets valides, e-mail envoyé)
 *                                       → expired / cancelled (places libérées)
 * Statuts d'un billet : held → valid → used   |   expired / cancelled / conflict
 * Types de commande (kind) : online (site + HelloAsso), invitation (gratuite), manual (vente hors ligne).
 */
class BHA_Orders {

	/** Nature du paiement d'une vente hors ligne (colonne payment). */
	const PAYMENTS = array(
		'cash'   => 'Espèces',
		'cheque' => 'Chèque',
		'card'   => 'Carte bancaire',
	);

	/**
	 * Crée une commande.
	 *
	 * @param int   $event_id
	 * @param array $items  [ ['seat'=>'A-3'] | ['section'=>'s2'], 'price'=>'p1', 'first'=>'', 'last'=>'' ]
	 * @param array $buyer  first_name, last_name, email, phone
	 * @param array $opts   mode (online|invitation|manual), promo, return_url, message, entrance (porte d'une invitation)
	 * @return array|WP_Error [ 'redirect' => url, 'order_id' => id ]
	 */
	public static function book( $event_id, array $items, array $buyer, array $opts = array() ) {
		global $wpdb;
		$mode   = $opts['mode'] ?? 'online';
		$mode   = in_array( $mode, array( 'online', 'invitation', 'manual' ), true ) ? $mode : 'online';
		$online = 'online' === $mode;

		$event = BHA_DB::get_event( $event_id );
		if ( ! $event ) {
			return new WP_Error( 'bha_event', 'Événement introuvable.' );
		}
		if ( $online && ! BHA_DB::sales_open( $event ) ) {
			return new WP_Error( 'bha_event', 'La billetterie en ligne de cet événement est fermée.' );
		}
		if ( ! $items ) {
			return new WP_Error( 'bha_seats', 'Choisissez au moins une place.' );
		}
		$main = count(
			array_filter(
				$items,
				function ( $it ) {
					// « extra » ne vaut que pour un menu enfant de table : ignoré sur une place ou un bloc libre.
					$it = (array) $it;
					return empty( $it['extra'] ) || empty( $it['table'] ) || ! empty( $it['seat'] ) || ! empty( $it['section'] );
				}
			)
		);
		if ( $online && $main > (int) $event->max_per_order ) {
			return new WP_Error( 'bha_seats', sprintf( 'Maximum %d billets par commande.', $event->max_per_order ) );
		}

		$b = array(
			'first_name' => mb_substr( sanitize_text_field( $buyer['first_name'] ?? '' ), 0, 100 ),
			'last_name'  => mb_substr( sanitize_text_field( $buyer['last_name'] ?? '' ), 0, 100 ),
			'email'      => sanitize_email( $buyer['email'] ?? '' ),
			'phone'      => mb_substr( sanitize_text_field( $buyer['phone'] ?? '' ), 0, 40 ),
		);
		if ( '' === $b['first_name'] || '' === $b['last_name'] || ! is_email( $b['email'] ) ) {
			return new WP_Error( 'bha_buyer', 'Merci de renseigner nom, prénom et une adresse e-mail valide.' );
		}
		if ( $online && BHA_Settings::get( 'phone_required' ) && strlen( preg_replace( '/\D/', '', $b['phone'] ) ) < 9 ) {
			return new WP_Error( 'bha_buyer', 'Merci de renseigner un numéro de téléphone valide.' );
		}

		$seats = BHA_DB::seats( $event );
		$free  = BHA_DB::free_sections( $event );
		$tabs  = BHA_DB::table_sections( $event );
		$zones = BHA_DB::zones( $event->layout_data );
		$groups = array(); // tables : « bloc|groupe » => nombre d'adultes
		$extras = array(); // tables : « bloc|groupe » => nombre de menus enfants en supplément

		// ---- Résolution des billets ----
		$lines    = array();
		$seen     = array();
		$subtotal = 0;
		foreach ( $items as $i => $it ) {
			$it = (array) $it;
			if ( ! empty( $it['seat'] ) ) {
				$sid = (string) $it['seat'];
				if ( ! isset( $seats[ $sid ] ) ) {
					return new WP_Error( 'bha_seats', 'Place inconnue : ' . $sid );
				}
				if ( isset( $seen[ $sid ] ) ) {
					return new WP_Error( 'bha_seats', 'Place sélectionnée deux fois : ' . $sid );
				}
				$seen[ $sid ] = true;
				$s            = $seats[ $sid ];
				if ( $online && $s['blocked'] ) {
					return new WP_Error( 'bha_taken', 'La place ' . $sid . ' n\'est pas en vente.', array( 'taken' => array( $sid ) ) );
				}
				$zone = $zones[ $s['zone'] ];
				$line = array(
					'extra'        => false,
					'seat_id'      => $sid,
					'free'         => null,
					'seat_label'   => $s['label'],
					'section_name' => $s['section_name'],
				);
			} elseif ( ! empty( $it['section'] ) && isset( $free[ $it['section'] ] ) ) {
				$sec  = $free[ $it['section'] ];
				$zone = $zones[ $sec['zone'] ] ?? null;
				if ( ! $zone ) {
					return new WP_Error( 'bha_seats', 'Bloc mal configuré.' );
				}
				$line = array(
					'extra'        => false,
					'seat_id'      => null,
					'free'         => $sec,
					'seat_label'   => 'Placement libre',
					'section_name' => $sec['name'],
				);
			} elseif ( ! empty( $it['table'] ) && isset( $tabs[ $it['table'] ] ) ) {
				// Table entière : tous les convives d'une même table partagent le même « groupe ».
				$sec  = $tabs[ $it['table'] ];
				$zone = $zones[ $sec['zone'] ] ?? null;
				$size = (int) ( $it['size'] ?? 0 );
				if ( ! $zone || ! in_array( $size, array_map( 'intval', wp_list_pluck( $sec['tables'], 'size' ) ), true ) ) {
					return new WP_Error( 'bha_seats', 'Taille de table inconnue.' );
				}
				$gkey  = $sec['id'] . '|' . preg_replace( '/[^a-z0-9_-]/i', '', (string) ( $it['group'] ?? '' ) );
				$extra = ! empty( $it['extra'] ); // menu enfant en supplément (ne compte pas dans la table)
				if ( $extra && empty( $sec['extra_price'] ) ) {
					return new WP_Error( 'bha_seats', 'Les menus enfants en supplément ne sont pas proposés pour ces tables.' );
				}
				if ( $extra ) {
					$extras[ $gkey ] = ( $extras[ $gkey ] ?? 0 ) + 1;
				} else {
					$groups[ $gkey ] = ( $groups[ $gkey ] ?? 0 ) + 1;
				}
				$line = array(
					'extra'        => $extra,
					'seat_id'      => null,
					'free'         => null,
					'table'        => $sec,
					'size'         => $size,
					'group'        => $gkey,
					'seat_label'   => 'Table',
					'section_name' => $sec['name'],
				);
			} else {
				return new WP_Error( 'bha_seats', 'Billet invalide.' );
			}

			if ( 'invitation' === $mode ) {
				$price = array( 'name' => 'Invitation', 'price' => 0 );
			} else {
				$price = BHA_DB::find_price( $zone, (string) ( $it['price'] ?? '' ) );
				if ( ! $price ) {
					if ( $online || empty( $zone['prices'] ) ) {
						return new WP_Error( 'bha_price', 'Choisissez un tarif pour chaque billet.' );
					}
					$price = $zone['prices'][0];
				}
			}

			if ( ! empty( $line['table'] ) && ! empty( $line['table']['extra_price'] ) && 'invitation' !== $mode ) {
				$is_extra_price = ( $price['id'] ?? '' ) === $line['table']['extra_price'];
				if ( $line['extra'] && ! $is_extra_price ) {
					$price = BHA_DB::find_price( $zone, $line['table']['extra_price'] );
				} elseif ( ! $line['extra'] && $is_extra_price ) {
					return new WP_Error( 'bha_price', 'Le menu enfant s\'ajoute en supplément : il ne remplace pas une place adulte.' );
				}
				if ( ! $price ) {
					return new WP_Error( 'bha_price', 'Tarif du menu enfant introuvable.' );
				}
			}

			$first = mb_substr( sanitize_text_field( $it['first'] ?? '' ), 0, 100 );
			$last  = mb_substr( sanitize_text_field( $it['last'] ?? '' ), 0, 100 );
			if ( '' === $first && '' === $last ) {
				if ( $online ) {
					return new WP_Error( 'bha_names', 'Merci d\'indiquer le nom et le prénom du participant pour chaque billet.' );
				}
				$first = $b['first_name'];
				$last  = $b['last_name'];
			} elseif ( '' === $first || '' === $last ) {
				return new WP_Error( 'bha_names', 'Merci d\'indiquer le nom ET le prénom de chaque participant.' );
			}

			$line['zone']       = $zone['id'];
			$line['price_id']   = $price['id'] ?? '';
			$line['zone_name']  = $zone['name'];
			$line['price_name'] = $price['name'];
			$line['price']      = (int) $price['price'];
			$line['first']      = $first;
			$line['last']       = $last;
			$subtotal          += $line['price'];
			$lines[]            = $line;
		}

		// Une table se vend entière : exactement « taille » convives par table.
		foreach ( $lines as $l ) {
			if ( empty( $l['table'] ) ) {
				continue;
			}
			if ( ( $groups[ $l['group'] ] ?? 0 ) !== $l['size'] ) {
				return new WP_Error( 'bha_seats', sprintf( 'Les tables se réservent entières : une table de %d = %d adultes.', $l['size'], $l['size'] ) );
			}
			$max = (int) ( $l['table']['extra_max'] ?? 0 );
			if ( ( $extras[ $l['group'] ] ?? 0 ) > $max ) {
				return new WP_Error( 'bha_seats', sprintf( 'Maximum %d menu(s) enfant(s) en supplément par table.', $max ) );
			}
		}

		// ---- Montants ----
		$promo = null;
		if ( $online && '' !== trim( (string) ( $opts['promo'] ?? '' ) ) ) {
			$promo = BHA_Promos::validate( $opts['promo'], $event->id );
			if ( is_wp_error( $promo ) ) {
				return $promo;
			}
		}
		$disc     = BHA_Promos::discount( $promo, $lines );
		if ( $promo && ! $disc['count'] ) {
			return new WP_Error( 'bha_promo', 'Le code ' . $promo->code . ' ne s\'applique à aucun des billets choisis (' . BHA_Promos::scope_label( $promo, $event ) . ').' );
		}
		$discount = $disc['amount'];

		// Vente hors ligne : remise individuelle saisie dans l'administration (% ou €).
		$manual_note = '';
		$payment     = '';
		if ( 'manual' === $mode ) {
			$payment = (string) ( $opts['payment'] ?? '' );
			if ( ! isset( self::PAYMENTS[ $payment ] ) ) {
				return new WP_Error( 'bha_payment_kind', 'Choisissez la nature du paiement.' );
			}
			$dv = (float) str_replace( ',', '.', (string) ( $opts['discount'] ?? '0' ) );
			if ( $dv > 0 ) {
				if ( 'amount' === ( $opts['discount_type'] ?? 'percent' ) ) {
					$md          = (int) round( $dv * 100 );
					$manual_note = 'remise ' . BHA_DB::money( $md );
				} else {
					$dv          = min( 100, $dv );
					$md          = (int) round( $subtotal * $dv / 100 );
					$manual_note = 'remise ' . rtrim( rtrim( number_format( $dv, 2, ',', '' ), '0' ), ',' ) . ' %';
				}
				$discount = min( $subtotal, $discount + max( 0, $md ) );
			}
		}
		$net      = $subtotal - $discount;
		$fees     = ( $online && $net > 0 ) ? (int) BHA_Settings::get( 'fee_cents' ) : 0;
		$total    = $net + $fees;
		if ( $online && $total > 0 && ! BHA_HelloAsso::is_configured() ) {
			return new WP_Error( 'bha_config', 'Le paiement n\'est pas encore configuré. Contactez l\'association.' );
		}

		self::release_expired_holds();

		$now  = BHA_DB::now();
		$hold = (int) BHA_Settings::get( 'hold_minutes' );

		$wpdb->query( 'START TRANSACTION' );
		$ok = $wpdb->insert(
			BHA_DB::t( 'orders' ),
			array(
				'event_id'       => $event->id,
				'kind'           => $mode,
				'payment'        => $payment,
				'entrance'       => ( 'invitation' === $mode && BHA_DB::find_entrance( $event, (string) ( $opts['entrance'] ?? '' ) ) ) ? (string) $opts['entrance'] : '',
				'order_key'      => bin2hex( random_bytes( 16 ) ),
				'first_name'     => $b['first_name'],
				'last_name'      => $b['last_name'],
				'email'          => $b['email'],
				'phone'          => $b['phone'],
				'subtotal_cents' => $subtotal,
				'discount_cents' => $discount,
				'fees_cents'     => $fees,
				'total_cents'    => $total,
				'promo_code'     => $promo ? $promo->code : '',
				'terms_at'       => ( $online && ! empty( $opts['terms'] ) ) ? $now : null,
				'status'         => 'pending',
				'return_url'     => esc_url_raw( $opts['return_url'] ?? '' ),
				'message'        => sanitize_textarea_field( $opts['message'] ?? '' ),
				'note'           => $online ? '' : ( 'invitation' === $mode ? 'Invitation' : 'Vente manuelle' ) . ( $manual_note ? ' (' . $manual_note . ')' : '' ) . ' créée par ' . wp_get_current_user()->display_name,
				'created_at'     => $now,
				'expires_at'     => gmdate( 'Y-m-d H:i:s', strtotime( $now . ' UTC' ) + $hold * MINUTE_IN_SECONDS ),
			)
		);
		if ( ! $ok ) {
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error( 'bha_db', 'Erreur technique, merci de réessayer.' );
		}
		$order_id = (int) $wpdb->insert_id;

		$suppress  = $wpdb->suppress_errors( true );
		$taken     = array();
		$full      = array();
		$free_used = array();
		$tab_lines = array(); // groupe => lignes (traitées après les places)
		foreach ( $lines as $line ) {
			if ( ! empty( $line['table'] ) ) {
				$tab_lines[ $line['group'] ][] = $line;
				continue;
			}
			$row = array(
				'order_id'       => $order_id,
				'event_id'       => $event->id,
				'seat_label'     => $line['seat_label'],
				'section_name'   => $line['section_name'],
				'category'       => $line['zone_name'],
				'price_name'     => $line['price_name'],
				'price_cents'    => $line['price'],
				'attendee_first' => $line['first'],
				'attendee_last'  => $line['last'],
				'status'         => 'held',
			);
			if ( $line['seat_id'] ) {
				$row['seat_id']   = $line['seat_id'];
				$row['seat_lock'] = $line['seat_id']; // l'index unique refuse si la place est déjà prise
				$row['code']      = bin2hex( random_bytes( 16 ) );
				if ( ! $wpdb->insert( BHA_DB::t( 'tickets' ), $row ) ) {
					$taken[] = $line['seat_id'];
				}
				continue;
			}
			// Placement libre : on prend la première « case » libre de la plage autorisée.
			$sec = $line['free'];
			if ( ! isset( $free_used[ $sec['id'] ] ) ) {
				$free_used[ $sec['id'] ] = self::used_slots( $event->id, $sec['id'] );
			}
			$inserted = false;
			foreach ( self::slot_candidates( $sec, $online ) as $k ) {
				if ( isset( $free_used[ $sec['id'] ][ $k ] ) ) {
					continue;
				}
				$free_used[ $sec['id'] ][ $k ] = true;
				$row['seat_id']                = 'F:' . $sec['id'] . ':' . $k;
				$row['seat_lock']              = $row['seat_id'];
				$row['code']                   = bin2hex( random_bytes( 16 ) );
				if ( $wpdb->insert( BHA_DB::t( 'tickets' ), $row ) ) {
					$inserted = true;
					break;
				}
			}
			if ( ! $inserted ) {
				$full[ $sec['id'] ] = $sec['name'];
			}
		}
		// Tables : on réserve une table libre de la bonne taille (pour le stock uniquement).
		// Aucun numéro n'est communiqué : l'organisation place les convives ensuite (page « Tables »).
		$tab_used = array();
		foreach ( $tab_lines as $glines ) {
			$sec  = $glines[0]['table'];
			$size = $glines[0]['size'];
			if ( ! isset( $tab_used[ $sec['id'] ] ) ) {
				$tab_used[ $sec['id'] ] = self::used_tables( $event->id, $sec['id'] );
			}
			$cands = array();
			foreach ( BHA_DB::table_list( $sec ) as $no => $t ) {
				if ( $t['size'] === $size && ( ! $online || $t['online'] ) && ! isset( $tab_used[ $sec['id'] ][ $no ] ) ) {
					$cands[] = $t;
				}
			}
			if ( ! $online ) {
				// Administration : d'abord les tables gardées hors vente en ligne.
				usort(
					$cands,
					function ( $a, $b ) {
						return array( $a['online'], $a['no'] ) <=> array( $b['online'], $b['no'] );
					}
				);
			}
			$ok = false;
			foreach ( $cands as $t ) {
				$ids = array();
				$na = 0;
				$ne = 0;
				foreach ( $glines as $j => $line ) {
					// Adultes : convives 1..taille ; menus enfants : E1, E2…
					$sid = 'T:' . $sec['id'] . ':' . $t['no'] . ':' . ( $line['extra'] ? 'E' . ( ++$ne ) : ( ++$na ) );
					$row = array(
						'order_id'       => $order_id,
						'event_id'       => $event->id,
						'seat_id'        => $sid,
						'seat_lock'      => $sid,
						'seat_label'     => '', // n° de table saisi plus tard par l'organisation
						'section_name'   => $line['section_name'],
						'category'       => $line['zone_name'],
						'price_name'     => $line['price_name'],
						'price_cents'    => $line['price'],
						'attendee_first' => $line['first'],
						'attendee_last'  => $line['last'],
						'status'         => 'held',
						'code'           => bin2hex( random_bytes( 16 ) ),
					);
					if ( ! $wpdb->insert( BHA_DB::t( 'tickets' ), $row ) ) {
						break;
					}
					$ids[] = (int) $wpdb->insert_id;
				}
				$tab_used[ $sec['id'] ][ $t['no'] ] = true;
				if ( count( $ids ) === count( $glines ) ) {
					$ok = true;
					break;
				}
				// Table prise entre-temps par quelqu'un d'autre : on annule ces lignes et on essaie la suivante.
				foreach ( $ids as $id ) {
					$wpdb->delete( BHA_DB::t( 'tickets' ), array( 'id' => $id ) );
				}
			}
			if ( ! $ok ) {
				$full[ $sec['id'] . $size ] = $sec['name'] . ' (tables de ' . $size . ')';
			}
		}
		$wpdb->suppress_errors( $suppress );

		if ( $taken || $full ) {
			$wpdb->query( 'ROLLBACK' );
			$msg = array();
			if ( $taken ) {
				$msg[] = 'ces places viennent d\'être prises : ' . implode( ', ', $taken );
			}
			if ( $full ) {
				$msg[] = 'il ne reste plus assez de places : ' . implode( ', ', $full );
			}
			return new WP_Error( 'bha_taken', 'Désolé, ' . implode( ' ; ', $msg ) . '. Merci de modifier votre sélection.', array( 'taken' => $taken ) );
		}
		$wpdb->query( 'COMMIT' );

		$order = BHA_DB::get_order( $order_id );

		if ( ! $online || 0 === $total ) {
			self::mark_paid( $order, null );
			return array(
				'order_id' => $order_id,
				'redirect' => $online ? BHA_Frontend::return_urls( $order )['done'] : admin_url( 'admin.php?page=bha-orders&order=' . $order_id ),
			);
		}

		$item = sprintf( '%s – %d billet(s)', $event->title, count( $lines ) );
		if ( $discount ) {
			$item .= ' – code ' . $promo->code;
		}
		$intent = BHA_HelloAsso::create_checkout( $order, $event, $item );
		if ( is_wp_error( $intent ) ) {
			self::cancel( $order, 'Échec de création du paiement HelloAsso' );
			return new WP_Error( 'bha_payment', 'Impossible de lancer le paiement pour le moment. Merci de réessayer dans quelques minutes.' );
		}
		$wpdb->update( BHA_DB::t( 'orders' ), array( 'checkout_intent_id' => (int) $intent['id'] ), array( 'id' => $order_id ) );

		return array( 'order_id' => $order_id, 'redirect' => $intent['redirectUrl'] );
	}

	/**
	 * Placement automatique : choisit $n places côte à côte dans une zone, de façon « logique » :
	 *  - on remplit en priorité les trous qui ont exactement la bonne taille ;
	 *  - on évite de laisser une place isolée entre deux occupées ;
	 *  - à égalité, on préfère les rangs proches de la scène puis le centre du rang.
	 * S'il n'existe aucun groupe assez grand, les places sont réparties sur plusieurs groupes proches.
	 *
	 * @return array|WP_Error [ 'seats' => ids[], 'together' => bool ]
	 */
	public static function auto_pick( $event, $zone_id, $n, array $exclude = array(), $include_blocked = false ) {
		$n = max( 1, min( 50, (int) $n ) );
		BHA_Orders::release_expired_holds();
		$taken = array_flip( array_merge( BHA_DB::availability( $event )['taken'], $exclude ) );
		$st    = $event->layout_data['stage'];
		$scx   = $st['x'] + $st['w'] / 2;
		$scy   = $st['y'] + $st['h'] / 2;

		// Groupes de places libres consécutives (une allée ou une place prise coupe le groupe).
		$runs = array();
		foreach ( $event->layout_data['sections'] as $sec ) {
			if ( 'seats' !== ( $sec['type'] ?? 'seats' ) ) {
				continue;
			}
			$width = 0;
			foreach ( $sec['rows'] as $r ) {
				$width = max( $width, count( $r['cells'] ) + ( (int) ( $r['shift'] ?? 0 ) ) / 2 );
			}
			foreach ( $sec['rows'] as $ri => $r ) {
				$nums = BHA_DB::row_numbers( $r );
				$dist = abs( ( $sec['y'] + 1 + $ri + 0.5 ) - $scy ) + abs( ( $sec['x'] + 1 + $width / 2 ) - $scx ) * 0.3;
				$cur  = array();
				$flush = function () use ( &$cur, &$runs, $dist, $width ) {
					if ( $cur ) {
						$runs[] = array( 'seats' => $cur, 'dist' => $dist, 'width' => $width );
					}
					$cur = array();
				};
				foreach ( $r['cells'] as $ci => $c ) {
					$ok = $c && $c['z'] === $zone_id && ( $include_blocked || empty( $c['b'] ) );
					$id = $c ? $r['label'] . '-' . $nums[ $ci ] : null;
					if ( $ok && ! isset( $taken[ $id ] ) ) {
						$cur[] = array( 'id' => $id, 'ci' => $ci + ( (int) ( $r['shift'] ?? 0 ) ) / 2 );
					} else {
						$flush();
					}
				}
				$flush();
			}
		}
		if ( ! $runs ) {
			return new WP_Error( 'bha_auto', 'Plus aucune place disponible dans cette zone.' );
		}

		// Meilleur emplacement d'un seul tenant.
		$best = null;
		foreach ( $runs as $run ) {
			$len = count( $run['seats'] );
			if ( $len < $n ) {
				continue;
			}
			for ( $i = 0; $i <= $len - $n; $i++ ) {
				$left   = $i;
				$right  = $len - $n - $i;
				$score  = $run['dist'] * 10;
				$score += ( $len === $n ) ? 0 : 20;                                // trou exactement comblé = idéal
				$score += ( 1 === $left ? 60 : 0 ) + ( 1 === $right ? 60 : 0 );     // pas de place orpheline
				$score += ( $left > 0 && $right > 0 ) ? 8 : 0;                     // coller à un bord / un voisin
				$mid    = ( $run['seats'][ $i ]['ci'] + $run['seats'][ $i + $n - 1 ]['ci'] ) / 2;
				$score += abs( $mid - ( $run['width'] - 1 ) / 2 ) * 0.5;           // plutôt au centre
				if ( ! $best || $score < $best[0] ) {
					$best = array( $score, array_slice( $run['seats'], $i, $n ) );
				}
			}
		}
		if ( $best ) {
			return array( 'seats' => wp_list_pluck( $best[1], 'id' ), 'together' => true );
		}

		// Sinon : on remplit les groupes les mieux placés (les plus grands d'abord, puis les plus proches).
		usort(
			$runs,
			function ( $a, $b ) {
				return array( count( $b['seats'] ), $a['dist'] ) <=> array( count( $a['seats'] ), $b['dist'] );
			}
		);
		$out = array();
		foreach ( $runs as $run ) {
			foreach ( $run['seats'] as $s ) {
				if ( count( $out ) < $n ) {
					$out[] = $s['id'];
				}
			}
		}
		if ( count( $out ) < $n ) {
			return new WP_Error( 'bha_auto', sprintf( 'Il ne reste que %d place(s) dans cette zone.', count( $out ) ) );
		}
		return array( 'seats' => $out, 'together' => false );
	}

	/** N° des tables déjà prises dans un bloc. */
	private static function used_tables( $event_id, $section_id ) {
		global $wpdb;
		$locks = $wpdb->get_col( $wpdb->prepare( 'SELECT seat_lock FROM ' . BHA_DB::t( 'tickets' ) . ' WHERE event_id = %d AND seat_lock LIKE %s', $event_id, $wpdb->esc_like( 'T:' . $section_id . ':' ) . '%' ) );
		$used  = array();
		foreach ( $locks as $l ) {
			$p                    = explode( ':', $l );
			$used[ (int) $p[2] ] = true;
		}
		return $used;
	}

	private static function used_slots( $event_id, $section_id ) {
		global $wpdb;
		$locks = $wpdb->get_col( $wpdb->prepare( 'SELECT seat_lock FROM ' . BHA_DB::t( 'tickets' ) . ' WHERE event_id = %d AND seat_lock LIKE %s', $event_id, $wpdb->esc_like( 'F:' . $section_id . ':' ) . '%' ) );
		$used  = array();
		foreach ( $locks as $l ) {
			$used[ (int) substr( $l, strrpos( $l, ':' ) + 1 ) ] = true;
		}
		return $used;
	}

	/** En ligne : cases 1..onsale. Admin : d'abord les cases hors vente, puis les autres. */
	private static function slot_candidates( $sec, $online ) {
		$onsale = (int) $sec['onsale'];
		$cap    = (int) $sec['capacity'];
		if ( $online ) {
			return $onsale > 0 ? range( 1, $onsale ) : array();
		}
		$a = $cap > $onsale ? range( $onsale + 1, $cap ) : array();
		$b = $onsale > 0 ? range( 1, $onsale ) : array();
		return array_merge( $a, $b );
	}

	/**
	 * Vérifie auprès d'HelloAsso et valide la commande si elle est payée.
	 * Idempotent : appelée par le retour navigateur, le webhook et la tâche planifiée.
	 */
	public static function check_and_confirm( $order ) {
		if ( ! $order || in_array( $order->status, array( 'paid', 'refunded' ), true ) ) {
			return true;
		}
		$ha_order_id = BHA_HelloAsso::verify_paid( $order );
		if ( is_wp_error( $ha_order_id ) || false === $ha_order_id ) {
			return $ha_order_id;
		}
		self::mark_paid( $order, $ha_order_id );
		return true;
	}

	public static function mark_paid( $order, $ha_order_id ) {
		global $wpdb;
		$ot = BHA_DB::t( 'orders' );
		$tt = BHA_DB::t( 'tickets' );

		// Verrou : une seule requête peut faire passer la commande en « paid ».
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE $ot SET status = 'paid', paid_at = %s, ha_order_id = " . ( $ha_order_id ? (int) $ha_order_id : 'NULL' ) . " WHERE id = %d AND status IN ('pending','expired','cancelled')",
				BHA_DB::now(),
				$order->id
			)
		);
		if ( 1 !== (int) $updated ) {
			return;
		}

		$wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid' WHERE order_id = %d AND status = 'held'", $order->id ) );

		// Paiement arrivé après l'expiration de la réservation : on tente de reprendre les places.
		$conflicts = array();
		$lost      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $tt WHERE order_id = %d AND status IN ('expired','cancelled')", $order->id ) );
		$suppress  = $wpdb->suppress_errors( true );

		// Tables : une table se reprend en entier (adultes + menus enfants) ou pas du tout.
		$tgroups = array();
		foreach ( $lost as $i => $t ) {
			if ( BHA_DB::is_table_ticket( $t ) ) {
				$tgroups[ BHA_DB::table_key( $t ) ][] = $t;
				unset( $lost[ $i ] );
			}
		}
		foreach ( $tgroups as $gk => $gts ) {
			$done = array();
			foreach ( $gts as $t ) {
				if ( $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', seat_lock = seat_id WHERE id = %d", $t->id ) ) ) {
					$done[] = (int) $t->id;
				}
			}
			if ( count( $done ) !== count( $gts ) ) {
				foreach ( $gts as $t ) {
					$wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'conflict', seat_lock = NULL WHERE id = %d", $t->id ) );
				}
				$conflicts[] = $gts[0]->section_name . ' (table entière)';
			}
		}

		foreach ( $lost as $t ) {
			$ok = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', seat_lock = seat_id WHERE id = %d", $t->id ) );
			if ( ! $ok && BHA_DB::is_free_ticket( $t ) ) {
				// Placement libre : n'importe quelle autre case libre du bloc convient.
				$p     = explode( ':', $t->seat_id );
				$event = BHA_DB::get_event( $t->event_id );
				$secs  = $event ? BHA_DB::free_sections( $event ) : array();
				if ( isset( $secs[ $p[1] ] ) ) {
					$used = self::used_slots( $t->event_id, $p[1] );
					for ( $k = 1; $k <= (int) $secs[ $p[1] ]['capacity'] && ! $ok; $k++ ) {
						if ( ! isset( $used[ $k ] ) ) {
							$new = 'F:' . $p[1] . ':' . $k;
							$ok  = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', seat_id = %s, seat_lock = %s WHERE id = %d", $new, $new, $t->id ) );
						}
					}
				}
			}
			if ( ! $ok ) {
				$wpdb->update( $tt, array( 'status' => 'conflict' ), array( 'id' => $t->id ) );
				$conflicts[] = BHA_DB::is_free_ticket( $t ) ? $t->section_name : $t->seat_id;
			}
		}
		$wpdb->suppress_errors( $suppress );

		if ( $conflicts ) {
			$note = 'ATTENTION : paiement reçu après expiration, places revendues entre-temps : ' . implode( ', ', $conflicts ) . '. Proposer d\'autres places ou rembourser via HelloAsso.';
			$wpdb->update( $ot, array( 'note' => $note ), array( 'id' => $order->id ) );
			wp_mail( get_option( 'admin_email' ), '[Billetterie] Conflit de places – commande #' . $order->id, $note . "\n\n" . admin_url( 'admin.php?page=bha-orders&order=' . $order->id ) );
			// L'acheteur a payé : il est prévenu aussi (une seule fois, la bascule « payée » n'a lieu qu'une fois).
			if ( ! BHA_Mailer::send_conflict( $order ) ) {
				self::add_note( $order->id, 'E-mail de prévenance non envoyé à l\'acheteur : contactez-le.' );
			}
		}

		self::send_tickets_safe( $order->id );
	}

	/** Envoie les billets en comptant l'essai ; une erreur (PDF, e-mail) ne bloque jamais la commande. */
	private static function send_tickets_safe( $order_id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'orders' ) . ' SET mail_tries = mail_tries + 1 WHERE id = %d', $order_id ) );
		try {
			return (bool) BHA_Mailer::send_tickets( BHA_DB::get_order( $order_id ) );
		} catch ( \Throwable $e ) {
			error_log( '[Billetterie HelloAsso] Envoi des billets de la commande #' . (int) $order_id . ' : ' . $e->getMessage() );
			return false;
		}
	}

	/** Tâche planifiée (toutes les heures). */
	public static function cron() {
		self::release_expired_holds();
		self::retry_mails();
		BHA_Privacy::purge();
	}

	/** Commandes payées dont les billets ne sont pas partis : 5 essais au plus, puis alerte à l'association. */
	public static function retry_mails() {
		global $wpdb;
		$ot   = BHA_DB::t( 'orders' );
		$tt   = BHA_DB::t( 'tickets' );
		$now  = strtotime( BHA_DB::now() . ' UTC' );
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT o.id, o.mail_tries FROM $ot o WHERE o.status = 'paid' AND o.mailed_at IS NULL AND o.mail_tries < 5 AND o.paid_at BETWEEN %s AND %s
				AND EXISTS (SELECT 1 FROM $tt t WHERE t.order_id = o.id AND t.status IN ('valid','used')) ORDER BY o.id LIMIT 10",
				gmdate( 'Y-m-d H:i:s', $now - 7 * DAY_IN_SECONDS ),
				gmdate( 'Y-m-d H:i:s', $now - 10 * MINUTE_IN_SECONDS ) // laisse finir un envoi en cours
			)
		);
		foreach ( $rows as $r ) {
			if ( ! self::send_tickets_safe( $r->id ) && (int) $r->mail_tries >= 4 ) {
				wp_mail( get_option( 'admin_email' ), '[Billetterie] Billets non envoyés – commande #' . (int) $r->id, 'Les billets de cette commande payée n\'ont pas pu être envoyés après 5 essais. Renvoyez-les depuis la fiche de la commande :' . "\n" . admin_url( 'admin.php?page=bha-orders&order=' . (int) $r->id ) );
			}
		}
	}

	/** Ajoute une phrase à la note interne d'une commande. */
	private static function add_note( $order_id, $text ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'orders' ) . " SET note = TRIM(CONCAT(COALESCE(note,''), ' ', %s)) WHERE id = %d", $text, $order_id ) );
	}

	/**
	 * Relit chez HelloAsso si une commande payée a été remboursée.
	 * Remboursement total : commande et billets « remboursés » (même scannés), places remises en vente, recette corrigée.
	 * Remboursement partiel : signalé seulement, l'association annule les billets concernés.
	 *
	 * @return string|WP_Error full | partial | refunding (rien n'est changé) | none
	 */
	public static function sync_refund( $order ) {
		global $wpdb;
		$state = BHA_HelloAsso::refund_state( $order );
		if ( 'full' === $state ) {
			// Un seul passage de « payée » à « remboursée » (notifications répétées).
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'tickets' ) . " SET status = 'refunded', seat_lock = NULL WHERE order_id = %d AND status IN ('valid','used','conflict')", $order->id ) );
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'tickets' ) . " SET seat_lock = NULL, release_at = NULL WHERE order_id = %d AND status = 'cancelled' AND seat_lock IS NOT NULL", $order->id ) );
			$first = $wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'orders' ) . " SET status = 'refunded', refunded_cents = total_cents WHERE id = %d AND status = 'paid'", $order->id ) );
			if ( $first ) {
				self::add_note( $order->id, 'Commande remboursée chez HelloAsso : places remises en vente.' );
			}
		} elseif ( 'partial' === $state && false === strpos( (string) $order->note, 'remboursement partiel' ) ) {
			self::add_note( $order->id, 'ATTENTION : remboursement partiel constaté chez HelloAsso, annulez les billets concernés (« Annuler, remboursé »).' );
		}
		return $state;
	}

	public static function cancel( $order, $reason = '' ) {
		global $wpdb;
		$ot  = BHA_DB::t( 'orders' );
		$tt  = BHA_DB::t( 'tickets' );
		$upd = $wpdb->query( $wpdb->prepare( "UPDATE $ot SET status = 'cancelled', note = %s WHERE id = %d AND status = 'pending'", $reason, $order->id ) );
		if ( $upd ) {
			$wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'cancelled', seat_lock = NULL WHERE order_id = %d AND status = 'held'", $order->id ) );
		}
	}

	/** Minutes de garde d'une place après une annulation sans remboursement (0 = remise en vente immédiate). */
	public static function release_minutes() {
		return max( 0, (int) apply_filters( 'bha_release_minutes', 15 ) );
	}

	/** Remet tout de suite en vente la place gardée d'un billet annulé. */
	public static function release_ticket( $ticket_id ) {
		global $wpdb;
		return (bool) $wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'tickets' ) . " SET seat_lock = NULL, release_at = NULL WHERE id = %d AND status = 'cancelled' AND seat_lock IS NOT NULL", $ticket_id ) );
	}

	/** Annulation d'un billet par l'administrateur (la place redevient disponible, tout de suite si remboursé) ; $refund : déduit des recettes. */
	public static function cancel_ticket( $ticket_id, $refund = false ) {
		global $wpdb;
		$tt = BHA_DB::t( 'tickets' );
		$ot = BHA_DB::t( 'orders' );
		$t  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tt WHERE id = %d", $ticket_id ) );
		// Sans remboursement : la place d'un billet valide reste gardée quelques minutes, pour pouvoir
		// rétablir une annulation faite par erreur sans risque de double acheteur. (MySQL lit les SET dans l'ordre.)
		$until = $refund ? null : gmdate( 'Y-m-d H:i:s', strtotime( BHA_DB::now() . ' UTC' ) + self::release_minutes() * MINUTE_IN_SECONDS );
		if ( $until && self::release_minutes() > 0 ) {
			$ok = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET release_at = IF(status = 'valid', %s, NULL), seat_lock = IF(status = 'valid', seat_lock, NULL), status = 'cancelled' WHERE id = %d AND status IN ('valid','held','conflict')", $until, $ticket_id ) );
		} else {
			$ok = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = %s, seat_lock = NULL, release_at = NULL WHERE id = %d AND status IN ('valid','held','conflict')", $refund ? 'refunded' : 'cancelled', $ticket_id ) );
		}
		if ( $ok && $refund && $t ) {
			$cents = self::refund_amount( BHA_DB::get_order( $t->order_id ), $t );
			$wpdb->query( $wpdb->prepare( "UPDATE $ot SET refunded_cents = LEAST(total_cents, refunded_cents + %d) WHERE id = %d AND status = 'paid'", $cents, $t->order_id ) );
			// Tous les billets sont remboursés : la commande l'est aussi.
			if ( ! $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $tt WHERE order_id = %d AND status <> 'refunded'", $t->order_id ) ) ) {
				$wpdb->query( $wpdb->prepare( "UPDATE $ot SET status = 'refunded' WHERE id = %d AND status = 'paid'", $t->order_id ) );
			}
		}
		return $ok;
	}

	/**
	 * Annulation faite par erreur : rétablit un billet annulé sans remboursement, si sa place est encore libre.
	 * Le billet déjà envoyé (même QR code) redevient valable.
	 *
	 * @return true|WP_Error
	 */
	public static function restore_ticket( $ticket_id ) {
		global $wpdb;
		$tt = BHA_DB::t( 'tickets' );
		$t  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tt WHERE id = %d", $ticket_id ) );
		$o  = $t ? BHA_DB::get_order( $t->order_id ) : null;
		if ( ! $o || 'cancelled' !== $t->status || 'paid' !== $o->status ) {
			return new WP_Error( 'bha_restore', 'Ce billet ne peut pas être rétabli.' );
		}
		$taken = new WP_Error( 'bha_restore', 'Place déjà reprise par une autre commande : ' . BHA_DB::where( $t ) . '. Le billet reste annulé : proposez une autre place (Invitations).' );

		// Table : elle ne doit pas avoir été revendue, même avec moins de convives.
		$table_sold = function () use ( $wpdb, $tt, $t ) {
			return BHA_DB::is_table_ticket( $t ) && (int) $wpdb->get_var(
				$wpdb->prepare( "SELECT COUNT(*) FROM $tt WHERE event_id = %d AND order_id <> %d AND seat_lock LIKE %s", $t->event_id, $t->order_id, $wpdb->esc_like( BHA_DB::table_key( $t ) . ':' ) . '%' )
			) > 0;
		};
		if ( $table_sold() ) {
			return $taken;
		}

		// L'index unique (événement, place) refuse si la place a été revendue.
		$suppress = $wpdb->suppress_errors( true );
		$ok       = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', seat_lock = seat_id, release_at = NULL, scanned_at = NULL, scanned_by = NULL WHERE id = %d AND status = 'cancelled'", $t->id ) );
		if ( ! $ok && BHA_DB::is_free_ticket( $t ) ) {
			// Placement libre : n'importe quelle autre case libre du bloc convient.
			$p     = explode( ':', $t->seat_id );
			$event = BHA_DB::get_event( $t->event_id );
			$secs  = $event ? BHA_DB::free_sections( $event ) : array();
			if ( isset( $secs[ $p[1] ] ) ) {
				$used = self::used_slots( $t->event_id, $p[1] );
				for ( $k = 1; $k <= (int) $secs[ $p[1] ]['capacity'] && ! $ok; $k++ ) {
					if ( ! isset( $used[ $k ] ) ) {
						$new = 'F:' . $p[1] . ':' . $k;
						$ok  = $wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', seat_id = %s, seat_lock = %s WHERE id = %d AND status = 'cancelled'", $new, $new, $t->id ) );
					}
				}
			}
		}
		$wpdb->suppress_errors( $suppress );
		if ( $ok && $table_sold() ) { // table vendue pendant l'opération
			$wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'cancelled', seat_lock = NULL WHERE id = %d AND status = 'valid'", $t->id ) );
			$ok = false;
		}
		if ( ! $ok ) {
			return $taken;
		}
		self::add_note( $o->id, '– Billet ' . str_pad( (string) $t->id, 6, '0', STR_PAD_LEFT ) . ' rétabli (annulé par erreur) par ' . wp_get_current_user()->display_name . '.' );
		return true;
	}

	/** Part d'un billet dans le montant payé : son prix, moins sa part de la remise de la commande. */
	public static function refund_amount( $order, $ticket ) {
		if ( ! $order || (int) $order->subtotal_cents <= 0 ) {
			return 0;
		}
		$net = (int) $order->subtotal_cents - (int) $order->discount_cents;
		return (int) round( (int) $ticket->price_cents * max( 0, $net ) / (int) $order->subtotal_cents );
	}

	/** Libère les places des réservations non payées dans le délai. */
	public static function release_expired_holds( $throttle = false ) {
		global $wpdb;
		// Appels publics fréquents (rafraîchissement du plan) : au plus un balayage par minute.
		if ( $throttle ) {
			if ( get_transient( 'bha_sweep_lock' ) ) {
				return;
			}
			set_transient( 'bha_sweep_lock', 1, MINUTE_IN_SECONDS );
		}
		$ot  = BHA_DB::t( 'orders' );
		$tt  = BHA_DB::t( 'tickets' );
		$now = BHA_DB::now();
		if ( BHA_HelloAsso::is_configured() ) {
			// Avant de libérer des places, on demande à HelloAsso si elles viennent d'être payées.
			// Si HelloAsso ne répond pas, elles restent retenues 30 minutes de plus.
			$late = gmdate( 'Y-m-d H:i:s', strtotime( $now . ' UTC' ) - 30 * MINUTE_IN_SECONDS );
			$due  = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $ot WHERE status = 'pending' AND kind = 'online' AND checkout_intent_id IS NOT NULL AND expires_at < %s ORDER BY expires_at LIMIT %d",
					$now,
					wp_doing_cron() ? 50 : 5
				)
			);
			foreach ( $due as $o ) {
				$lock = 'bha_exp_' . (int) $o->id;
				if ( get_transient( $lock ) ) {
					continue; // déjà en cours de vérification par une autre visite
				}
				set_transient( $lock, 1, MINUTE_IN_SECONDS );
				$paid = self::check_and_confirm( $o );
				if ( is_wp_error( $paid ) ) {
					break;
				}
				if ( false === $paid ) {
					$wpdb->query( $wpdb->prepare( "UPDATE $ot SET status = 'expired' WHERE id = %d AND status = 'pending'", $o->id ) );
				}
			}
			$wpdb->query( $wpdb->prepare( "UPDATE $ot SET status = 'expired' WHERE status = 'pending' AND kind = 'online' AND ( ( checkout_intent_id IS NULL AND expires_at < %s ) OR expires_at < %s )", $now, $late ) );
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE $ot SET status = 'expired' WHERE status = 'pending' AND kind = 'online' AND expires_at < %s", $now ) );
		}
		$wpdb->query( "UPDATE $tt t INNER JOIN $ot o ON o.id = t.order_id SET t.status = 'expired', t.seat_lock = NULL WHERE t.status = 'held' AND o.status = 'expired'" );

		// Annulations sans remboursement : fin du délai de garde, places remises en vente.
		$wpdb->query( $wpdb->prepare( "UPDATE $tt SET seat_lock = NULL, release_at = NULL WHERE status = 'cancelled' AND seat_lock IS NOT NULL AND release_at < %s", $now ) );

		// Filet de sécurité (tâche planifiée) : rattrape les paiements dont la notification a été perdue.
		if ( wp_doing_cron() && BHA_HelloAsso::is_configured() ) {
			$recent = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM $ot WHERE status IN ('expired','cancelled') AND kind = 'online' AND checkout_intent_id IS NOT NULL AND created_at > %s ORDER BY id DESC LIMIT 30",
					gmdate( 'Y-m-d H:i:s', strtotime( $now . ' UTC' ) - DAY_IN_SECONDS )
				)
			);
			foreach ( $recent as $o ) {
				self::check_and_confirm( $o );
			}
		}
	}

	/**
	 * Contrôle d'accès : valide un billet une seule fois (opération atomique).
	 *
	 * @param string $raw      contenu du QR code ou code saisi (ignoré si $ctx['ticket_id'])
	 * @param array  $ctx      entrance (id d'entrée), force (valider malgré l'avertissement),
	 *                         device (nom du téléphone), ticket_id (validation manuelle depuis la liste)
	 */
	public static function scan( $raw, $event_id, $user_id, $ctx = array() ) {
		global $wpdb;
		$tt     = BHA_DB::t( 'tickets' );
		$manual = ! empty( $ctx['ticket_id'] );
		$ask    = (string) ( $ctx['entrance'] ?? '' );
		$ev     = BHA_DB::get_event( $event_id );
		$gates  = BHA_Gates::allowed( $ev, $user_id );
		// Entrées contrôlées : celle choisie ; sinon, pour un compte limité, toutes les siennes (ancien scanner).
		$check = array();
		if ( $gates && '' !== $ask ) {
			$check = $ev && BHA_DB::find_entrance( $ev, $ask ) ? array( $ask ) : array();
		} elseif ( $gates && ! $gates['any'] ) {
			$check = $gates['ids'];
			if ( 1 === count( $check ) ) {
				$ctx['entrance'] = $check[0];
			}
		}
		$log    = function ( $tid, $res ) use ( $event_id, $ctx, $manual ) {
			$r = $res['result'];
			if ( 'ok' === $r && ( $manual || ! empty( $res['forced'] ) ) ) {
				$r = $manual ? 'manual' : 'forced';
			}
			BHA_DB::log_scan( $event_id, $tid, $r, $res['message'] . ( ! empty( $res['name'] ) ? ' — ' . $res['name'] : '' ), $ctx );
			return $res;
		};

		// Portes attribuées : contrôlé ici, quel que soit le scanner.
		if ( ! $gates ) {
			return $log( 0, array( 'result' => 'invalid', 'message' => 'Vous n\'êtes pas contrôleur de cet événement' ) );
		}
		if ( ! $gates['any'] && ! $gates['ids'] ) {
			return $log( 0, array( 'result' => 'invalid', 'message' => 'Aucune entrée ne vous est attribuée' ) );
		}
		if ( ! $gates['any'] && '' !== $ask && ! in_array( $ask, $gates['ids'], true ) ) {
			return $log( 0, array( 'result' => 'invalid', 'message' => 'Cette entrée ne vous est pas attribuée : choisissez la vôtre' ) );
		}

		if ( $manual ) {
			$t = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tt WHERE id = %d", (int) $ctx['ticket_id'] ) );
		} else {
			$code = strtolower( trim( (string) $raw ) );
			if ( 0 === strpos( $code, 'bha1:' ) ) {
				$code = substr( $code, 5 );
			}
			// Saisie manuelle : on ignore espaces, tirets et points (code imprimé par groupes de 4).
			$code = preg_replace( '/[\s\-\.]+/', '', $code );
			if ( ! preg_match( '/^[a-f0-9]{32}$/', $code ) ) {
				return $log( 0, array( 'result' => 'invalid', 'message' => 'QR code non reconnu' ) );
			}
			$t = BHA_DB::get_ticket_by_code( $code );
		}
		if ( ! $t ) {
			return $log( 0, array( 'result' => 'invalid', 'message' => 'Billet inconnu' ) );
		}

		$o     = BHA_DB::get_order( $t->order_id );
		$event = BHA_DB::get_event( $t->event_id );
		$sec   = $event ? BHA_DB::ticket_section( $event, $t ) : '';
		$info  = array(
			'ticket_id' => (int) $t->id,
			'seat'      => BHA_DB::where( $t ),
			'category'  => trim( $t->category . ' – ' . $t->price_name, ' –' ),
			'name'      => BHA_DB::attendee( $t, $o ),
			'order'     => (int) $t->order_id,
			'section'   => $sec,
		);

		if ( (int) $t->event_id !== (int) $event_id ) {
			return $log( $t->id, array_merge( array( 'result' => 'invalid', 'message' => 'Billet pour un autre événement' . ( $event ? ' : ' . $event->title : '' ) ), $info ) );
		}

		// Contrôle par secteur : le billet n'est PAS consommé s'il se présente à la mauvaise entrée.
		$forced = false;
		$gate   = BHA_Gates::order_gate( $event, $o );
		if ( $event && $check && 'valid' === $t->status && ! BHA_Gates::accepts( $event, $check, $sec, $gate ) ) {
			$one  = 1 === count( $check ) ? BHA_DB::find_entrance( $event, $check[0] ) : null;
			$warn = $one && 'warn' === $one['mode'];
			if ( $warn && ! empty( $ctx['force'] ) ) {
				$forced = true;
			} else {
				return $log(
					$t->id,
					array_merge(
						array(
							'result'    => 'wrong',
							'message'   => 'MAUVAISE ENTRÉE',
							'direct'    => BHA_Gates::direct( $event, $sec, $gate ),
							'can_force' => $warn,
						),
						$info
					)
				);
			}
		}

		$ok = $wpdb->query(
			$wpdb->prepare(
				"UPDATE $tt SET status = 'used', scanned_at = %s, scanned_by = %d WHERE id = %d AND status = 'valid'",
				BHA_DB::now(),
				$user_id,
				$t->id
			)
		);
		if ( 1 === (int) $ok ) {
			$msg = $manual ? 'Entrée validée manuellement' : ( $forced ? 'Entrée validée (hors secteur)' : 'Entrée validée' );
			return $log( $t->id, array_merge( array( 'result' => 'ok', 'message' => $msg, 'forced' => $forced ), $info ) );
		}

		$t = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $tt WHERE id = %d", $t->id ) );
		if ( 'used' === $t->status ) {
			$who = $t->scanned_by ? get_userdata( $t->scanned_by ) : null;
			$at  = BHA_DB::local_dt( $t->scanned_at );
			return $log(
				$t->id,
				array_merge(
					array(
						'result'  => 'used',
						'message' => 'DÉJÀ SCANNÉ le ' . ( $at ? $at->format( 'd/m à H:i:s' ) : $t->scanned_at ) . ( $who ? ' par ' . $who->display_name : '' ),
					),
					$info
				)
			);
		}
		$labels = array(
			'held'      => 'Paiement non finalisé',
			'expired'   => 'Réservation expirée (non payée)',
			'cancelled' => 'Billet annulé',
			'refunded'  => 'Billet remboursé',
			'conflict'  => 'Billet en conflit – voir la billetterie',
		);
		return $log( $t->id, array_merge( array( 'result' => 'invalid', 'message' => $labels[ $t->status ] ?? 'Billet non valide' ), $info ) );
	}
}
