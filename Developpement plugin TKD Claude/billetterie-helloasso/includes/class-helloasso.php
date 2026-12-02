<?php
defined( 'ABSPATH' ) || exit;

/**
 * Client minimal de l'API HelloAsso v5 (paiement intégré « Checkout »).
 * Doc : https://dev.helloasso.com/docs/int%C3%A9grer-le-paiement-sur-votre-site
 */
class BHA_HelloAsso {

	public static function base() {
		$base = BHA_Settings::get( 'sandbox' ) ? 'https://api.helloasso-sandbox.com' : 'https://api.helloasso.com';
		return apply_filters( 'bha_helloasso_api_base', $base );
	}

	public static function is_configured() {
		return BHA_Settings::get( 'client_id' ) && BHA_Settings::get( 'client_secret' ) && BHA_Settings::get( 'org_slug' );
	}

	/** Jeton OAuth2 (client_credentials), mis en cache. */
	public static function token() {
		$cached = get_transient( 'bha_ha_token' );
		if ( $cached ) {
			return $cached;
		}
		$res = wp_remote_post(
			self::base() . '/oauth2/token',
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type'    => 'client_credentials',
					'client_id'     => BHA_Settings::get( 'client_id' ),
					'client_secret' => BHA_Settings::get( 'client_secret' ),
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
			return new WP_Error( 'bha_ha_auth', 'Authentification HelloAsso refusée. Vérifiez le Client ID / Client Secret et le mode (test ou production).' );
		}
		$ttl = max( 60, (int) ( $body['expires_in'] ?? 1800 ) - 120 );
		set_transient( 'bha_ha_token', $body['access_token'], $ttl );
		return $body['access_token'];
	}

	private static function request( $method, $path, $payload = null ) {
		$token = self::token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 25,
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
			),
		);
		if ( null !== $payload ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $payload );
		}
		$res = wp_remote_request( self::base() . '/v5/organizations/' . rawurlencode( BHA_Settings::get( 'org_slug' ) ) . $path, $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 401 === $code ) {
			delete_transient( 'bha_ha_token' );
		}
		if ( $code < 200 || $code >= 300 ) {
			error_log( '[Billetterie HelloAsso] ' . $method . ' ' . $path . ' -> HTTP ' . $code . ' ' . wp_remote_retrieve_body( $res ) );
			return new WP_Error( 'bha_ha_http', 'Erreur HelloAsso (HTTP ' . $code . ').', array( 'status' => $code, 'body' => $body ) );
		}
		return $body;
	}

	/**
	 * Crée une intention de paiement et renvoie [ 'id' => ..., 'redirectUrl' => ... ].
	 */
	public static function create_checkout( $order, $event, $item_name ) {
		$urls    = BHA_Frontend::return_urls( $order );
		$payload = array(
			'totalAmount'      => (int) $order->total_cents,
			'initialAmount'    => (int) $order->total_cents,
			'itemName'         => mb_substr( $item_name, 0, 250 ),
			'backUrl'          => $urls['back'],
			'errorUrl'         => $urls['error'],
			'returnUrl'        => $urls['return'],
			'containsDonation' => false,
			'payer'            => array(
				'firstName' => $order->first_name,
				'lastName'  => $order->last_name,
				'email'     => $order->email,
			),
			'metadata'         => array(
				'bha_order_id' => (int) $order->id,
				'bha_event_id' => (int) $event->id,
			),
		);
		$res = self::request( 'POST', '/checkout-intents', $payload );
		// HelloAsso est strict sur le format des noms : en cas de refus, on réessaie sans pré-remplir le payeur.
		if ( is_wp_error( $res ) && 400 === ( $res->get_error_data()['status'] ?? 0 ) ) {
			unset( $payload['payer'] );
			$res = self::request( 'POST', '/checkout-intents', $payload );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		if ( empty( $res['id'] ) || empty( $res['redirectUrl'] ) ) {
			return new WP_Error( 'bha_ha_checkout', 'Réponse HelloAsso inattendue.' );
		}
		return $res;
	}

	public static function get_checkout( $intent_id ) {
		return self::request( 'GET', '/checkout-intents/' . (int) $intent_id );
	}

	/**
	 * Vérifie côté serveur (jamais sur la seule foi du navigateur ou du webhook)
	 * qu'une intention de paiement a bien été payée pour le bon montant.
	 * Renvoie l'ID de commande HelloAsso, false si non payée, ou WP_Error.
	 */
	public static function verify_paid( $order ) {
		if ( ! $order->checkout_intent_id ) {
			return false;
		}
		$intent = self::get_checkout( $order->checkout_intent_id );
		if ( is_wp_error( $intent ) ) {
			return $intent;
		}
		if ( empty( $intent['order'] ) ) {
			return false;
		}
		$ha_order = $intent['order'];
		$ok       = false;
		foreach ( (array) ( $ha_order['payments'] ?? array() ) as $p ) {
			if ( in_array( $p['state'] ?? '', array( 'Authorized', 'Registered', 'Processed' ), true ) ) {
				$ok = true;
			}
		}
		$total = (int) ( $ha_order['amount']['total'] ?? 0 );
		// Le montant payé inclut éventuellement la contribution volontaire à HelloAsso : il doit être >= au nôtre.
		if ( ! $ok || $total < (int) $order->total_cents ) {
			return false;
		}
		return (int) ( $ha_order['id'] ?? 0 );
	}

	/**
	 * État des remboursements d'une commande payée, lu chez HelloAsso.
	 * Renvoie 'full' (tous les paiements remboursés), 'partial', 'refunding' (en cours, rien à changer), 'none', ou WP_Error.
	 */
	public static function refund_state( $order ) {
		if ( ! $order->checkout_intent_id ) {
			return 'none';
		}
		$intent = self::get_checkout( $order->checkout_intent_id );
		if ( is_wp_error( $intent ) ) {
			return $intent;
		}
		$refunded  = 0;
		$refunding = 0;
		$kept      = 0;
		foreach ( (array) ( $intent['order']['payments'] ?? array() ) as $p ) {
			$state = $p['state'] ?? '';
			if ( 'Refunded' === $state ) {
				$refunded++;
			} elseif ( 'Refunding' === $state ) {
				$refunding++;
			} elseif ( in_array( $state, array( 'Authorized', 'Registered', 'Processed' ), true ) ) {
				$kept++;
			}
		}
		// Un paiement encore en cours de remboursement : ce n'est pas (encore) un remboursement total.
		if ( $refunding && ( ! $refunded || ! $kept ) ) {
			return 'refunding';
		}
		if ( ! $refunded ) {
			return 'none';
		}
		return $kept ? 'partial' : 'full';
	}
}
