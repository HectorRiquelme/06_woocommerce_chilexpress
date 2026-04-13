# WC Chilexpress Shipping

Plugin de WooCommerce para integración completa con la API de Chilexpress: cotización de envíos en tiempo real, generación de órdenes de transporte y seguimiento de envíos.

## Características

- **Cotización en tiempo real**: calcula el costo de envío según peso, dimensiones y comuna de destino usando la API de Chilexpress.
- **Método de envío WooCommerce**: aparece como opción real en el checkout con múltiples servicios (normal, express, etc.).
- **Selector de comunas**: dropdown con autocompletado (Select2) en el checkout con comunas chilenas y sus códigos de cobertura.
- **Orden de transporte (OT)**: genera la OT directamente desde el panel de administración del pedido.
- **Tracking de envíos**: meta box para ingresar y consultar el número de seguimiento. Botón para consultar estado en la API.
- **Actualización automática**: WP Cron cada hora que verifica el estado de los envíos y actualiza el pedido (marca como completado al entregar).
- **Compatible con HPOS**: soporta el nuevo almacenamiento de pedidos de WooCommerce.

## Instalación

1. Copia la carpeta `wc-chilexpress-shipping/` a `wp-content/plugins/` de tu instalación WordPress.
2. Activa el plugin en **Plugins > Plugins instalados**.
3. WooCommerce debe estar instalado y activo previamente.

## Obtener credenciales

1. Regístrate en [https://developers.chilexpress.cl](https://developers.chilexpress.cl).
2. Crea una aplicación para obtener tu **API Key** (Ocp-Apim-Subscription-Key).
3. Usa el entorno sandbox para pruebas antes de pasar a producción.

## Configuración

1. Ve a **WooCommerce > Ajustes > Envío > Chilexpress**.
2. Ingresa tu **API Key** obtenida del portal de desarrolladores.
3. Selecciona la **comuna de origen** (desde donde despachas).
4. Configura el **peso y dimensiones por defecto** para productos sin datos.
5. Activa/desactiva el **modo sandbox** según tu entorno.
6. Agrega el método de envío "Chilexpress" a las zonas de envío deseadas en **WooCommerce > Ajustes > Envío > Zonas de envío**.

## Endpoints de la API utilizados

| Servicio | Método | Endpoint |
|----------|--------|----------|
| Cotización | POST | `/rating/api/v1.0/rates/courier` |
| Cobertura | GET | `/rating/api/v1.0/coverage-areas` |
| Orden de transporte | POST | `/transport-orders/api/v1.0/transport-orders` |
| Tracking | GET | `/tracking/api/v1.0/tracking/{trackingNumber}` |

**Base URL sandbox:** `https://testservices.chilexpress.cl`
**Base URL producción:** `https://services.chilexpress.cl`

## Uso desde administración

### Generar orden de transporte
En la pantalla de edición de un pedido, el meta box **"Chilexpress - Orden de Transporte"** muestra los datos del envío y permite generar la OT con un clic.

### Seguimiento
El meta box **"Chilexpress - Seguimiento"** permite ingresar el número de seguimiento y consultar su estado directamente desde la API.

### Actualización automática
El cron revisa cada hora los pedidos en estado "procesando" que tengan número de tracking asignado. Si Chilexpress reporta entrega, el pedido se marca como completado automáticamente.

## Requisitos

- WordPress 5.8 o superior
- WooCommerce 5.0 o superior
- PHP 7.4 o superior
- API Key de Chilexpress
