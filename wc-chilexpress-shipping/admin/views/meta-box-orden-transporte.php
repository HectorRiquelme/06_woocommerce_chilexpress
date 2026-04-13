<?php
/**
 * Vista del meta box de orden de transporte.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 * @var WC_Order $order
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$ot_number = $order->get_meta( '_chilexpress_ot_number' );
$nonce     = wp_create_nonce( 'chilexpress_ot_nonce' );
?>

<div class="chilexpress-ot-box">
    <?php if ( ! empty( $ot_number ) ) : ?>
        <p>
            <strong><?php esc_html_e( 'Orden de Transporte:', 'wc-chilexpress-shipping' ); ?></strong>
            <br>
            <span class="chilexpress-ot-number"><?php echo esc_html( $ot_number ); ?></span>
        </p>
        <p class="chilexpress-success">
            <?php esc_html_e( 'La orden de transporte ya fue generada.', 'wc-chilexpress-shipping' ); ?>
        </p>
    <?php else : ?>
        <p>
            <?php esc_html_e( 'Genera la orden de transporte en Chilexpress para este pedido. Se usarán los datos de envío del pedido.', 'wc-chilexpress-shipping' ); ?>
        </p>

        <p><strong><?php esc_html_e( 'Datos del envío:', 'wc-chilexpress-shipping' ); ?></strong></p>
        <ul class="chilexpress-ot-details">
            <li>
                <?php esc_html_e( 'Destinatario:', 'wc-chilexpress-shipping' ); ?>
                <?php echo esc_html( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() ); ?>
            </li>
            <li>
                <?php esc_html_e( 'Dirección:', 'wc-chilexpress-shipping' ); ?>
                <?php echo esc_html( $order->get_shipping_address_1() ); ?>
                <?php if ( $order->get_shipping_address_2() ) : ?>
                    , <?php echo esc_html( $order->get_shipping_address_2() ); ?>
                <?php endif; ?>
            </li>
            <li>
                <?php esc_html_e( 'Ciudad:', 'wc-chilexpress-shipping' ); ?>
                <?php echo esc_html( $order->get_shipping_city() ); ?>
            </li>
        </ul>

        <p>
            <button type="button"
                    id="chilexpress-generar-ot"
                    class="button button-primary"
                    data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                    data-nonce="<?php echo esc_attr( $nonce ); ?>">
                <?php esc_html_e( 'Generar OT', 'wc-chilexpress-shipping' ); ?>
            </button>
        </p>
    <?php endif; ?>

    <div id="chilexpress-ot-result"></div>
</div>
