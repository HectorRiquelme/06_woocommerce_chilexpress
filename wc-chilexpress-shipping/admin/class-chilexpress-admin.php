<?php
/**
 * Funcionalidades de administración del plugin.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase para manejar la parte administrativa del plugin.
 */
class WC_Chilexpress_Admin {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'wp_ajax_chilexpress_buscar_comunas', array( $this, 'ajax_buscar_comunas' ) );
    }

    /**
     * Encola CSS y JS para el admin.
     *
     * @param string $hook_suffix Sufijo del hook de la página.
     */
    public function enqueue_admin_assets( $hook_suffix ) {
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        // Solo cargar en páginas de pedidos.
        $order_screens = array( 'shop_order', 'woocommerce_page_wc-orders' );
        if ( ! in_array( $screen->id, $order_screens, true ) && 'post' !== $screen->base ) {
            return;
        }

        wp_enqueue_style(
            'wc-chilexpress-admin',
            WC_CHILEXPRESS_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            WC_CHILEXPRESS_VERSION
        );

        wp_enqueue_script(
            'wc-chilexpress-admin',
            '',
            array( 'jquery' ),
            WC_CHILEXPRESS_VERSION,
            true
        );

        // Inline script para las acciones AJAX del admin.
        $inline_script = $this->get_admin_inline_script();
        wp_add_inline_script( 'jquery', $inline_script );
    }

    /**
     * Genera el script inline para funciones admin.
     *
     * @return string
     */
    private function get_admin_inline_script() {
        return "
        jQuery(function($) {
            // Guardar tracking.
            $(document).on('click', '#chilexpress-guardar-tracking', function(e) {
                e.preventDefault();
                var btn = $(this);
                var trackingNumber = $('#chilexpress-tracking-number').val();
                var orderId = btn.data('order-id');
                var nonce = btn.data('nonce');

                btn.prop('disabled', true).text('" . esc_js( __( 'Guardando...', 'wc-chilexpress-shipping' ) ) . "');

                $.post(ajaxurl, {
                    action: 'chilexpress_guardar_tracking',
                    nonce: nonce,
                    order_id: orderId,
                    tracking_number: trackingNumber
                }, function(response) {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Guardar', 'wc-chilexpress-shipping' ) ) . "');
                    if (response.success) {
                        alert(response.data.message);
                    } else {
                        alert(response.data.message);
                    }
                }).fail(function() {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Guardar', 'wc-chilexpress-shipping' ) ) . "');
                    alert('" . esc_js( __( 'Error de conexión.', 'wc-chilexpress-shipping' ) ) . "');
                });
            });

            // Consultar tracking.
            $(document).on('click', '#chilexpress-consultar-tracking', function(e) {
                e.preventDefault();
                var btn = $(this);
                var trackingNumber = $('#chilexpress-tracking-number').val();
                var nonce = btn.data('nonce');

                if (!trackingNumber) {
                    alert('" . esc_js( __( 'Ingresa un número de seguimiento.', 'wc-chilexpress-shipping' ) ) . "');
                    return;
                }

                btn.prop('disabled', true).text('" . esc_js( __( 'Consultando...', 'wc-chilexpress-shipping' ) ) . "');

                $.post(ajaxurl, {
                    action: 'chilexpress_consultar_tracking',
                    nonce: nonce,
                    tracking_number: trackingNumber
                }, function(response) {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Consultar Estado', 'wc-chilexpress-shipping' ) ) . "');
                    if (response.success) {
                        $('#chilexpress-tracking-result').html(response.data.html);
                    } else {
                        $('#chilexpress-tracking-result').html('<p class=\"chilexpress-error\">' + response.data.message + '</p>');
                    }
                }).fail(function() {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Consultar Estado', 'wc-chilexpress-shipping' ) ) . "');
                    $('#chilexpress-tracking-result').html('<p class=\"chilexpress-error\">" . esc_js( __( 'Error de conexión.', 'wc-chilexpress-shipping' ) ) . "</p>');
                });
            });

            // Generar OT.
            $(document).on('click', '#chilexpress-generar-ot', function(e) {
                e.preventDefault();
                var btn = $(this);
                var orderId = btn.data('order-id');
                var nonce = btn.data('nonce');

                if (!confirm('" . esc_js( __( '¿Estás seguro de generar la orden de transporte en Chilexpress?', 'wc-chilexpress-shipping' ) ) . "')) {
                    return;
                }

                btn.prop('disabled', true).text('" . esc_js( __( 'Generando...', 'wc-chilexpress-shipping' ) ) . "');

                $.post(ajaxurl, {
                    action: 'chilexpress_generar_ot',
                    nonce: nonce,
                    order_id: orderId
                }, function(response) {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Generar OT', 'wc-chilexpress-shipping' ) ) . "');
                    if (response.success) {
                        $('#chilexpress-ot-result').html('<p class=\"chilexpress-success\">' + response.data.message + '<br><strong>OT: ' + response.data.ot_number + '</strong></p>');
                        btn.hide();
                    } else {
                        $('#chilexpress-ot-result').html('<p class=\"chilexpress-error\">' + response.data.message + '</p>');
                    }
                }).fail(function() {
                    btn.prop('disabled', false).text('" . esc_js( __( 'Generar OT', 'wc-chilexpress-shipping' ) ) . "');
                    $('#chilexpress-ot-result').html('<p class=\"chilexpress-error\">" . esc_js( __( 'Error de conexión.', 'wc-chilexpress-shipping' ) ) . "</p>');
                });
            });
        });
        ";
    }

    /**
     * AJAX para buscar comunas.
     */
    public function ajax_buscar_comunas() {
        check_ajax_referer( 'wc_chilexpress_nonce', 'nonce' );

        $term    = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
        $comunas = wc_chilexpress_get_comunas();
        $results = array();

        foreach ( $comunas as $code => $name ) {
            if ( empty( $term ) || false !== stripos( $name, $term ) ) {
                $results[] = array(
                    'id'   => $code,
                    'text' => $name,
                );
            }
        }

        wp_send_json( $results );
    }
}
