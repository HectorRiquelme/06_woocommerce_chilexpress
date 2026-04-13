<?php
/**
 * Generación de órdenes de transporte Chilexpress.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase para gestionar órdenes de transporte en Chilexpress.
 */
class WC_Chilexpress_Order {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'wp_ajax_chilexpress_generar_ot', array( $this, 'ajax_generar_ot' ) );
    }

    /**
     * Agrega el meta box de orden de transporte en el pedido.
     */
    public function add_meta_box() {
        $screen = wc_chilexpress_get_order_screen();
        add_meta_box(
            'chilexpress_orden_transporte',
            __( 'Chilexpress - Orden de Transporte', 'wc-chilexpress-shipping' ),
            array( $this, 'render_meta_box' ),
            $screen,
            'side',
            'default'
        );
    }

    /**
     * Renderiza el meta box.
     *
     * @param WP_Post|WC_Order $post_or_order Post o pedido.
     */
    public function render_meta_box( $post_or_order ) {
        $order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
        if ( ! $order ) {
            return;
        }
        include WC_CHILEXPRESS_PLUGIN_DIR . 'admin/views/meta-box-orden-transporte.php';
    }

    /**
     * Procesa la generación de OT vía AJAX.
     */
    public function ajax_generar_ot() {
        check_ajax_referer( 'chilexpress_ot_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_shop_orders' ) ) {
            wp_send_json_error( array( 'message' => __( 'No tienes permisos para realizar esta acción.', 'wc-chilexpress-shipping' ) ) );
        }

        $order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'ID de pedido no válido.', 'wc-chilexpress-shipping' ) ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'wc-chilexpress-shipping' ) ) );
        }

        // Verificar si ya tiene OT.
        $existing_ot = $order->get_meta( '_chilexpress_ot_number' );
        if ( ! empty( $existing_ot ) ) {
            wp_send_json_error( array( 'message' => __( 'Este pedido ya tiene una orden de transporte asignada.', 'wc-chilexpress-shipping' ) ) );
        }

        // Obtener configuración.
        $settings    = get_option( 'woocommerce_chilexpress_settings', array() );
        $origin_code = isset( $settings['origin_code'] ) ? $settings['origin_code'] : 'STGO';

        // Obtener código de destino.
        $destination_code = $order->get_meta( '_chilexpress_comuna_code' );
        if ( empty( $destination_code ) ) {
            $city = $order->get_shipping_city();
            $destination_code = wc_chilexpress_get_comuna_code( $city );
        }
        if ( empty( $destination_code ) ) {
            wp_send_json_error( array( 'message' => __( 'No se pudo determinar la comuna de destino.', 'wc-chilexpress-shipping' ) ) );
        }

        // Calcular peso y dimensiones.
        $default_weight = isset( $settings['default_weight'] ) ? (float) $settings['default_weight'] : 1;
        $default_height = isset( $settings['default_height'] ) ? (float) $settings['default_height'] : 10;
        $default_width  = isset( $settings['default_width'] ) ? (float) $settings['default_width'] : 10;
        $default_length = isset( $settings['default_length'] ) ? (float) $settings['default_length'] : 10;

        $total_weight = 0;
        $max_height   = 0;
        $max_width    = 0;
        $max_length   = 0;

        foreach ( $order->get_items() as $item ) {
            $product = $item->get_product();
            if ( ! $product ) {
                continue;
            }

            $qty          = $item->get_quantity();
            $item_weight  = $product->get_weight() ? (float) $product->get_weight() : $default_weight;
            $total_weight += $item_weight * $qty;
            $max_height    = max( $max_height, $product->get_height() ? (float) $product->get_height() : $default_height );
            $max_width     = max( $max_width, $product->get_width() ? (float) $product->get_width() : $default_width );
            $max_length    = max( $max_length, $product->get_length() ? (float) $product->get_length() : $default_length );
        }

        // Datos para la OT.
        $data = array(
            'origin_code'      => $origin_code,
            'destination_code' => $destination_code,
            'street'           => $order->get_shipping_address_1(),
            'street_number'    => $order->get_shipping_address_2() ? $order->get_shipping_address_2() : 'S/N',
            'contact_name'     => $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name(),
            'contact_phone'    => $order->get_billing_phone(),
            'contact_email'    => $order->get_billing_email(),
            'weight'           => $total_weight,
            'height'           => $max_height,
            'width'            => $max_width,
            'length'           => $max_length,
            'observation'      => sprintf(
                /* translators: %s: número de pedido */
                __( 'Pedido WooCommerce #%s', 'wc-chilexpress-shipping' ),
                $order->get_order_number()
            ),
        );

        $api    = new WC_Chilexpress_API();
        $result = $api->generar_orden_transporte( $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        // Guardar datos de la OT.
        $ot_number = '';
        if ( ! empty( $result['data']['detail'][0]['transportOrderNumber'] ) ) {
            $ot_number = sanitize_text_field( $result['data']['detail'][0]['transportOrderNumber'] );
        } elseif ( ! empty( $result['data']['transportOrderNumber'] ) ) {
            $ot_number = sanitize_text_field( $result['data']['transportOrderNumber'] );
        }

        if ( ! empty( $ot_number ) ) {
            $order->update_meta_data( '_chilexpress_ot_number', $ot_number );
            $order->update_meta_data( '_chilexpress_ot_data', $result );
            $order->save();

            $order->add_order_note(
                sprintf(
                    /* translators: %s: número de orden de transporte */
                    __( 'Orden de transporte Chilexpress generada: %s', 'wc-chilexpress-shipping' ),
                    $ot_number
                )
            );

            wp_send_json_success( array(
                'message'   => __( 'Orden de transporte generada correctamente.', 'wc-chilexpress-shipping' ),
                'ot_number' => $ot_number,
            ) );
        } else {
            $order->update_meta_data( '_chilexpress_ot_data', $result );
            $order->save();

            wp_send_json_error( array(
                'message' => __( 'La API respondió pero no devolvió un número de OT. Revisa los datos del pedido.', 'wc-chilexpress-shipping' ),
            ) );
        }
    }
}

/**
 * Obtiene la pantalla correcta para meta boxes según compatibilidad HPOS.
 *
 * @return string
 */
function wc_chilexpress_get_order_screen() {
    if ( class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) ) {
        $controller = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class );
        if ( $controller && method_exists( $controller, 'custom_orders_table_usage_is_enabled' ) && $controller->custom_orders_table_usage_is_enabled() ) {
            return wc_get_page_screen_id( 'shop-order' );
        }
    }
    return 'shop_order';
}
