<?php
/**
 * Listado de comunas chilenas con códigos de cobertura Chilexpress.
 *
 * @package WC_Chilexpress_Shipping
 * @author  Hector Riquelme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Retorna el array de comunas con sus códigos de cobertura.
 *
 * Clave: código de cobertura Chilexpress.
 * Valor: nombre de la comuna.
 *
 * @return array
 */
function wc_chilexpress_get_comunas() {
    return array(
        // Región Metropolitana
        'STGO'  => 'Santiago Centro',
        'PROV'  => 'Providencia',
        'LCON'  => 'Las Condes',
        'VTTA'  => 'Vitacura',
        'NUNO'  => 'Ñuñoa',
        'MACH'  => 'Macul',
        'PENA'  => 'Peñalolén',
        'LARE'  => 'La Reina',
        'LAFL'  => 'La Florida',
        'PUAH'  => 'Puente Alto',
        'MAIP'  => 'Maipú',
        'CERR'  => 'Cerrillos',
        'CERN'  => 'Cerro Navia',
        'CONC'  => 'Conchalí',
        'ELBO'  => 'El Bosque',
        'ESCE'  => 'Estación Central',
        'HUCH'  => 'Huechuraba',
        'INDE'  => 'Independencia',
        'LACI'  => 'La Cisterna',
        'LAGR'  => 'La Granja',
        'LAPI'  => 'La Pintana',
        'LOBA'  => 'Lo Barnechea',
        'LOES'  => 'Lo Espejo',
        'LOPR'  => 'Lo Prado',
        'PAHE'  => 'Pedro Aguirre Cerda',
        'QUNO'  => 'Quinta Normal',
        'RECO'  => 'Recoleta',
        'RENC'  => 'Renca',
        'SANM'  => 'San Miguel',
        'SAJO'  => 'San Joaquín',
        'SARA'  => 'San Ramón',
        'SANB'  => 'San Bernardo',
        'COLB'  => 'Colina',
        'LAMP'  => 'Lampa',
        'BUIN'  => 'Buin',
        'PAIN'  => 'Paine',
        'PECA'  => 'Peñaflor',
        'TAGL'  => 'Talagante',

        // Región de Valparaíso
        'VALP'  => 'Valparaíso',
        'VMAR'  => 'Viña del Mar',
        'QUIL'  => 'Quilpué',
        'VLAL'  => 'Villa Alemana',
        'CONM'  => 'Con-Cón',
        'QUIR'  => 'Quillota',
        'LACA'  => 'La Calera',
        'SANA'  => 'San Antonio',
        'LLIG'  => 'Llaillay',
        'LIMB'  => 'Limache',
        'SFEL'  => 'San Felipe',
        'LAND'  => 'Los Andes',

        // Región del Biobío
        'CONP'  => 'Concepción',
        'TALC'  => 'Talcahuano',
        'HUAP'  => 'Hualpén',
        'CHIG'  => 'Chiguayante',
        'SANP'  => 'San Pedro de la Paz',
        'CORO'  => 'Coronel',
        'LOTA'  => 'Lota',
        'TOME'  => 'Tomé',
        'LOSA'  => 'Los Ángeles',
        'CHIL'  => 'Chillán',
        'CHIV'  => 'Chillán Viejo',

        // Región de la Araucanía
        'TEMU'  => 'Temuco',
        'PFRE'  => 'Padre Las Casas',
        'VILD'  => 'Villarrica',
        'PUCO'  => 'Pucón',
        'ANGO'  => 'Angol',

        // Región de Los Lagos
        'PMON'  => 'Puerto Montt',
        'PVAR'  => 'Puerto Varas',
        'OSOR'  => 'Osorno',
        'CAST'  => 'Castro',
        'ANCY'  => 'Ancud',

        // Región de Los Ríos
        'VALD'  => 'Valdivia',

        // Región del Maule
        'TALQ'  => 'Talca',
        'CURI'  => 'Curicó',
        'LINA'  => 'Linares',
        'CAUP'  => 'Cauquenes',

        // Región de O'Higgins
        'RANC'  => 'Rancagua',
        'SFER'  => 'San Fernando',
        'RENG'  => 'Rengo',

        // Región de Coquimbo
        'LSER'  => 'La Serena',
        'COQU'  => 'Coquimbo',
        'OVLL'  => 'Ovalle',
        'ILLA'  => 'Illapel',

        // Región de Atacama
        'COPA'  => 'Copiapó',
        'VNAR'  => 'Vallenar',

        // Región de Antofagasta
        'ANTO'  => 'Antofagasta',
        'CALA'  => 'Calama',
        'TOCP'  => 'Tocopilla',

        // Región de Tarapacá
        'IQUI'  => 'Iquique',
        'AHOG'  => 'Alto Hospicio',

        // Región de Arica y Parinacota
        'ARIC'  => 'Arica',

        // Región de Aysén
        'COIH'  => 'Coyhaique',

        // Región de Magallanes
        'PARE'  => 'Punta Arenas',
        'PNAT'  => 'Puerto Natales',
    );
}

/**
 * Obtiene el nombre de una comuna por su código de cobertura.
 *
 * @param string $code Código de cobertura.
 * @return string|false Nombre de la comuna o false si no existe.
 */
function wc_chilexpress_get_comuna_name( $code ) {
    $comunas = wc_chilexpress_get_comunas();
    return isset( $comunas[ $code ] ) ? $comunas[ $code ] : false;
}

/**
 * Busca el código de cobertura por nombre de comuna.
 *
 * @param string $name Nombre de la comuna.
 * @return string|false Código de cobertura o false si no existe.
 */
function wc_chilexpress_get_comuna_code( $name ) {
    $comunas = wc_chilexpress_get_comunas();
    $key     = array_search( $name, $comunas, true );
    return $key !== false ? $key : false;
}
