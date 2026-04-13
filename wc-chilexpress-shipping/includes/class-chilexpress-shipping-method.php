<?php
/**
 * Método de envío Chilexpress para WooCommerce.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase del método de envío que extiende WC_Shipping_Method.
 */
class WC_Chilexpress_Shipping_Method extends WC_Shipping_Method {

    /**
     * Constructor.
     *
     * @param int $instance_id ID de instancia.
     */
    public function __construct( $instance_id = 0 ) {
        $this->id                 = 'chilexpress';
        $this->instance_id        = absint( $instance_id );
        $this->method_title       = __( 'Chilexpress', 'wc-chilexpress-shipping' );
        $this->method_description = __( 'Envíos a través de Chilexpress con cotización en tiempo real.', 'wc-chilexpress-shipping' );
        $this->supports           = array(
            'shipping-zones',
            'instance-settings',
            'instance-settings-modal',
        );
        $this->enabled            = 'yes';

        $this->init();
    }

    /**
     * Inicializa formularios y configuración.
     */
    public function init() {
        $this->init_form_fields();
        $this->init_settings();

        $this->title              = $this->get_option( 'title', __( 'Envío Chilexpress', 'wc-chilexpress-shipping' ) );
        $this->api_key            = $this->get_option( 'api_key', '' );
        $this->origin_code        = $this->get_option( 'origin_code', 'STGO' );
        $this->default_weight     = $this->get_option( 'default_weight', '1' );
        $this->default_height     = $this->get_option( 'default_height', '10' );
        $this->default_width      = $this->get_option( 'default_width', '10' );
        $this->default_length     = $this->get_option( 'default_length', '10' );
        $this->sandbox            = $this->get_option( 'sandbox', 'yes' );

        add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
    }

    /**
     * Define los campos del formulario de configuración.
     */
    public function init_form_fields() {
        $comunas = wc_chilexpress_get_comunas();

        $this->instance_form_fields = array(
            'title' => array(
                'title'       => __( 'Título', 'wc-chilexpress-shipping' ),
                'type'        => 'text',
                'description' => __( 'Título que el cliente verá en el checkout.', 'wc-chilexpress-shipping' ),
                'default'     => __( 'Envío Chilexpress', 'wc-chilexpress-shipping' ),
                'desc_tip'    => true,
            ),
        );

        $this->form_fields = array(
            'api_key' => array(
                'title'       => __( 'API Key', 'wc-chilexpress-shipping' ),
                'type'        => 'text',
                'description' => __( 'Ingresa tu API Key de Chilexpress. Puedes obtenerla en https://developers.chilexpress.cl', 'wc-chilexpress-shipping' ),
                'default'     => '',
                'desc_tip'    => true,
            ),
            'sandbox' => array(
                'title'       => __( 'Modo Sandbox', 'wc-chilexpress-shipping' ),
                'type'        => 'checkbox',
                'label'       => __( 'Activar modo de pruebas (sandbox)', 'wc-chilexpress-shipping' ),
                'default'     => 'yes',
                'description' => __( 'Cuando está activo, se usa el entorno de pruebas de Chilexpress.', 'wc-chilexpress-shipping' ),
            ),
            'origin_code' => array(
                'title'       => __( 'Comuna de Origen', 'wc-chilexpress-shipping' ),
                'type'        => 'select',
                'description' => __( 'Selecciona la comuna desde donde se despachan los envíos.', 'wc-chilexpress-shipping' ),
                'default'     => 'STGO',
                'options'     => $comunas,
                'desc_tip'    => true,
            ),
            'default_weight' => array(
                'title'       => __( 'Peso por defecto (kg)', 'wc-chilexpress-shipping' ),
                'type'        => 'number',
                'description' => __( 'Peso por defecto cuando un producto no lo tiene definido.', 'wc-chilexpress-shipping' ),
                'default'     => '1',
                'desc_tip'    => true,
                'custom_attributes' => array(
                    'step' => '0.1',
                    'min'  => '0.1',
                ),
            ),
            'default_height' => array(
                'title'       => __( 'Alto por defecto (cm)', 'wc-chilexpress-shipping' ),
                'type'        => 'number',
                'description' => __( 'Alto por defecto cuando un producto no lo tiene definido.', 'wc-chilexpress-shipping' ),
                'default'     => '10',
                'desc_tip'    => true,
                'custom_attributes' => array(
                    'step' => '1',
                    'min'  => '1',
                ),
            ),
            'default_width' => array(
                'title'       => __( 'Ancho por defecto (cm)', 'wc-chilexpress-shipping' ),
                'type'        => 'number',
                'description' => __( 'Ancho por defecto cuando un producto no lo tiene definido.', 'wc-chilexpress-shipping' ),
                'default'     => '10',
                'desc_tip'    => true,
                'custom_attributes' => array(
                    'step' => '1',
                    'min'  => '1',
                ),
            ),
            'default_length' => array(
                'title'       => __( 'Largo por defecto (cm)', 'wc-chilexpress-shipping' ),
                'type'        => 'number',
                'description' => __( 'Largo por defecto cuando un producto no lo tiene definido.', 'wc-chilexpress-shipping' ),
                'default'     => '10',
                'desc_tip'    => true,
                'custom_attributes' => array(
                    'step' => '1',
                    'min'  => '1',
                ),
            ),
        );
    }

    /**
     * Calcula el envío.
     *
     * @param array $package Paquete con info del carrito y destino.
     */
    public function calculate_shipping( $package = array() ) {
        $destination_code = '';

        // Obtener código de cobertura del destino.
        if ( ! empty( $package['destination']['chilexpress_comuna'] ) ) {
            $destination_code = sanitize_text_field( $package['destination']['chilexpress_comuna'] );
        } elseif ( ! empty( $package['destination']['city'] ) ) {
            $comuna_code = wc_chilexpress_get_comuna_code( $package['destination']['city'] );
            if ( $comuna_code ) {
                $destination_code = $comuna_code;
            }
        }

        // Si no hay destino, verificar en la sesión.
        if ( empty( $destination_code ) && WC()->session ) {
            $destination_code = WC()->session->get( 'chilexpress_comuna_code', '' );
        }

        if ( empty( $destination_code ) ) {
            return;
        }

        // Calcular peso y dimensiones totales.
        $total_weight = 0;
        $max_height   = 0;
        $max_width    = 0;
        $max_length   = 0;

        foreach ( $package['contents'] as $item ) {
            $product = $item['data'];

            $item_weight = $product->get_weight();
            $item_weight = $item_weight ? (float) $item_weight : (float) $this->default_weight;
            $total_weight += $item_weight * $item['quantity'];

            $item_height = $product->get_height();
            $item_height = $item_height ? (float) $item_height : (float) $this->default_height;
            $max_height   = max( $max_height, $item_height );

            $item_width = $product->get_width();
            $item_width = $item_width ? (float) $item_width : (float) $this->default_width;
            $max_width   = max( $max_width, $item_width );

            $item_length = $product->get_length();
            $item_length = $item_length ? (float) $item_length : (float) $this->default_length;
            $max_length   = max( $max_length, $item_length );
        }

        if ( $total_weight <= 0 ) {
            $total_weight = (float) $this->default_weight;
        }

        // Consultar API.
        $api     = new WC_Chilexpress_API( $this->api_key, 'yes' === $this->sandbox );
        $result  = $api->cotizar_envio(
            $this->origin_code,
            $destination_code,
            $total_weight,
            $max_height,
            $max_width,
            $max_length
        );

        if ( is_wp_error( $result ) ) {
            return;
        }

        // Procesar respuesta: puede traer varias opciones de servicio.
        if ( ! empty( $result['data']['courierServiceOptions'] ) ) {
            foreach ( $result['data']['courierServiceOptions'] as $option ) {
                $service_name = isset( $option['serviceDescription'] ) ? $option['serviceDescription'] : __( 'Chilexpress', 'wc-chilexpress-shipping' );
                $service_code = isset( $option['serviceTypeCode'] ) ? $option['serviceTypeCode'] : '0';
                $cost         = isset( $option['serviceValue'] ) ? (float) $option['serviceValue'] : 0;
                $transit_days = isset( $option['deliveryTime'] ) ? (int) $option['deliveryTime'] : 0;

                $label = $service_name;
                if ( $transit_days > 0 ) {
                    /* translators: %d: número de días de tránsito */
                    $label .= ' (' . sprintf( _n( '%d día hábil', '%d días hábiles', $transit_days, 'wc-chilexpress-shipping' ), $transit_days ) . ')';
                }

                $rate = array(
                    'id'       => $this->get_rate_id( $service_code ),
                    'label'    => $label,
                    'cost'     => $cost,
                    'calc_tax' => 'per_order',
                    'meta_data' => array(
                        'chilexpress_service_code' => $service_code,
                        'chilexpress_service_name' => $service_name,
                        'chilexpress_transit_days' => $transit_days,
                    ),
                );

                $this->add_rate( $rate );
            }
        }
    }
}
