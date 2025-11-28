// JS: обработка и валидация формы лидов
(function (window, document, $) {
    'use strict';

    $(document).ready(function () {
        var $form = $('#wp-lead-capture-form');
        if (!$form.length) return;

        $form.on('submit', function (e) {
            e.preventDefault();
            $('.wplc-feedback').text('');

            var data = {
                name: $('#wplc-name').val().trim(),
                email: $('#wplc-email').val().trim(),
                phone: $('#wplc-phone').val().trim(),
                message: $('#wplc-message').val().trim(),
                page_url: $('input[name=page_url]').val(),
            };

            // Быстрая проверка полей
            var errors = [];
            if (!data.name) errors.push('name');
            if (!data.email || !/^\S+@\S+\.\S+$/.test(data.email)) errors.push('email');
            if (data.phone && !/^[0-9\+\-\s\(\)]+$/.test(data.phone)) errors.push('phone');

            if (errors.length) {
                $('.wplc-feedback').text('Проверьте поля: ' + errors.join(', '));
                return;
            }

            $('.wplc-submit').prop('disabled', true).text('Sending...');

            $.ajax({
                url: WPLC_Settings.ajax_url,
                method: 'POST',
                contentType: 'application/json',
                headers: {
                    'X-WP-Nonce': WPLC_Settings.nonce
                },
                data: JSON.stringify(data)
            }).done(function (resp) {
                if (resp && resp.success) {
                    $('.wplc-feedback').text('Thank you, your lead has been sent.');
                    $form[0].reset();
                } else {
                    $('.wplc-feedback').text('Failed to send lead.');
                    console.error(resp);
                }
            }).fail(function (xhr) {
                var msg = 'Failed to send lead. ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '');
                $('.wplc-feedback').text(msg);
                console.error(xhr);
            }).always(function () {
                $('.wplc-submit').prop('disabled', false).text('Send');
            });
        });
    });
})(window, document, jQuery);
