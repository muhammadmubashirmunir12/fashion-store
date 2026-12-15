(function ($) {
    var form = document.querySelector('form.checkout');
    if (!form) {
        return;
    }
    var started = form.querySelector('input[name="fs_started"]');
    if (started && !started.value) {
        started.value = String(Math.floor(Date.now() / 1000));
    }

    function nameProvinceDisplay() {
        var display = form.querySelector('#select2-billing_state-container[role="textbox"]');
        var label = form.querySelector('label[for="billing_state"]');
        if (display && label) {
            label.id = label.id || 'fs-billing-state-label';
            display.setAttribute('aria-labelledby', label.id);
        }
    }

    $(function () {
        nameProvinceDisplay();
        $(document.body).on('country_to_state_changed updated_checkout', nameProvinceDisplay);
    });
})(jQuery);
