(function () {
	var root = document.querySelector('[data-gj-operations-consent]');
	if (!root) {
		return;
	}

	function write(value, age) {
		var secure = window.location.protocol === 'https:' ? ';Secure' : '';
		document.cookie = 'gj_operations_consent=' + value + ';Path=/;Max-Age=' + age + ';SameSite=Lax' + secure;
		window.location.reload();
	}

	root.addEventListener('click', function (event) {
		var target = event.target;
		if (!target || !target.getAttribute) {
			return;
		}
		var choice = target.getAttribute('data-gj-consent');
		if ('granted' === choice || 'denied' === choice) {
			write(choice, '15552000');
		}
		if ('reset' === choice) {
			write('', '0');
		}
	});
}());
