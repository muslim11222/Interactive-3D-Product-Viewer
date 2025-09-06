<?php
/**
 * Plugin Name: Interactive 3D Product Viewer
 * Plugin URI: https://codecanyon.net/item/interactive-3d-product-viewer/12345678
 * Description: A professional WordPress plugin for displaying interactive 3D product models with WooCommerce integration.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: interactive-3d-product-viewer
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define constants
define('I3DPV_VERSION', '1.0.0');
define('I3DPV_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('I3DPV_PLUGIN_URL', plugin_dir_url(__FILE__));
define('I3DPV_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoload classes
spl_autoload_register(function ($class_name) {
    if (strpos($class_name, 'I3DPV_') === 0) {
        $class_file = 'class-' . strtolower(str_replace('I3DPV_', '', $class_name)) . '.php';
        $file_path = I3DPV_PLUGIN_DIR . 'includes/' . $class_file;
        if (file_exists($file_path)) {
            require_once $file_path;
        }
    }
});

// Main plugin class
class Interactive_3D_Product_Viewer {

    /**
     * Instance of the plugin
     */
    private static $instance = null;

    /**
     * Get instance of the plugin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'init'));
    }

    /**
     * Plugin activation
     */
    public function activate() {
        // Create database table
        $this->create_db_table();
        // Set default options
        $this->set_default_options();
    }

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Cleanup if needed
    }

    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain('interactive-3d-product-viewer', false, dirname(I3DPV_PLUGIN_BASENAME) . '/languages/');
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Initialize admin
        if (is_admin()) {
            new I3DPV_Admin();
        }

        // Initialize frontend
        if (!is_admin()) {
            new I3DPV_Frontend();
        }

        // Initialize settings
        new I3DPV_Settings();

        // Register shortcode
        add_shortcode('product_3d_view', array($this, 'shortcode_handler'));
    }

    /**
     * Shortcode handler
     */
    public function shortcode_handler($atts) {
        $atts = shortcode_atts(array(
            'id' => '',
        ), $atts, 'product_3d_view');

        if (empty($atts['id'])) {
            return '<p>' . __('No 3D model ID provided.', 'interactive-3d-product-viewer') . '</p>';
        }

        return $this->render_3d_viewer($atts['id']);
    }

    /**
     * Render 3D viewer
     */
    private function render_3d_viewer($model_id) {
        // Get model data
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $model = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $model_id));

        if (!$model) {
            return '<p>' . __('3D model not found.', 'interactive-3d-product-viewer') . '</p>';
        }

        // Check if file exists
        if (!file_exists($model->file_path)) {
            return '<p>' . __('3D model file not found.', 'interactive-3d-product-viewer') . '</p>';
        }

        // Enqueue scripts
        wp_enqueue_script('model-viewer', 'https://unpkg.com/@google/model-viewer/dist/model-viewer.umd.js', array(), '3.0.0', true);
        wp_enqueue_script('i3dpv-frontend', I3DPV_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), I3DPV_VERSION, true);
        wp_enqueue_style('i3dpv-frontend', I3DPV_PLUGIN_URL . 'assets/css/frontend.css', array(), I3DPV_VERSION);

        // Render HTML
        $upload_dir = wp_upload_dir();
        $file_url = $upload_dir['baseurl'] . '/i3dpv-models/' . $model->file_name;
        ob_start();
        ?>
        <div class="i3dpv-viewer-container" style="width: 100%; height: 400px;">
            <model-viewer
                id="i3dpv-model-viewer-<?php echo esc_attr($model_id); ?>"
                data-src="<?php echo esc_url($file_url); ?>"
                alt="<?php echo esc_attr($model->title); ?>"
                camera-controls
                auto-rotate
                ar
                ar-modes="webxr scene-viewer quick-look"
                style="width: 100%; height: 100%;">
                <div slot="progress-bar"></div>
                <button slot="ar-button" id="ar-button">
                    View in your space
                </button>
                <div id="error" style="display: none;">Error loading 3D model.</div>
            </model-viewer>
            <p><a href="<?php echo esc_url($file_url); ?>" target="_blank">Download 3D Model</a></p>
        </div>
        <script>
        window.addEventListener('load', function() {
            const modelViewer = document.getElementById('i3dpv-model-viewer-<?php echo esc_attr($model_id); ?>');
            const errorDiv = document.getElementById('error');

            console.log('Model viewer element:', modelViewer);

            if (!modelViewer) {
                console.error('Model viewer element not found');
                errorDiv.style.display = 'block';
                errorDiv.textContent = '3D viewer element not found.';
                return;
            }

            console.log('Model viewer src before:', modelViewer.src);

            // Set src if not set
            if (!modelViewer.src) {
                modelViewer.src = '<?php echo esc_url($file_url); ?>';
            }

            console.log('Model viewer src after:', modelViewer.src);

            // Check WebGL support
            function hasWebGL() {
                try {
                    const canvas = document.createElement('canvas');
                    return !!(window.WebGLRenderingContext && canvas.getContext('webgl'));
                } catch (e) {
                    return false;
                }
            }

            if (!hasWebGL()) {
                errorDiv.style.display = 'block';
                errorDiv.textContent = 'WebGL is not supported in this browser. Please use a modern browser with WebGL support.';
                return;
            }

            modelViewer.addEventListener('error', (event) => {
                console.error('Model viewer error:', event.detail);
                errorDiv.style.display = 'block';
                errorDiv.textContent = 'Error loading 3D model: ' + (event.detail ? event.detail.message : 'Unknown error');
            });

            modelViewer.addEventListener('load', () => {
                console.log('Model loaded successfully');
                errorDiv.style.display = 'none';
            });

            modelViewer.addEventListener('progress', (event) => {
                console.log('Model loading progress:', event.detail);
            });

            // Fallback if model doesn't load after 10 seconds
            setTimeout(() => {
                if (!modelViewer.modelIsVisible) {
                    console.log('Model not visible after 10 seconds');
                    errorDiv.style.display = 'block';
                    errorDiv.textContent = '3D model failed to load. Please check if the file is a valid GLB/GLTF.';
                }
            }, 10000);
        });
        </script>
        <?php
        return ob_get_clean();
    }

    /**
     * Create database table
     */
    private function create_db_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            file_name varchar(255) NOT NULL,
            file_path varchar(255) NOT NULL,
            upload_date datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * Set default options
     */
    private function set_default_options() {
        add_option('i3dpv_woocommerce_enabled', 'yes');
        add_option('i3dpv_button_text', 'View in 3D');
        add_option('i3dpv_canvas_width', '100%');
        add_option('i3dpv_canvas_height', '400px');
        add_option('i3dpv_background_color', '#ffffff');
        add_option('i3dpv_enable_zoom', 'yes');
        add_option('i3dpv_enable_rotation', 'yes');
        add_option('i3dpv_enable_pan', 'yes');
        add_option('i3dpv_mobile_gestures', 'yes');
        add_option('i3dpv_button_color', '#007cba');
        add_option('i3dpv_button_hover_color', '#005a87');
    }
}

// Initialize the plugin
Interactive_3D_Product_Viewer::get_instance();
