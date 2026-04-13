<?php
/**
 * Cron para actualización automática de tracking.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase para manejar la tarea cron de actualización de tracking.
 */
class WC_Chilexpress_Cron {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'wc_chilexpress_check_tracking', array( $this, 'check_tracking_updates' ) );
    }

    /**
     * Consulta el estado de todos los envíos pendientes y actualiza el pedido.
     */
    public function check_tracking_updates() {
        $orders = wc_get_orders( array(
            'status'     => array( 'wc-processing', 'wc-on-hold' ),
            'meta_key'   => '_chilexpress_tracking_number',
            'meta_compare' => 'EXISTS',
            'limit'      => 50,
            'orderby'    => 'date',
            'order'      => 'DESC',
        ) );

        if ( empty( $orders ) ) {
            return;
        }

        $api = new WC_Chilexpress_API();

        foreach ( $orders as $order ) {
            $tracking_number = $order->get_meta( '_chilexpress_tracking_number' );
            if ( empty( $tracking_number ) ) {
                continue;
            }

            $result = $api->consultar_tracking( $tracking_number );
            if ( is_wp_error( $result ) ) {
                continue;
            }

            $this->process_tracking_response( $order, $result );
        }
    }

    /**
     * Procesa la respuesta de tracking y actualiza el estado del pedido.
     *
     * @param WC_Order $order  Pedido.
     * @param array    $result Respuesta de la API.
     */
    private function process_tracking_response( $order, $result ) {
        $status_code = '';
        $status_desc = '';

        // Extraer estado del envío.
        if ( ! empty( $result['data']['statusCode'] ) ) {
            $status_code = sanitize_text_field( $result['data']['statusCode'] );
            $status_desc = isset( $result['data']['statusDescription'] ) ? sanitize_text_field( $result['data']['statusDescription'] ) : '';
        } elseif ( ! empty( $result['data']['tracking'] ) && is_array( $result['data']['tracking'] ) ) {
            $last_event  = end( $result['data']['tracking'] );
            $status_code = isset( $last_event['statusCode'] ) ? sanitize_text_field( $last_event['statusCode'] ) : '';
            $status_desc = isset( $last_event['statusDescription'] ) ? sanitize_text_field( $last_event['statusDescription'] ) : '';
        }

        if ( empty( $status_code ) ) {
            return;
        }

        // Guardar último estado conocido.
        $previous_status = $order->get_meta( '_chilexpress_last_status' );
        if ( $previous_status === $status_code ) {
            return; // Sin cambios.
        }

        $order->update_meta_data( '_chilexpress_last_status', $status_code );
        $order->update_meta_data( '_chilexpress_last_status_description', $status_desc );
        $order->update_meta_data( '_chilexpress_last_check', current_time( 'mysql' ) );

        // Mapeo de estados Chilexpress a estados WooCommerce.
        $delivered_statuses = array( 'DEL', 'DELIVERED', 'ENT', 'ENTREGADO' );
        $returned_statuses  = array( 'DEV', 'RETURNED', 'DEVUELTO' );

        $status_code_upper = strtoupper( $status_code );

        if ( in_array( $status_code_upper, $delivered_statuses, true ) ) {
            $order->update_status(
                'completed',
                sprintf(
                    /* translators: %s: descripción del estado */
                    __( 'Envío Chilexpress entregado: %s', 'wc-chilexpress-shipping' ),
                    $status_desc
                )
            );
        } elseif ( in_array( $status_code_upper, $returned_statuses, true ) ) {
            $order->add_order_note(
                sprintf(
                    /* translators: %s: descripción del estado */
                    __( 'Envío Chilexpress devuelto: %s. Revisar con el cliente.', 'wc-chilexpress-shipping' ),
                    $status_desc
                )
            );
        } else {
            $order->add_order_note(
                sprintf(
                    /* translators: 1: código de estado, 2: descripción del estado */
                    __( 'Actualización de envío Chilexpress [%1$s]: %2$s', 'wc-chilexpress-shipping' ),
                    $status_code,
                    $status_desc
                )
            );
        }

        $order->save();
    }
}
