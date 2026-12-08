$(function () {
    $('#btnElgumainTestWebhook').on('click', function () {
        var $btn = $(this);
        var $out = $('#elgumainTestResult');
        $btn.prop('disabled', true);
        $out.removeClass('text-success text-danger').text('Sending signed test webhook...');

        $.getJSON('ajax.php?module=elgumain&command=test_webhook')
            .done(function (res) {
                if (res && res.status) {
                    $out.addClass('text-success').text(res.message || 'Webhook OK');
                } else {
                    $out.addClass('text-danger').text((res && res.message) ? res.message : 'Webhook failed');
                }
            })
            .fail(function () {
                $out.addClass('text-danger').text('AJAX request to FreePBX failed.');
            })
            .always(function () {
                $btn.prop('disabled', false);
            });
    });
});
