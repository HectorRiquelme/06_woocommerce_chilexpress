<?php
/**
 * Tracking de envíos Chilexpress.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase para gestionar el tracking de envíos.
 */
class WC_Chilexpress_Tracking {

    /**
     * Constructor.
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'wp_ajax_chilexpress_guardar_tracking', array( $this, 'ajax_guardar_tracking' ) );
        add_action( 'wp_ajax_chilexpress_consultar_tracking', array( $this, 'ajax_consultar_tracking' ) );
        add_action( 'woocommerce_order_details_after_order_table', array( $this, 'mostrar_tracking_cliente' ) );
    }

    /**
     * Agrega el meta box de tracking.
     */
    public function add_meta_box() {
        $screen = wc_chilexpress_get_order_screen();
        add_meta_box(
            'chilexpress_tracking',
            __( 'Chilexpress - Seguimiento', 'wc-chilexpress-shipping' ),
            array( $this, 'render_meta_box' ),
            $screen,
            'side',
            'default'
        );
    }

    /**
     * Renderiza el meta box de tracking.
     *
     * @param WP_Post|WC_Order $post_or_order Post o pedido.
     */
    public function render_meta_box( $post_or_order ) {
        $order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
        if ( ! $order ) {
            return;
        }
        include WC_CHILEXPRESS_PLUGIN_DIR . 'admin/views/meta-box-tracking.php';
    }

    /**
     * Guarda el número de tracking vía AJAX.
     */
    public function ajax_guardar_tracking() {
        check_ajax_referer( 'chilexpress_tracking_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_shop_orders' ) ) {
            wp_send_json_error( array( 'message' => __( 'No tienes permisos para realizar esta acción.', 'wc-chilexpress-shipping' ) ) );
        }

        $order_id        = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
        $tracking_number = isset( $_POST['tracking_number'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_number'] ) ) : '';

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => __( 'ID de pedido no válido.', 'wc-chilexpress-shipping' ) ) );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => __( 'Pedido no encontrado.', 'wc-chilexpress-shipping' ) ) );
        }

        $order->update_meta_data( '_chilexpress_tracking_number', $tracking_number );
        $order->save();

        if ( ! empty( $tracking_number ) ) {
            $order->add_order_note(
                sprintf(
                    /* translators: %s: número de seguimiento */
                    __( 'Número de seguimiento Chilexpress asignado: %s', 'wc-chilexpress-shipping' ),
                    $tracking_number
                )
            );
        }

        wp_send_json_success( array(
            'message' => __( 'Número de seguimiento guardado correctamente.', 'wc-chilexpress-shipping' ),
        ) );
    }

    /**
     * Consulta el estado del tracking vía AJAX.
     */
    public function ajax_consultar_tracking() {
        check_ajax_referer( 'chilexpress_tracking_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_shop_orders' ) ) {
            wp_send_json_error( array( 'message' => __( 'No tienes permisos para realizar esta acción.', 'wc-chilexpress-shipping' ) ) );
        }

        $tracking_number = isset( $_POST['tracking_number'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_number'] ) ) : '';

        if ( empty( $tracking_number ) ) {
            wp_send_json_error( array( 'message' => __( 'Ingresa un número de seguimiento.', 'wc-chilexpress-shipping' ) ) );
        }

        $api    = new WC_Chilexpress_API();
        $result = $api->consultar_tracking( $tracking_number );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $tracking_info = '';

        if ( ! empty( $result['data']['tracking'] ) ) {
            $events = $result['data']['tracking'];
            $tracking_info .= '<table class="widefat striped">';
            $tracking_info .= '<thead><tr>';
            $tracking_info .= '<th>' . esc_html__( 'Fecha', 'wc-chilexpress-shipping' ) . '</th>';
            $tracking_info .= '<th>' . esc_html__( 'Estado', 'wc-chilexpress-shipping' ) . '</th>';
            $tracking_info .= '<th>' . esc_html__( 'Ubicación', 'wc-chilexpress-shipping' ) . '</th>';
            $tracking_info .= '</tr></thead><tbody>';

            foreach ( $events as $event ) {
                $tracking_info .= '<tr>';
                $tracking_info .= '<td>' . esc_html( isset( $event['eventDate'] ) ? $event['eventDate'] : '-' ) . '</td>';
                $tracking_info .= '<td>' . esc_html( isset( $event['statusDescription'] ) ? $event['statusDescription'] : '-' ) . '</td>';
                $tracking_info .= '<td>' . esc_html( isset( $event['location'] ) ? $event['location'] : '-' ) . '</td>';
                $tracking_info .= '</tr>';
            }

            $tracking_info .= '</tbody></table>';
        } elseif ( ! empty( $result['data']['statusDescription'] ) ) {
            $tracking_info = '<p><strong>' . esc_html__( 'Estado:', 'wc-chilexpress-shipping' ) . '</strong> '
                           . esc_html( $result['data']['statusDescription'] ) . '</p>';
        } else {
            $tracking_info = '<p>' . esc_html__( 'No se encontró información de seguimiento para este número.', 'wc-chilexpress-shipping' ) . '</p>';
        }

        wp_send_json_success( array(
            'html' => $tracking_info,
            'data' => $result,
        ) );
    }

    /**
     * Muestra info de tracking al cliente en su página de pedido.
     *
     * @param WC_Order $order Pedido.
     */
    public function mostrar_tracking_cliente( $order ) {
        $tracking_number = $order->get_meta( '_chilexpress_tracking_number' );
        if ( empty( $tracking_number ) ) {
            return;
        }
        ?>
        <h2><?php esc_html_e( 'Seguimiento de Envío', 'wc-chilexpress-shipping' ); ?></h2>
        <p>
            <?php esc_html_e( 'Número de seguimiento Chilexpress:', 'wc-chilexpress-shipping' ); ?>
            <strong><?php echo esc_html( $tracking_number ); ?></strong>
        </p>
        <p>
            <a href="https://www.chilexpress.cl/estado-de-envio?tracking=<?php echo esc_attr( $tracking_number ); ?>" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e( 'Ver estado del envío en Chilexpress', 'wc-chilexpress-shipping' ); ?>
            </a>
        </p>
        <?php
    }
}
