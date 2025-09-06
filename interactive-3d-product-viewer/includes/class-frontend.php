<?php
/**
 * Frontend class for Interactive 3D Product Viewer
 */

if (!defined('ABSPATH')) {
    exit;
}

class I3DPV_Frontend {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('woocommerce_single_product_summary', array($this, 'add_woocommerce_button'), 25);
        add_filter('the_content', array($this, 'add_viewer_to_content'));
    }

    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        if (has_shortcode(get_post()->post_content, 'product_3d_view') || is_product()) {
            wp_enqueue_script('model-viewer', 'https://unpkg.com/@google/model-viewer/dist/model-viewer-legacy.min.js', array(), '3.0.0', true);
            wp_enqueue_script('i3dpv-frontend', I3DPV_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), I3DPV_VERSION, true);
            wp_enqueue_style('i3dpv-frontend', I3DPV_PLUGIN_URL . 'assets/css/frontend.css', array(), I3DPV_VERSION);
        }
    }

    /**
     * Add 3D view button to WooCommerce product page
     */
    public function add_woocommerce_button() {
        if (!class_exists('WooCommerce') || get_option('i3dpv_woocommerce_enabled') !== 'yes') {
            return;
        }

        global $product;
        $model_id = get_post_meta($product->get_id(), '_i3dpv_model_id', true);

        if ($model_id) {
            $button_text = get_option('i3dpv_button_text', 'View in 3D');
            $button_color = get_option('i3dpv_button_color', '#007cba');
            $button_hover_color = get_option('i3dpv_button_hover_color', '#005a87');

            echo '<style>
                .i3dpv-woocommerce-btn {
                    background-color: ' . esc_attr($button_color) . ';
                    border-color: ' . esc_attr($button_color) . ';
                    color: #fff;
                    padding: 10px 20px;
                    text-decoration: none;
                    display: inline-block;
                    margin-top: 10px;
                }
                .i3dpv-woocommerce-btn:hover {
                    background-color: ' . esc_attr($button_hover_color) . ';
                    border-color: ' . esc_attr($button_hover_color) . ';
                }
            </style>';

            echo '<a href="#i3dpv-viewer" class="button i3dpv-woocommerce-btn">' . esc_html($button_text) . '</a>';
            echo '<div id="i3dpv-viewer" class="i3dpv-viewer-container" style="display:none;">';
            echo do_shortcode('[product_3d_view id="' . esc_attr($model_id) . '"]');
            echo '</div>';

            // Add JavaScript to show/hide viewer
            ?>
            <script>
            jQuery(document).ready(function($) {
                $('.i3dpv-woocommerce-btn').click(function(e) {
                    e.preventDefault();
                    $('#i3dpv-viewer').slideToggle();
                });
            });
            </script>
            <?php
        }
    }

    /**
     * Add viewer to content if shortcode is present
     */
    public function add_viewer_to_content($content) {
        if (has_shortcode($content, 'product_3d_view')) {
            // Ensure scripts are enqueued
            wp_enqueue_script('model-viewer');
            wp_enqueue_script('i3dpv-frontend');
            wp_enqueue_style('i3dpv-frontend');
        }
        return $content;
    }
}
