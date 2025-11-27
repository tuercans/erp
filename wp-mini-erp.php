<?php
/*
Plugin Name: WP Mini ERP (V7.0 Final)
Description: Tam özellikli ERP.
Version: 7.0
Author: Gemini & Siz
*/
if ( ! defined( 'ABSPATH' ) ) exit; 
function erp_assets() { wp_enqueue_style( 'erp-style', plugins_url( 'style.css', __FILE__ ) ); wp_enqueue_script('jquery'); }
add_action( 'wp_enqueue_scripts', 'erp_assets' );

require_once plugin_dir_path( __FILE__ ) . 'modules/kunden.php';
require_once plugin_dir_path( __FILE__ ) . 'modules/artikel.php';
require_once plugin_dir_path( __FILE__ ) . 'modules/dokumente.php';
require_once plugin_dir_path( __FILE__ ) . 'modules/dashboard.php';
require_once plugin_dir_path( __FILE__ ) . 'modules/einstellungen.php';
require_once plugin_dir_path( __FILE__ ) . 'modules/print.php';

function erp_register_types() {
    $supports = array('title','custom-fields');
    register_post_type( 'erp_kunde', array('public'=>false, 'show_ui'=>true, 'supports'=>$supports));
    register_post_type( 'erp_artikel', array('public'=>false, 'show_ui'=>true, 'supports'=>$supports));
    register_post_type( 'erp_dokument', array('public'=>false, 'show_ui'=>true, 'supports'=>$supports));
}
add_action( 'init', 'erp_register_types' );

function erp_show_only_own_posts( $query ) { if ( ! is_admin() && $query->is_main_query() && is_user_logged_in() ) { $query->set( 'author', get_current_user_id() ); } }
add_action( 'pre_get_posts', 'erp_show_only_own_posts' );

function erp_main_router_shortcode() {
    $current_view = isset($_GET['erp_view']) ? $_GET['erp_view'] : 'dashboard';
    switch ($current_view) {
        case 'kunden': return erp_render_kunden_page();
        case 'artikel': return erp_render_artikel_page();
        case 'dokumente': return erp_render_dokumente_page();
        case 'einstellungen': return erp_render_settings_page();
        case 'print': return erp_render_print_page();
        default: return erp_render_dashboard_page();
    }
}
add_shortcode('wp_mini_erp', 'erp_main_router_shortcode');