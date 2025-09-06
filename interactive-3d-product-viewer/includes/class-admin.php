<?php
/**
 * Admin class for Interactive 3D Product Viewer
 */

if (!defined('ABSPATH')) {
    exit;
}

class I3DPV_Admin {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_i3dpv_upload_model', array($this, 'handle_upload'));
        add_action('wp_ajax_i3dpv_delete_model', array($this, 'handle_delete'));
        add_action('add_meta_boxes', array($this, 'add_product_meta_box'));
        add_action('save_post', array($this, 'save_product_meta'));
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('3D Product Viewer', 'interactive-3d-product-viewer'),
            __('3D Viewer', 'interactive-3d-product-viewer'),
            'manage_options',
            'i3dpv-dashboard',
            array($this, 'dashboard_page'),
            'dashicons-visibility',
            30
        );

        add_submenu_page(
            'i3dpv-dashboard',
            __('Dashboard', 'interactive-3d-product-viewer'),
            __('Dashboard', 'interactive-3d-product-viewer'),
            'manage_options',
            'i3dpv-dashboard',
            array($this, 'dashboard_page')
        );

        add_submenu_page(
            'i3dpv-dashboard',
            __('Upload Manager', 'interactive-3d-product-viewer'),
            __('Upload Manager', 'interactive-3d-product-viewer'),
            'manage_options',
            'i3dpv-upload',
            array($this, 'upload_page')
        );

        add_submenu_page(
            'i3dpv-dashboard',
            __('Settings', 'interactive-3d-product-viewer'),
            __('Settings', 'interactive-3d-product-viewer'),
            'manage_options',
            'i3dpv-settings',
            array($this, 'settings_page')
        );
    }

    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'i3dpv') !== false) {
            wp_enqueue_script('i3dpv-admin', I3DPV_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), I3DPV_VERSION, true);
            wp_enqueue_style('i3dpv-admin', I3DPV_PLUGIN_URL . 'assets/css/admin.css', array(), I3DPV_VERSION);
            wp_localize_script('i3dpv-admin', 'i3dpv_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('i3dpv_nonce')
            ));
        }
    }

    /**
     * Dashboard page
     */
    public function dashboard_page() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $total_models = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

        ?>
        <div class="wrap">
            <h1><?php _e('Interactive 3D Product Viewer Dashboard', 'interactive-3d-product-viewer'); ?></h1>
            <div class="i3dpv-dashboard-stats">
                <div class="stat-box">
                    <h3><?php echo esc_html($total_models); ?></h3>
                    <p><?php _e('Total 3D Models', 'interactive-3d-product-viewer'); ?></p>
                </div>
            </div>
            <div class="i3dpv-shortcode-generator">
                <h2><?php _e('Shortcode Generator', 'interactive-3d-product-viewer'); ?></h2>
                <p><?php _e('Use this shortcode to display 3D models:', 'interactive-3d-product-viewer'); ?></p>
                <code>[product_3d_view id="123"]</code>
            </div>
        </div>
        <?php
    }

    /**
     * Upload page
     */
    public function upload_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Upload 3D Models', 'interactive-3d-product-viewer'); ?></h1>
            <div class="i3dpv-upload-area">
                <p><?php _e('Drag & drop 3D files here or click to browse', 'interactive-3d-product-viewer'); ?></p>
                <input type="file" id="i3dpv-file-upload" multiple accept=".gltf,.glb,.obj,.stl">
                <button id="i3dpv-upload-btn" class="button button-primary"><?php _e('Upload', 'interactive-3d-product-viewer'); ?></button>
            </div>
            <div id="i3dpv-upload-progress" style="display:none;">
                <progress value="0" max="100"></progress>
            </div>
            <div id="i3dpv-models-list">
                <?php $this->display_models_list(); ?>
            </div>
        </div>
        <?php
    }

    /**
     * Settings page
     */
    public function settings_page() {
        if (isset($_POST['submit'])) {
            $this->save_settings();
        }
        ?>
        <div class="wrap">
            <h1><?php _e('3D Viewer Settings', 'interactive-3d-product-viewer'); ?></h1>
            <form method="post" action="">
                <?php wp_nonce_field('i3dpv_settings_nonce'); ?>
                <table class="form-table">
                    <tr>
                        <th><?php _e('WooCommerce Integration', 'interactive-3d-product-viewer'); ?></th>
                        <td>
                            <input type="checkbox" name="woocommerce_enabled" value="yes" <?php checked(get_option('i3dpv_woocommerce_enabled'), 'yes'); ?>>
                            <?php _e('Enable 3D viewer on WooCommerce products', 'interactive-3d-product-viewer'); ?>
                        </td>
                    </tr>
                    <tr>
                        <th><?php _e('Button Text', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="text" name="button_text" value="<?php echo esc_attr(get_option('i3dpv_button_text', 'View in 3D')); ?>"></td>
                    </tr>
                    <tr>
                        <th><?php _e('Canvas Width', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="text" name="canvas_width" value="<?php echo esc_attr(get_option('i3dpv_canvas_width', '100%')); ?>"></td>
                    </tr>
                    <tr>
                        <th><?php _e('Canvas Height', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="text" name="canvas_height" value="<?php echo esc_attr(get_option('i3dpv_canvas_height', '400px')); ?>"></td>
                    </tr>
                    <tr>
                        <th><?php _e('Background Color', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="color" name="background_color" value="<?php echo esc_attr(get_option('i3dpv_background_color', '#ffffff')); ?>"></td>
                    </tr>
                    <tr>
                        <th><?php _e('Enable Zoom', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="checkbox" name="enable_zoom" value="yes" <?php checked(get_option('i3dpv_enable_zoom'), 'yes'); ?>></td>
                    </tr>
                    <tr>
                        <th><?php _e('Enable Rotation', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="checkbox" name="enable_rotation" value="yes" <?php checked(get_option('i3dpv_enable_rotation'), 'yes'); ?>></td>
                    </tr>
                    <tr>
                        <th><?php _e('Enable Pan', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="checkbox" name="enable_pan" value="yes" <?php checked(get_option('i3dpv_enable_pan'), 'yes'); ?>></td>
                    </tr>
                    <tr>
                        <th><?php _e('Mobile Gestures', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="checkbox" name="mobile_gestures" value="yes" <?php checked(get_option('i3dpv_mobile_gestures'), 'yes'); ?>></td>
                    </tr>
                    <tr>
                        <th><?php _e('Button Color', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="color" name="button_color" value="<?php echo esc_attr(get_option('i3dpv_button_color', '#007cba')); ?>"></td>
                    </tr>
                    <tr>
                        <th><?php _e('Button Hover Color', 'interactive-3d-product-viewer'); ?></th>
                        <td><input type="color" name="button_hover_color" value="<?php echo esc_attr(get_option('i3dpv_button_hover_color', '#005a87')); ?>"></td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Save settings
     */
    private function save_settings() {
        if (!wp_verify_nonce($_POST['_wpnonce'], 'i3dpv_settings_nonce')) {
            return;
        }

        update_option('i3dpv_woocommerce_enabled', isset($_POST['woocommerce_enabled']) ? 'yes' : 'no');
        update_option('i3dpv_button_text', sanitize_text_field($_POST['button_text']));
        update_option('i3dpv_canvas_width', sanitize_text_field($_POST['canvas_width']));
        update_option('i3dpv_canvas_height', sanitize_text_field($_POST['canvas_height']));
        update_option('i3dpv_background_color', sanitize_hex_color($_POST['background_color']));
        update_option('i3dpv_enable_zoom', isset($_POST['enable_zoom']) ? 'yes' : 'no');
        update_option('i3dpv_enable_rotation', isset($_POST['enable_rotation']) ? 'yes' : 'no');
        update_option('i3dpv_enable_pan', isset($_POST['enable_pan']) ? 'yes' : 'no');
        update_option('i3dpv_mobile_gestures', isset($_POST['mobile_gestures']) ? 'yes' : 'no');
        update_option('i3dpv_button_color', sanitize_hex_color($_POST['button_color']));
        update_option('i3dpv_button_hover_color', sanitize_hex_color($_POST['button_hover_color']));

        echo '<div class="notice notice-success"><p>' . __('Settings saved.', 'interactive-3d-product-viewer') . '</p></div>';
    }

    /**
     * Display models list
     */
    private function display_models_list() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $models = $wpdb->get_results("SELECT * FROM $table_name ORDER BY upload_date DESC");

        if ($models) {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr><th>' . __('Title', 'interactive-3d-product-viewer') . '</th><th>' . __('File', 'interactive-3d-product-viewer') . '</th><th>' . __('Date', 'interactive-3d-product-viewer') . '</th><th>' . __('Actions', 'interactive-3d-product-viewer') . '</th></tr></thead>';
            echo '<tbody>';
            foreach ($models as $model) {
                echo '<tr>';
                echo '<td>' . esc_html($model->title) . '</td>';
                echo '<td>' . esc_html($model->file_name) . '</td>';
                echo '<td>' . esc_html($model->upload_date) . '</td>';
                echo '<td><button class="button i3dpv-delete-model" data-id="' . esc_attr($model->id) . '">' . __('Delete', 'interactive-3d-product-viewer') . '</button></td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>' . __('No 3D models uploaded yet.', 'interactive-3d-product-viewer') . '</p>';
        }
    }

    /**
     * Handle file upload
     */
    public function handle_upload() {
        check_ajax_referer('i3dpv_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'interactive-3d-product-viewer'));
        }

        $files = $_FILES['files'];
        $response = array();

        // Handle multiple files
        for ($i = 0; $i < count($files['name']); $i++) {
            $file = array(
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            );

            $upload = $this->upload_file($file);
            if ($upload) {
                $response[] = $upload;
            }
        }

        wp_send_json($response);
    }

    /**
     * Upload single file
     */
    private function upload_file($file) {
        $allowed_types = array('gltf', 'glb', 'obj', 'stl');
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_types)) {
            return false;
        }

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/i3dpv-models/';
        if (!file_exists($target_dir)) {
            wp_mkdir_p($target_dir);
        }

        $target_file = $target_dir . basename($file['name']);
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'i3dpv_models';
            $wpdb->insert(
                $table_name,
                array(
                    'title' => sanitize_file_name(pathinfo($file['name'], PATHINFO_FILENAME)),
                    'file_name' => basename($file['name']),
                    'file_path' => $target_file
                )
            );
            return array('success' => true, 'id' => $wpdb->insert_id, 'name' => basename($file['name']));
        }

        return false;
    }

    /**
     * Handle delete
     */
    public function handle_delete() {
        check_ajax_referer('i3dpv_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions', 'interactive-3d-product-viewer'));
        }

        $model_id = intval($_POST['model_id']);
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $model = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $model_id));

        if ($model) {
            unlink($model->file_path);
            $wpdb->delete($table_name, array('id' => $model_id));
            wp_send_json(array('success' => true));
        } else {
            wp_send_json(array('success' => false));
        }
    }

    /**
     * Add meta box to product edit page
     */
    public function add_product_meta_box() {
        add_meta_box(
            'i3dpv_product_meta',
            __('3D Model', 'interactive-3d-product-viewer'),
            array($this, 'product_meta_box_callback'),
            'product',
            'side',
            'default'
        );
    }

    /**
     * Meta box callback
     */
    public function product_meta_box_callback($post) {
        wp_nonce_field('i3dpv_product_meta_nonce', 'i3dpv_product_meta_nonce');

        $model_id = get_post_meta($post->ID, '_i3dpv_model_id', true);
        global $wpdb;
        $table_name = $wpdb->prefix . 'i3dpv_models';
        $models = $wpdb->get_results("SELECT id, title FROM $table_name");

        echo '<label for="i3dpv_model_id">' . __('Select 3D Model:', 'interactive-3d-product-viewer') . '</label><br>';
        echo '<select name="i3dpv_model_id" id="i3dpv_model_id" style="width:100%;">';
        echo '<option value="">' . __('None', 'interactive-3d-product-viewer') . '</option>';
        foreach ($models as $model) {
            echo '<option value="' . esc_attr($model->id) . '" ' . selected($model_id, $model->id, false) . '>' . esc_html($model->title) . '</option>';
        }
        echo '</select>';
    }

    /**
     * Save product meta
     */
    public function save_product_meta($post_id) {
        if (!isset($_POST['i3dpv_product_meta_nonce']) || !wp_verify_nonce($_POST['i3dpv_product_meta_nonce'], 'i3dpv_product_meta_nonce')) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['i3dpv_model_id'])) {
            update_post_meta($post_id, '_i3dpv_model_id', sanitize_text_field($_POST['i3dpv_model_id']));
        }
    }
}
