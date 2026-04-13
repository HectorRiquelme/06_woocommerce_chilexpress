<?php
/**
 * Vista del meta box de tracking.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 * @var WC_Order $order
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$tracking_number = $order->get_meta( '_chilexpress_tracking_number' );
$last_status     = $order->get_meta( '_chilexpress_last_status_description' );
$last_check      = $order->get_meta( '_chilexpress_last_check' );
$nonce           = wp_create_nonce( 'chilexpress_tracking_nonce' );
?>

<div class="chilexpress-tracking-box">
    <p>
        <label for="chilexpress-tracking-number">
            <strong><?php esc_html_e( 'Número de Seguimiento:', 'wc-chilexpress-shipping' ); ?></strong>
        </label>
    </p>
    <p>
        <input type="text"
               id="chilexpress-tracking-number"
               name="chilexpress_tracking_number"
               value="<?php echo esc_attr( $tracking_number ); ?>"
               class="widefat"
               placeholder="<?php esc_attr_e( 'Ingresa el número de seguimiento', 'wc-chilexpress-shipping' ); ?>"
        />
    </p>
    <p class="chilexpress-tracking-actions">
        <button type="button"
                id="chilexpress-guardar-tracking"
                class="button button-primary"
                data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                data-nonce="<?php echo esc_attr( $nonce ); ?>">
            <?php esc_html_e( 'Guardar', 'wc-chilexpress-shipping' ); ?>
        </button>
        <button type="button"
                id="chilexpress-consultar-tracking"
                class="button"
                data-nonce="<?php echo esc_attr( $nonce ); ?>">
            <?php esc_html_e( 'Consultar Estado', 'wc-chilexpress-shipping' ); ?>
        </button>
    </p>

    <?php if ( ! empty( $last_status ) ) : ?>
        <p class="chilexpress-last-status">
            <strong><?php esc_html_e( 'Último estado:', 'wc-chilexpress-shipping' ); ?></strong>
            <?php echo esc_html( $last_status ); ?>
            <?php if ( ! empty( $last_check ) ) : ?>
                <br><small><?php echo esc_html( $last_check ); ?></small>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php if ( ! empty( $tracking_number ) ) : ?>
        <p>
            <a href="https://www.chilexpress.cl/estado-de-envio?tracking=<?php echo esc_attr( $tracking_number ); ?>"
               target="_blank" rel="noopener noreferrer" class="chilexpress-external-link">
                <?php esc_html_e( 'Ver en Chilexpress.cl', 'wc-chilexpress-shipping' ); ?> &#8599;
            </a>
        </p>
    <?php endif; ?>

    <div id="chilexpress-tracking-result"></div>
</div>
