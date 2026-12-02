<?php
/**
 * Plugin Name:       Billetterie HelloAsso
 * Description:       Billetterie avec plan de salle, paiement HelloAsso (API Checkout), billets PDF à QR code envoyés par e-mail et contrôle à l'entrée par scan.
 * Version:           2.14.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Votre association
 * License:           GPL-2.0-or-later
 * Text Domain:       billetterie-helloasso
 */

defined( 'ABSPATH' ) || exit;

define( 'BHA_VERSION', '2.14.2' );
define( 'BHA_DB_VERSION', '9' );
define( 'BHA_FILE', __FILE__ );
define( 'BHA_DIR', plugin_dir_path( __FILE__ ) );
define( 'BHA_URL', plugin_dir_url( __FILE__ ) );

require_once BHA_DIR . 'vendor/autoload.php';
require_once BHA_DIR . 'includes/class-install.php';
require_once BHA_DIR . 'includes/class-settings.php';
require_once BHA_DIR . 'includes/class-db.php';
require_once BHA_DIR . 'includes/class-gates.php';
require_once BHA_DIR . 'includes/class-helloasso.php';
require_once BHA_DIR . 'includes/class-promos.php';
require_once BHA_DIR . 'includes/class-orders.php';
require_once BHA_DIR . 'includes/class-pdf-doc.php';
require_once BHA_DIR . 'includes/class-pdf.php';
require_once BHA_DIR . 'includes/class-labels.php';
require_once BHA_DIR . 'includes/class-mailer.php';
require_once BHA_DIR . 'includes/class-api.php';
require_once BHA_DIR . 'includes/class-privacy.php';
require_once BHA_DIR . 'includes/class-rest.php';
require_once BHA_DIR . 'includes/class-frontend.php';
require_once BHA_DIR . 'includes/class-admin.php';
require_once BHA_DIR . 'includes/class-app.php';

register_activation_hook( __FILE__, array( 'BHA_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BHA_Install', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'BHA_Install', 'maybe_upgrade' ) );
add_action( 'rest_api_init', array( 'BHA_Rest', 'register_routes' ) );
add_action( 'bha_cleanup', array( 'BHA_Orders', 'cron' ) );

BHA_Frontend::init();
BHA_App::init();
BHA_Gates::init();
BHA_Privacy::init();
add_filter( 'login_redirect', array( 'BHA_Admin', 'login_redirect' ), 10, 3 );
if ( is_admin() ) {
	BHA_Admin::init();
}
