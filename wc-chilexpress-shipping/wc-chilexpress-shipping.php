<?php
/**
 * Plugin Name: WC Chilexpress Shipping
 * Plugin URI: https://github.com/hriquelme/wc-chilexpress-shipping
 * Description: Integración de envíos con Chilexpress para WooCommerce. Cotización en tiempo real, generación de órdenes de transporte y tracking.
 * Version: 1.0.0
 * Author: Hector Riquelme
 * Author URI: https://github.com/hriquelme
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-chilexpress-shipping
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WC_CHILEXPRESS_VERSION', '1.0.0' );
define( 'WC_CHILEXPRESS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_CHILEXPRESS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WC_CHILEXPRESS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Verifica que WooCommerce esté activo antes de inicializar.
 */
function wc_chilexpress_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'wc_chilexpress_woocommerce_missing_notice' );
        return false;
    }
    return true;
}

/**
 * Aviso cuando WooCommerce no está activo.
 */
function wc_chilexpress_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><?php esc_html_e( 'WC Chilexpress Shipping requiere que WooCommerce esté instalado y activo.', 'wc-chilexpress-shipping' ); ?></p>
    </div>
    <?php
}

/**
 * Inicializa el plugin.
 */
function wc_chilexpress_init() {
    if ( ! wc_chilexpress_check_woocommerce() ) {
        return;
    }

    // Cargar traducciones.
    load_plugin_textdomain( 'wc-chilexpress-shipping', false, dirname( WC_CHILEXPRESS_PLUGIN_BASENAME ) . '/languages' );

    // Incluir archivos.
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/comunas.php';
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/class-chilexpress-api.php';
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/class-chilexpress-shipping-method.php';
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/class-chilexpress-order.php';
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/class-chilexpress-tracking.php';
    require_once WC_CHILEXPRESS_PLUGIN_DIR . 'includes/class-chilexpress-cron.php';

    if ( is_admin() ) {
        require_once WC_CHILEXPRESS_PLUGIN_DIR . 'admin/class-chilexpress-admin.php';
        new WC_Chilexpress_Admin();
    }

    // Inicializar cron.
    new WC_Chilexpress_Cron();

    // Inicializar tracking.
    new WC_Chilexpress_Tracking();

    // Inicializar orden de transporte.
    new WC_Chilexpress_Order();
}
add_action( 'plugins_loaded', 'wc_chilexpress_init' );

/**
 * Registra el método de envío en WooCommerce.
 */
function wc_chilexpress_add_shipping_method( $methods ) {
    $methods['chilexpress'] = 'WC_Chilexpress_Shipping_Method';
    return $methods;
}
add_filter( 'woocommerce_shipping_methods', 'wc_chilexpress_add_shipping_method' );

/**
 * Encola scripts y estilos en el frontend (checkout).
 */
function wc_chilexpress_enqueue_frontend_assets() {
    if ( is_checkout() || is_cart() ) {
        wp_enqueue_style(
            'wc-chilexpress-checkout',
            WC_CHILEXPRESS_PLUGIN_URL . 'public/css/checkout.css',
            array(),
            WC_CHILEXPRESS_VERSION
        );
        wp_enqueue_script(
            'wc-chilexpress-checkout',
            WC_CHILEXPRESS_PLUGIN_URL . 'public/js/checkout-comunas.js',
            array( 'jquery', 'select2' ),
            WC_CHILEXPRESS_VERSION,
            true
        );
        wp_localize_script( 'wc-chilexpress-checkout', 'wcChilexpress', array(
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'wc_chilexpress_nonce' ),
            'comunas'  => wc_chilexpress_get_comunas(),
            'i18n'     => array(
                'selectComuna' => __( 'Seleccione una comuna', 'wc-chilexpress-shipping' ),
            ),
        ) );
    }
}
add_action( 'wp_enqueue_scripts', 'wc_chilexpress_enqueue_frontend_assets' );

/**
 * Activación del plugin: programar cron.
 */
function wc_chilexpress_activate() {
    if ( ! wp_next_scheduled( 'wc_chilexpress_check_tracking' ) ) {
        wp_schedule_event( time(), 'hourly', 'wc_chilexpress_check_tracking' );
    }
}
register_activation_hook( __FILE__, 'wc_chilexpress_activate' );

/**
 * Desactivación del plugin: limpiar cron.
 */
function wc_chilexpress_deactivate() {
    wp_clear_scheduled_hook( 'wc_chilexpress_check_tracking' );
}
register_deactivation_hook( __FILE__, 'wc_chilexpress_deactivate' );

/**
 * Enlace de configuración en la página de plugins.
 */
function wc_chilexpress_plugin_action_links( $links ) {
    $settings_link = sprintf(
        '<a href="%s">%s</a>',
        admin_url( 'admin.php?page=wc-settings&tab=shipping&section=chilexpress' ),
        __( 'Configuración', 'wc-chilexpress-shipping' )
    );
    array_unshift( $links, $settings_link );
    return $links;
}
add_filter( 'plugin_action_links_' . WC_CHILEXPRESS_PLUGIN_BASENAME, 'wc_chilexpress_plugin_action_links' );

/**
 * AJAX: guardar comuna seleccionada en la sesión de WooCommerce.
 */
function wc_chilexpress_ajax_set_comuna() {
    check_ajax_referer( 'wc_chilexpress_nonce', 'nonce' );

    $comuna_code = isset( $_POST['comuna_code'] ) ? sanitize_text_field( wp_unslash( $_POST['comuna_code'] ) ) : '';
    $comuna_name = isset( $_POST['comuna_name'] ) ? sanitize_text_field( wp_unslash( $_POST['comuna_name'] ) ) : '';

    if ( WC()->session ) {
        WC()->session->set( 'chilexpress_comuna_code', $comuna_code );
        WC()->session->set( 'chilexpress_comuna_name', $comuna_name );
    }

    wp_send_json_success();
}
add_action( 'wp_ajax_chilexpress_set_comuna', 'wc_chilexpress_ajax_set_comuna' );
add_action( 'wp_ajax_nopriv_chilexpress_set_comuna', 'wc_chilexpress_ajax_set_comuna' );

/**
 * Guarda el código de comuna Chilexpress en el pedido al crearlo.
 *
 * @param WC_Order $order Pedido.
 */
function wc_chilexpress_save_comuna_to_order( $order ) {
    if ( WC()->session ) {
        $comuna_code = WC()->session->get( 'chilexpress_comuna_code', '' );
        if ( ! empty( $comuna_code ) ) {
            $order->update_meta_data( '_chilexpress_comuna_code', sanitize_text_field( $comuna_code ) );
        }
    }
}
add_action( 'woocommerce_checkout_create_order', 'wc_chilexpress_save_comuna_to_order' );
