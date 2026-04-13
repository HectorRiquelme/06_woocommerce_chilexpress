/**
 * Script de checkout para selector de comunas Chilexpress.
 *
 * @author Hector Riquelme
 * @package WC_Chilexpress_Shipping
 */

(function ($) {
    'use strict';

    var ChilexpressCheckout = {
        init: function () {
            this.comunas = wcChilexpress.comunas || {};
            this.bindEvents();
            this.initComunaSelector();
        },

        bindEvents: function () {
            $(document.body).on('updated_checkout', this.onUpdatedCheckout.bind(this));
            $(document.body).on('change', '#shipping_chilexpress_comuna, #billing_chilexpress_comuna', this.onComunaChange.bind(this));
            $(document.body).on('country_to_state_changed', this.initComunaSelector.bind(this));
        },

        /**
         * Inicializa el selector de comunas si el país es Chile.
         */
        initComunaSelector: function () {
            var self = this;

            // Verificar si el país de envío es Chile.
            var shippingCountry = $('#shipping_country').val() || $('#billing_country').val();
            if (shippingCountry && shippingCountry !== 'CL') {
                return;
            }

            // Agregar campo de comuna si no existe.
            this.addComunaField('shipping');
            this.addComunaField('billing');

            // Inicializar Select2 en los selectores de comunas.
            setTimeout(function () {
                if ($.fn.select2) {
                    $('.chilexpress-comuna-select').each(function () {
                        if (!$(this).data('select2')) {
                            $(this).select2({
                                placeholder: wcChilexpress.i18n.selectComuna,
                                allowClear: true,
                                width: '100%'
                            });
                        }
                    });
                }
            }, 200);
        },

        /**
         * Agrega el campo selector de comuna al formulario.
         *
         * @param {string} type billing o shipping.
         */
        addComunaField: function (type) {
            var $cityField = $('#' + type + '_city_field');
            if ($cityField.length === 0) {
                return;
            }

            // Si ya existe el campo de comuna, no duplicar.
            if ($('#' + type + '_chilexpress_comuna_field').length > 0) {
                return;
            }

            var options = '<option value="">' + wcChilexpress.i18n.selectComuna + '</option>';
            $.each(this.comunas, function (code, name) {
                options += '<option value="' + code + '">' + name + '</option>';
            });

            var fieldHtml = '<p class="form-row form-row-wide chilexpress-comuna-field" id="' + type + '_chilexpress_comuna_field">';
            fieldHtml += '<label for="' + type + '_chilexpress_comuna">';
            fieldHtml += 'Comuna Chilexpress <abbr class="required" title="obligatorio">*</abbr>';
            fieldHtml += '</label>';
            fieldHtml += '<span class="woocommerce-input-wrapper">';
            fieldHtml += '<select id="' + type + '_chilexpress_comuna" name="' + type + '_chilexpress_comuna" class="chilexpress-comuna-select">';
            fieldHtml += options;
            fieldHtml += '</select>';
            fieldHtml += '</span>';
            fieldHtml += '</p>';

            $cityField.after(fieldHtml);
        },

        /**
         * Al cambiar la comuna, guardar en sesión y actualizar checkout.
         */
        onComunaChange: function (e) {
            var comunaCode = $(e.target).val();
            var comunaName = $(e.target).find('option:selected').text();
            var type = $(e.target).attr('id').indexOf('shipping') !== -1 ? 'shipping' : 'billing';

            // Actualizar el campo de ciudad con el nombre de la comuna.
            if (comunaName && comunaCode) {
                $('#' + type + '_city').val(comunaName);
            }

            // Guardar en sesión vía AJAX.
            $.post(wcChilexpress.ajaxUrl, {
                action: 'chilexpress_set_comuna',
                nonce: wcChilexpress.nonce,
                comuna_code: comunaCode,
                comuna_name: comunaName
            });

            // Forzar recalcular envío.
            $(document.body).trigger('update_checkout');
        },

        /**
         * Al actualizar el checkout, asegurar que el selector esté presente.
         */
        onUpdatedCheckout: function () {
            this.initComunaSelector();
        }
    };

    $(document).ready(function () {
        ChilexpressCheckout.init();
    });

    // AJAX para guardar comuna en sesión.
    // Este handler se registra en el backend.

})(jQuery);
