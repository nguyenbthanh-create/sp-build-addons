<?php
/**
 * Constantes définies au démarrage des plugins (fichier principal de chaque plugin), déclarées
 * ici pour que PHPStan les connaisse. Valeurs factices : seule leur existence compte.
 * À compléter si un plugin ajoute une constante utilisée dans d'autres fichiers.
 */
define( 'SP_CAL_PRO_VERSION', '0' );
define( 'SP_CAL_PRO_PATH', is_dir( __DIR__ . '/../sp_build/' ) ? __DIR__ . '/../sp_build/' : __DIR__ . '/../../../sp-build/' ); // sinon le dépôt sp-build
define( 'SP_CAL_PRO_URL', 'https://example.test/wp-content/plugins/sp_build/' );
define( 'CLAIRA_TKD_PLUGIN_DIR', __DIR__ . '/../claira-tkd-parcours/' );
define( 'CLAIRA_TKD_PLUGIN_URL', 'https://example.test/wp-content/plugins/claira-tkd-parcours/' );
define( 'CLAIRA_TKD_PLUGIN_VERSION', '0' );
define( 'TKD_COT_DIR', __DIR__ . '/../tkd-cotisations/' );
define( 'TKD_COT_CAP', 'tkd_cotisations_manager' );
define( 'TKD_GALA_VERSION', '0' );
define( 'TKD_GALA_DIR', __DIR__ . '/../tkd-gala/' );
define( 'TKD_GALA_URL', 'https://example.test/wp-content/plugins/tkd-gala/' );
define( 'TKDP_VERSION', '0' );
define( 'TKDP_FILE', __DIR__ . '/../tkd-projets/tkd-projets.php' );
define( 'TKDP_DIR', __DIR__ . '/../tkd-projets/' );
define( 'TKDP_URL', 'https://example.test/wp-content/plugins/tkd-projets/' );
