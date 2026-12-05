<?php
/**
 * Plugin Name:       MNPR Client Portal
 * Description:       Give clients a branded portal to manage their own site content, without wp-admin.
 * Version:           1.5.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            MNPR Web
 * Author URI:        https://mnprweb.co.uk/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mnpr-client-portal
 * Domain Path:       /languages
 *
 * @package MNPR_Client_Portal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MNPRCP_VERSION', '1.5.0' );
define( 'MNPRCP_FILE', __FILE__ );
define( 'MNPRCP_DIR', plugin_dir_path( __FILE__ ) );
define( 'MNPRCP_URL', plugin_dir_url( __FILE__ ) );

require_once MNPRCP_DIR . 'includes/class-mnprcp-config.php';
require_once MNPRCP_DIR . 'includes/fields/class-mnprcp-field-type.php';
require_once MNPRCP_DIR . 'includes/fields/class-mnprcp-field-types.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-validator.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-sections.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-values.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-history.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-drafts.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-preview.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-rich-text.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-io.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-presets.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-settings.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-roles.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-portal.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-portal-auth.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-portal-view.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-portal-content.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-portal-history.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-view-as.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-form.php';
require_once MNPRCP_DIR . 'includes/portal/class-mnprcp-uploads.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-display.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-frontend.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-schema.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-blocks.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-site-tools.php';
require_once MNPRCP_DIR . 'includes/frontend/class-mnprcp-coming-soon.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-abilities.php';
require_once MNPRCP_DIR . 'includes/functions.php';
require_once MNPRCP_DIR . 'includes/class-mnprcp-plugin.php';

MNPRCP_Plugin::instance()->boot();

register_activation_hook( __FILE__, array( 'MNPRCP_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MNPRCP_Plugin', 'deactivate' ) );
