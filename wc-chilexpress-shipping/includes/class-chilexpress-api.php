<?php
/**
 * Cliente para la API de Chilexpress.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Clase para comunicación con la API REST de Chilexpress.
 */
class WC_Chilexpress_API {

    /**
     * URL base del API (sandbox).
     */
    const BASE_URL_SANDBOX = 'https://testservices.chilexpress.cl/rating/api/v1.0';

    /**
     * URL base del API para órdenes de transporte (sandbox).
     */
    const TRANSPORT_URL_SANDBOX = 'https://testservices.chilexpress.cl/transport-orders/api/v1.0';

    /**
     * URL base del API para tracking (sandbox).
     */
    const TRACKING_URL_SANDBOX = 'https://testservices.chilexpress.cl/tracking/api/v1.0';

    /**
     * URL base del API (producción).
     */
    const BASE_URL_PRODUCTION = 'https://services.chilexpress.cl/rating/api/v1.0';

    /**
     * URL base para órdenes de transporte (producción).
     */
    const TRANSPORT_URL_PRODUCTION = 'https://services.chilexpress.cl/transport-orders/api/v1.0';

    /**
     * URL base para tracking (producción).
     */
    const TRACKING_URL_PRODUCTION = 'https://services.chilexpress.cl/tracking/api/v1.0';

    /**
     * API Key.
     *
     * @var string
     */
    private $api_key;

    /**
     * Modo sandbox.
     *
     * @var bool
     */
    private $sandbox;

    /**
     * Constructor.
     *
     * @param string $api_key API key de Chilexpress.
     * @param bool   $sandbox Usar entorno de pruebas.
     */
    public function __construct( $api_key = '', $sandbox = true ) {
        if ( empty( $api_key ) ) {
            $options       = get_option( 'woocommerce_chilexpress_settings', array() );
            $this->api_key = isset( $options['api_key'] ) ? $options['api_key'] : '';
            $this->sandbox = isset( $options['sandbox'] ) && 'yes' === $options['sandbox'];
        } else {
            $this->api_key = $api_key;
            $this->sandbox = $sandbox;
        }
    }

    /**
     * Obtiene la URL base según el servicio y el entorno.
     *
     * @param string $service rating|transport|tracking.
     * @return string
     */
    private function get_base_url( $service = 'rating' ) {
        switch ( $service ) {
            case 'transport':
                return $this->sandbox ? self::TRANSPORT_URL_SANDBOX : self::TRANSPORT_URL_PRODUCTION;
            case 'tracking':
                return $this->sandbox ? self::TRACKING_URL_SANDBOX : self::TRACKING_URL_PRODUCTION;
            default:
                return $this->sandbox ? self::BASE_URL_SANDBOX : self::BASE_URL_PRODUCTION;
        }
    }

    /**
     * Cabeceras comunes para todas las peticiones.
     *
     * @return array
     */
    private function get_headers() {
        return array(
            'Content-Type'    => 'application/json',
            'Ocp-Apim-Subscription-Key' => $this->api_key,
        );
    }

    /**
     * Realiza una petición POST a la API.
     *
     * @param string $endpoint Ruta del endpoint.
     * @param array  $body     Cuerpo de la petición.
     * @param string $service  Servicio (rating|transport|tracking).
     * @return array|WP_Error
     */
    private function post( $endpoint, $body, $service = 'rating' ) {
        $url = $this->get_base_url( $service ) . $endpoint;

        $response = wp_remote_post( $url, array(
            'headers' => $this->get_headers(),
            'body'    => wp_json_encode( $body ),
            'timeout' => 30,
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 ) {
            $message = isset( $body['message'] ) ? $body['message'] : __( 'Error desconocido en la API de Chilexpress.', 'wc-chilexpress-shipping' );
            return new WP_Error( 'chilexpress_api_error', $message, array( 'status' => $code ) );
        }

        return $body;
    }

    /**
     * Realiza una petición GET a la API.
     *
     * @param string $endpoint Ruta del endpoint.
     * @param string $service  Servicio (rating|transport|tracking).
     * @return array|WP_Error
     */
    private function get( $endpoint, $service = 'rating' ) {
        $url = $this->get_base_url( $service ) . $endpoint;

        $response = wp_remote_get( $url, array(
            'headers' => $this->get_headers(),
            'timeout' => 30,
        ) );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 ) {
            $message = isset( $body['message'] ) ? $body['message'] : __( 'Error desconocido en la API de Chilexpress.', 'wc-chilexpress-shipping' );
            return new WP_Error( 'chilexpress_api_error', $message, array( 'status' => $code ) );
        }

        return $body;
    }

    /**
     * Cotiza el envío entre dos puntos.
     *
     * @param string $origin_code      Código de cobertura origen.
     * @param string $destination_code  Código de cobertura destino.
     * @param float  $weight            Peso en kg.
     * @param float  $height            Alto en cm.
     * @param float  $width             Ancho en cm.
     * @param float  $length            Largo en cm.
     * @return array|WP_Error
     */
    public function cotizar_envio( $origin_code, $destination_code, $weight, $height = 10, $width = 10, $length = 10 ) {
        $body = array(
            'originCountyCode'      => $origin_code,
            'destinationCountyCode' => $destination_code,
            'package'               => array(
                'weight' => (string) $weight,
                'height' => (string) $height,
                'width'  => (string) $width,
                'length' => (string) $length,
            ),
            'productType'           => 3, // Encomienda.
            'contentType'           => 1, // Documento/Sobre.
            'declaredWorth'         => '0',
            'deliveryTime'          => 0,
        );

        return $this->post( '/rates/courier', $body, 'rating' );
    }

    /**
     * Genera una orden de transporte.
     *
     * @param array $data Datos de la orden.
     * @return array|WP_Error
     */
    public function generar_orden_transporte( $data ) {
        $body = array(
            'header' => array(
                'certificateNumber'     => 0,
                'customerCardNumber'    => isset( $data['customer_card'] ) ? $data['customer_card'] : '',
                'countyOfOriginCoverageCode' => $data['origin_code'],
                'labelType'             => 2,
                'marketplaceRut'        => isset( $data['rut'] ) ? $data['rut'] : '',
                'productCode'           => isset( $data['product_code'] ) ? $data['product_code'] : 3,
                'serviceTypeCode'       => isset( $data['service_type'] ) ? $data['service_type'] : 1,
                'epipiDate'             => '',
            ),
            'details' => array(
                array(
                    'addresses' => array(
                        array(
                            'addressId'         => 0,
                            'countyCoverageCode' => $data['destination_code'],
                            'streetName'        => $data['street'],
                            'streetNumber'      => $data['street_number'],
                            'supplement'        => isset( $data['supplement'] ) ? $data['supplement'] : '',
                            'addressType'       => 'DEST',
                            'deliveryOnCommercialOffice' => isset( $data['office_delivery'] ) ? $data['office_delivery'] : false,
                            'observation'       => isset( $data['observation'] ) ? $data['observation'] : '',
                        ),
                    ),
                    'contacts' => array(
                        array(
                            'contactId'   => 0,
                            'name'        => $data['contact_name'],
                            'phoneNumber' => $data['contact_phone'],
                            'mail'        => $data['contact_email'],
                            'contactType' => 'D', // Destinatario.
                        ),
                    ),
                    'packages' => array(
                        array(
                            'weight'            => (string) $data['weight'],
                            'height'            => (string) $data['height'],
                            'width'             => (string) $data['width'],
                            'length'            => (string) $data['length'],
                            'serviceDeliveryCode' => isset( $data['delivery_code'] ) ? $data['delivery_code'] : '',
                            'productCode'       => isset( $data['product_code'] ) ? $data['product_code'] : 3,
                            'deliveredQuantity' => '1',
                            'receivableAmountInDelivery' => '0',
                        ),
                    ),
                ),
            ),
        );

        return $this->post( '/transport-orders', $body, 'transport' );
    }

    /**
     * Consulta el tracking de un envío.
     *
     * @param string $tracking_number Número de seguimiento.
     * @return array|WP_Error
     */
    public function consultar_tracking( $tracking_number ) {
        $endpoint = '/tracking/' . sanitize_text_field( $tracking_number );
        return $this->get( $endpoint, 'tracking' );
    }

    /**
     * Consulta la cobertura de una comuna.
     *
     * @param string $county_name Nombre de la comuna.
     * @return array|WP_Error
     */
    public function consultar_cobertura( $county_name ) {
        $endpoint = '/coverage-areas?RegionCode=0&type=0&countyName=' . rawurlencode( $county_name );
        return $this->get( $endpoint, 'rating' );
    }
}
