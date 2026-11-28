(function () {
    var form = document.querySelector('form.checkout');
    if (!form) {
        return;
    }
    var started = form.querySelector('input[name="fs_started"]');
    if (started && !started.value) {
        started.value = String(Math.floor(Date.now() / 1000));
    }
})();
