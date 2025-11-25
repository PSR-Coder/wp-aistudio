<?php
/**
 * Plugin Name: Auto Blogger AI
 * Description: Automated content generation using RSS feeds, Web Scraping, and Google Gemini AI.
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: auto-blogger-ai
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define Constants
define( 'ABA_VERSION', '1.0.0' );
define( 'ABA_PATH', plugin_dir_path( __FILE__ ) );
define( 'ABA_URL', plugin_dir_url( __FILE__ ) );

// Autoload Classes
require_once ABA_PATH . 'includes/class-aba-cpt.php';
require_once ABA_PATH . 'includes/class-aba-rss-engine.php';
require_once ABA_PATH . 'includes/class-aba-processor.php';
require_once ABA_PATH . 'includes/class-aba-cron.php';

class Auto_Blogger_AI {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Initialize Components
        new ABA_CPT();
        new ABA_Cron();

        // Admin Menu
        add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function register_admin_menu() {
        add_menu_page(
            'Auto Blogger AI',
            'Auto Blogger AI',
            'manage_options',
            'auto-blogger-ai',
            array( $this, 'render_dashboard' ),
            'dashicons-superhero',
            6
        );

        add_submenu_page(
            'auto-blogger-ai',
            'Settings',
            'Settings',
            'manage_options',
            'aba-settings',
            array( $this, 'render_settings' )
        );
    }

    public function register_settings() {
        register_setting( 'aba_options_group', 'aba_gemini_api_key' );
        register_setting( 'aba_options_group', 'aba_openai_api_key' );
    }

    public function render_dashboard() {
        echo '<div class="wrap"><h1>Auto Blogger AI Dashboard</h1><p>Welcome to your automation suite.</p></div>';
    }

    public function render_settings() {
        ?>
        <div class="wrap">
            <h1>API Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'aba_options_group' ); ?>
                <?php do_settings_sections( 'aba_options_group' ); ?>
                <table class="form-table">
                    <tr valign="top">
                        <th scope="row">Google Gemini API Key</th>
                        <td><input type="password" name="aba_gemini_api_key" value="<?php echo esc_attr( get_option('aba_gemini_api_key') ); ?>" class="regular-text" /></td>
                    </tr>
                    <tr valign="top">
                        <th scope="row">OpenAI API Key</th>
                        <td><input type="password" name="aba_openai_api_key" value="<?php echo esc_attr( get_option('aba_openai_api_key') ); ?>" class="regular-text" /></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}

// Initialize Plugin
add_action( 'plugins_loaded', array( 'Auto_Blogger_AI', 'get_instance' ) );