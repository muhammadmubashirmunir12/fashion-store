(function () {
	var button = document.getElementById('gj-operations-print');
	if (!button) {
		return;
	}
	button.addEventListener('click', function () {
		window.print();
	});
}());
