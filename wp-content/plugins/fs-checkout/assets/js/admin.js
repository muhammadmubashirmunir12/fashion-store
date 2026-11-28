(function () {
    var table = document.getElementById('fs-zones');
    var add = document.getElementById('fs-add-zone');
    if (!table || !add) {
        return;
    }
    var body = table.querySelector('tbody');

    add.addEventListener('click', function (event) {
        event.preventDefault();
        var row = body.querySelector('tr');
        if (!row) {
            return;
        }
        var clone = row.cloneNode(true);
        var fields = clone.querySelectorAll('input');
        Array.prototype.forEach.call(fields, function (field) {
            field.value = '';
        });
        var select = clone.querySelector('select');
        if (select) {
            select.value = 'no';
        }
        body.appendChild(clone);
    });

    table.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-zone]');
        if (!button) {
            return;
        }
        event.preventDefault();
        var rows = body.querySelectorAll('tr');
        if (rows.length === 1) {
            var fields = rows[0].querySelectorAll('input');
            Array.prototype.forEach.call(fields, function (field) {
                field.value = '';
            });
            var select = rows[0].querySelector('select');
            if (select) {
                select.value = 'no';
            }
            return;
        }
        var row = button.closest('tr');
        if (row) {
            row.parentNode.removeChild(row);
        }
    });
})();
