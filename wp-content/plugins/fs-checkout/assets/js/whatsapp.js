(function ($) {
    function clean(value) {
        return String(value || '').replace(/\s+/g, ' ').trim();
    }

    function priceText(html) {
        var tmp = document.createElement('div');
        tmp.innerHTML = html || '';
        var node = tmp.querySelector('ins .woocommerce-Price-amount') || tmp.querySelector('.woocommerce-Price-amount');
        return node ? clean(node.textContent) : '';
    }

    function variationText(form) {
        var parts = [];
        var fields = form.querySelectorAll('[name^="attribute_"]');
        Array.prototype.forEach.call(fields, function (field) {
            if (field.type === 'hidden') {
                return;
            }
            var row = field.closest('tr') || field.closest('.value') || field.parentNode;
            var labelNode = row ? row.querySelector('label, th') : null;
            var label = labelNode ? clean(labelNode.textContent).replace(/\*/g, '') : '';
            var value = '';
            if (field.tagName === 'SELECT') {
                if (!field.value) {
                    return;
                }
                var option = field.options[field.selectedIndex];
                value = option ? clean(option.text) : clean(field.value);
            } else if ((field.type === 'radio' || field.type === 'checkbox') && field.checked) {
                value = clean(field.value);
            } else if (field.value) {
                value = clean(field.value);
            }
            if (!value) {
                return;
            }
            parts.push(label ? label + ': ' + value : value);
        });
        return parts.join(', ');
    }

    function build(link) {
        var number = String(link.getAttribute('data-number') || '').replace(/\D+/g, '');
        if (!number) {
            return;
        }
        var intro = clean(link.getAttribute('data-intro'));
        var name = clean(link.getAttribute('data-name'));
        var variation = clean(link.getAttribute('data-variation'));
        var qty = parseInt(link.getAttribute('data-qty') || '1', 10);
        var price = clean(link.getAttribute('data-price'));
        if (!qty || qty < 1) {
            qty = 1;
        }
        var row = name;
        if (variation) {
            row += ' (' + variation + ')';
        }
        row += ' x ' + qty;
        if (price) {
            row += ' - ' + price;
        }
        var message = intro ? intro + '\n' + row : row;
        link.setAttribute('href', 'https://wa.me/' + number + '?text=' + encodeURIComponent(message));
    }

    $('.fs-wa').each(function () {
        var link = this;
        if (link.getAttribute('data-variable') !== '1') {
            return;
        }
        var form = document.querySelector('form.variations_form');
        if (!form) {
            return;
        }
        var qtyInput = form.querySelector('input.qty');
        var note = link.parentNode.querySelector('.fs-wa-note');

        function syncQty() {
            var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;
            link.setAttribute('data-qty', String(qty > 0 ? qty : 1));
            build(link);
        }

        $(form).on('found_variation', function (event, variation) {
            link.setAttribute('data-variation', variationText(form));
            if (variation && variation.price_html) {
                var exact = priceText(variation.price_html);
                if (exact) {
                    link.setAttribute('data-price', exact);
                }
            }
            syncQty();
            if (note) {
                note.hidden = true;
            }
        });

        $(form).on('reset_data', function () {
            link.setAttribute('data-variation', '');
            link.setAttribute('data-price', link.getAttribute('data-base-price') || '');
            syncQty();
        });

        if (qtyInput) {
            qtyInput.addEventListener('change', syncQty);
            qtyInput.addEventListener('input', syncQty);
        }

        link.addEventListener('click', function (event) {
            var selected = form.querySelector('input.variation_id');
            if (!selected || !selected.value || selected.value === '0') {
                event.preventDefault();
                if (note) {
                    note.hidden = false;
                }
            }
        });
    });
})(jQuery);
