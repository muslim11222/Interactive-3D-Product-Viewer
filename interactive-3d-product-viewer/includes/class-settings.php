<?php
/**
 * Settings class for Interactive 3D Product Viewer
 */

if (!defined('ABSPATH')) {
    exit;
}

class I3DPV_Settings {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting('i3dpv_settings', 'i3dpv_woocommerce_enabled');
        register_setting('i3dpv_settings', 'i3dpv_button_text');
        register_setting('i3dpv_settings', 'i3dpv_canvas_width');
        register_setting('i3dpv_settings', 'i3dpv_canvas_height');
        register_setting('i3dpv_settings', 'i3dpv_background_color');
        register_setting('i3dpv_settings', 'i3dpv_enable_zoom');
        register_setting('i3dpv_settings', 'i3dpv_enable_rotation');
        register_setting('i3dpv_settings', 'i3dpv_enable_pan');
        register_setting('i3dpv_settings', 'i3dpv_mobile_gestures');
        register_setting('i3dpv_settings', 'i3dpv_button_color');
        register_setting('i3dpv_settings', 'i3dpv_button_hover_color');
    }
}
