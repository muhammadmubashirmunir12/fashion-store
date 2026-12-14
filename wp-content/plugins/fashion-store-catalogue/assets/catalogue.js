(function () {
	'use strict';

	var settings = window.fsCatalogue || {};
	var text = settings.i18n || {};
	var storageKey = 'fsCatalogueWishlist';

	function cssEscape(value) {
		if (window.CSS && window.CSS.escape) {
			return window.CSS.escape(value);
		}
		return String(value).replace(/"/g, '\\"');
	}

	function syncGroup(group) {
		var select = group.parentNode ? group.parentNode.querySelector('select') : null;
		if (!select) {
			return;
		}
		Array.prototype.forEach.call(group.querySelectorAll('.fs-catalogue-swatch'), function (button) {
			var value = button.getAttribute('data-value');
			var option = select.querySelector('option[value="' + cssEscape(value) + '"]');
			button.disabled = !option || option.disabled;
			button.setAttribute('aria-pressed', select.value === value ? 'true' : 'false');
		});
	}

	function syncAll(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('.fs-catalogue-swatches'), syncGroup);
	}

	function isHttpUrl(value) {
		return typeof value === 'string' && /^https?:\/\//i.test(value);
	}

	function isAddToCartUrl(value) {
		if (typeof value !== 'string' || value === '' || /[\s\\]/.test(value)) {
			return false;
		}
		if (value.slice(0, 2) === '//' || /^[a-z][a-z0-9+.-]*:/i.test(value) && !/^https?:/i.test(value)) {
			return false;
		}
		var parsed;
		try {
			parsed = new URL(value, window.location.href);
		} catch (error) {
			return false;
		}
		if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
			return false;
		}
		if (parsed.origin !== window.location.origin || parsed.username || parsed.password) {
			return false;
		}
		var id = parsed.searchParams.get('add-to-cart');
		return !!id && /^[1-9][0-9]*$/.test(id);
	}

	function galleryHasRealImage(gallery) {
		if (!gallery) {
			return false;
		}
		var media = gallery.querySelector('img[data-large_image], video[data-large_image]');
		if (!media) {
			return false;
		}
		var src = media.getAttribute('data-large_image') || media.getAttribute('src') || '';
		return src !== '' && !/woocommerce-placeholder/i.test(src);
	}

	function syncGalleryControl(gallery) {
		if (!gallery || !gallery.classList) {
			return;
		}
		var real = galleryHasRealImage(gallery);
		var triggers = gallery.querySelectorAll('.woocommerce-product-gallery__trigger');
		if (real) {
			gallery.classList.remove('fs-catalogue-gallery-placeholder');
			Array.prototype.forEach.call(triggers, function (trigger) {
				trigger.hidden = false;
				trigger.removeAttribute('aria-hidden');
			});
			return;
		}
		gallery.classList.add('fs-catalogue-gallery-placeholder');
		Array.prototype.forEach.call(triggers, function (trigger) {
			trigger.hidden = true;
			trigger.setAttribute('aria-hidden', 'true');
		});
	}

	function syncGalleries(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll('.woocommerce-product-gallery'), syncGalleryControl);
	}

	function isSafeItem(item) {
		if (!item || typeof item !== 'object') {
			return false;
		}
		var id = Number(item.id);
		if (!id || id < 1) {
			return false;
		}
		if (!isHttpUrl(item.url)) {
			return false;
		}
		if (item.image && !isHttpUrl(item.image)) {
			return false;
		}
		return true;
	}

	function readWishlist() {
		try {
			var parsed = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
			if (!Array.isArray(parsed)) {
				return [];
			}
			return parsed.filter(isSafeItem).slice(0, 50);
		} catch (error) {
			return [];
		}
	}

	function writeWishlist(items) {
		try {
			window.localStorage.setItem(storageKey, JSON.stringify(items.slice(0, 50)));
			return true;
		} catch (error) {
			return false;
		}
	}

	function wishlistIds() {
		return readWishlist().map(function (item) {
			return String(item.id);
		});
	}

	function paintWishlistButtons() {
		var saved = wishlistIds();
		Array.prototype.forEach.call(document.querySelectorAll('.fs-catalogue-wishlist-toggle'), function (button) {
			var on = saved.indexOf(String(button.getAttribute('data-product-id'))) !== -1;
			button.setAttribute('aria-pressed', on ? 'true' : 'false');
			button.textContent = on ? (text.saved || 'Saved') : (text.save || 'Save');
		});
	}

	function renderWishlist() {
		var list = document.querySelector('[data-fs-wishlist-items]');
		if (!list) {
			return;
		}
		var empty = document.querySelector('[data-fs-wishlist-empty]');
		var items = readWishlist();
		list.textContent = '';
		if (empty) {
			empty.hidden = items.length > 0;
		}
		items.forEach(function (item) {
			var row = document.createElement('li');
			if (item.image) {
				var image = document.createElement('img');
				image.src = item.image;
				image.alt = '';
				row.appendChild(image);
			}
			var link = document.createElement('a');
			link.href = item.url;
			link.textContent = item.name ? String(item.name) : (text.view || 'View product');
			row.appendChild(link);
			var remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'button';
			remove.textContent = text.remove || 'Remove';
			remove.addEventListener('click', function () {
				writeWishlist(readWishlist().filter(function (saved) {
					return String(saved.id) !== String(item.id);
				}));
				paintWishlistButtons();
				renderWishlist();
			});
			row.appendChild(remove);
			list.appendChild(row);
		});
	}

	function toggleWishlist(button) {
		var id = Number(button.getAttribute('data-product-id'));
		var url = button.getAttribute('data-url') || '';
		if (!id || !isHttpUrl(url)) {
			return;
		}
		var items = readWishlist().filter(function (item) {
			return String(item.id) !== String(id);
		});
		var already = wishlistIds().indexOf(String(id)) !== -1;
		if (!already) {
			var image = button.getAttribute('data-image') || '';
			items.unshift({
				id: id,
				name: button.getAttribute('data-name') || '',
				url: url,
				image: isHttpUrl(image) ? image : ''
			});
		}
		writeWishlist(items);
		paintWishlistButtons();
		renderWishlist();
	}

	function ensureDialog() {
		var dialog = document.querySelector('.fs-catalogue-preview');
		if (dialog) {
			return dialog;
		}
		dialog = document.createElement('dialog');
		dialog.className = 'fs-catalogue-preview';
		dialog.setAttribute('aria-labelledby', 'fs-catalogue-preview-title');
		dialog.addEventListener('click', function (event) {
			if (event.target === dialog) {
				dialog.close();
			}
		});
		document.body.appendChild(dialog);
		return dialog;
	}

	function field(tag, className, value) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (value) {
			node.textContent = value;
		}
		return node;
	}

	function openPreview(productId) {
		var dialog = ensureDialog();
		dialog.textContent = '';
		dialog.appendChild(field('p', '', text.loading || 'Loading product'));
		dialog.showModal();

		var url = new URL(settings.ajaxUrl, window.location.href);
		url.searchParams.set('action', settings.previewAction || 'fs_catalogue_preview');
		url.searchParams.set('product_id', String(productId));

		window.fetch(url.toString(), { credentials: 'same-origin' })
			.then(function (response) {
				return response.json();
			})
			.then(function (payload) {
				if (!payload || !payload.success || !payload.data) {
					throw new Error('unavailable');
				}
				paintPreview(dialog, payload.data);
			})
			.catch(function () {
				dialog.textContent = '';
				dialog.appendChild(field('p', '', text.unavailable || 'That product is not available.'));
				dialog.appendChild(closeButton(dialog));
			});
	}

	function closeButton(dialog) {
		var button = field('button', 'button', text.close || 'Close');
		button.type = 'button';
		button.addEventListener('click', function () {
			dialog.close();
		});
		return button;
	}

	function paintPreview(dialog, data) {
		dialog.textContent = '';
		var title = field('h2', '', data.name || '');
		title.id = 'fs-catalogue-preview-title';
		dialog.appendChild(title);

		if (data.onSale) {
			dialog.appendChild(field('span', 'fs-catalogue-badge', text.sale || 'Sale'));
		}
		if (data.stock) {
			dialog.appendChild(field('p', '', data.stock));
		}

		var images = Array.isArray(data.images) ? data.images.filter(isHttpUrl) : [];
		var figure = document.createElement('figure');
		figure.className = 'fs-catalogue-preview-figure';
		var image = document.createElement('img');
		image.alt = data.name ? String(data.name) : '';
		if (images.length) {
			image.src = images[0];
			figure.appendChild(image);
			dialog.appendChild(figure);
			var larger = field('button', 'button', text.larger || 'Larger image');
			larger.type = 'button';
			larger.addEventListener('click', function () {
				var zoomed = figure.classList.toggle('is-zoomed');
				larger.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
			});
			dialog.appendChild(larger);
		}

		if (images.length > 1) {
			var thumbs = document.createElement('ul');
			thumbs.className = 'fs-catalogue-preview-thumbs';
			images.forEach(function (src, index) {
				var item = document.createElement('li');
				var thumb = field('button', 'button', String(index + 1));
				thumb.type = 'button';
				thumb.addEventListener('click', function () {
					image.src = src;
					figure.classList.remove('is-zoomed');
				});
				item.appendChild(thumb);
				thumbs.appendChild(item);
			});
			dialog.appendChild(thumbs);
		}

		var priceNode = data.price ? field('p', 'fs-catalogue-preview-price', data.price) : null;
		if (priceNode) {
			dialog.appendChild(priceNode);
		}
		if (data.excerpt) {
			dialog.appendChild(field('p', '', data.excerpt));
		}

		if (data.type === 'variable') {
			paintVariationCart(dialog, data, priceNode);
		} else if (isAddToCartUrl(data.addToCartUrl)) {
			dialog.appendChild(addToCartLink(data.addToCartUrl));
		}

		if (isHttpUrl(data.permalink)) {
			var view = document.createElement('a');
			view.href = data.permalink;
			view.textContent = text.view || 'View product';
			dialog.appendChild(view);
		}
		dialog.appendChild(closeButton(dialog));
	}

	function addToCartLink(url) {
		var cart = document.createElement('a');
		cart.className = 'button';
		cart.href = url;
		cart.textContent = text.addToCart || 'Add to cart';
		return cart;
	}

	function paintVariationCart(dialog, data, priceNode) {
		var variations = Array.isArray(data.variations) ? data.variations : [];
		var note = field('p', 'fs-catalogue-preview-note', text.choose || 'Choose an in-stock option.');
		var cartSlot = document.createElement('span');
		if (!variations.length) {
			dialog.appendChild(note);
			return;
		}

		var fields = [];
		variations.forEach(function (variation) {
			if (!variation || !Array.isArray(variation.attributes)) {
				return;
			}
			variation.attributes.forEach(function (attribute) {
				if (!attribute || !attribute.key) {
					return;
				}
				var fieldIndex = -1;
				fields.forEach(function (existing, index) {
					if (existing.key === attribute.key) {
						fieldIndex = index;
					}
				});
				if (fieldIndex < 0) {
					fields.push({ key: attribute.key, label: attribute.label || attribute.key, options: [] });
					fieldIndex = fields.length - 1;
				}
				var known = false;
				fields[fieldIndex].options.forEach(function (option) {
					if (option.slug === attribute.slug) {
						known = true;
					}
				});
				if (!known && attribute.slug) {
					fields[fieldIndex].options.push({ slug: attribute.slug, value: attribute.value || attribute.slug });
				}
			});
		});

		var selects = [];
		fields.forEach(function (attribute) {
			var label = document.createElement('label');
			label.className = 'fs-catalogue-preview-choice';
			label.appendChild(document.createTextNode(attribute.label));
			var select = document.createElement('select');
			var empty = document.createElement('option');
			empty.value = '';
			empty.textContent = text.choose || 'Choose an in-stock option.';
			select.appendChild(empty);
			attribute.options.forEach(function (option) {
				var node = document.createElement('option');
				node.value = option.slug;
				node.textContent = option.value;
				select.appendChild(node);
			});
			select.addEventListener('change', syncChoice);
			label.appendChild(select);
			dialog.appendChild(label);
			selects.push({ key: attribute.key, select: select });
		});
		dialog.appendChild(note);
		dialog.appendChild(cartSlot);

		function syncChoice() {
			var selected = {};
			var complete = true;
			selects.forEach(function (entry) {
				selected[entry.key] = entry.select.value;
				if (!entry.select.value) {
					complete = false;
				}
			});
			cartSlot.textContent = '';
			if (!complete) {
				note.textContent = text.choose || 'Choose an in-stock option.';
				return;
			}
			var match = null;
			variations.forEach(function (variation) {
				if (match || !variation || !Array.isArray(variation.attributes)) {
					return;
				}
				var fits = fields.every(function (attribute) {
					return variation.attributes.some(function (item) {
						return item.key === attribute.key && item.slug === selected[attribute.key];
					});
				});
				if (fits) {
					match = variation;
				}
			});
			if (!match) {
				note.textContent = text.unavailable || 'That product is not available.';
				return;
			}
			if (priceNode && match.price) {
				priceNode.textContent = match.price;
			}
			if (!match.inStock || !isAddToCartUrl(match.addToCartUrl)) {
				note.textContent = text.outOfStock || 'Out of stock';
				return;
			}
			note.textContent = '';
			cartSlot.appendChild(addToCartLink(match.addToCartUrl));
		}
	}

	document.addEventListener('click', function (event) {
		var opener = event.target.closest ? event.target.closest('.woocommerce-product-gallery__trigger, .woocommerce-product-gallery__image a') : null;
		if (!opener) {
			return;
		}
		var gallery = opener.closest('.woocommerce-product-gallery');
		if (gallery && !galleryHasRealImage(gallery)) {
			event.preventDefault();
			event.stopPropagation();
		}
	}, true);

	document.addEventListener('click', function (event) {
		var swatch = event.target.closest ? event.target.closest('.fs-catalogue-swatch') : null;
		if (swatch && !swatch.disabled) {
			var group = swatch.closest('.fs-catalogue-swatches');
			var select = group && group.parentNode ? group.parentNode.querySelector('select') : null;
			if (select) {
				select.value = swatch.getAttribute('data-value');
				if (window.jQuery) {
					window.jQuery(select).trigger('change');
				} else {
					select.dispatchEvent(new Event('change', { bubbles: true }));
				}
				syncGroup(group);
			}
		}

		var save = event.target.closest ? event.target.closest('.fs-catalogue-wishlist-toggle') : null;
		if (save) {
			event.preventDefault();
			toggleWishlist(save);
		}

		var preview = event.target.closest ? event.target.closest('.fs-catalogue-preview-open') : null;
		if (preview) {
			event.preventDefault();
			openPreview(preview.getAttribute('data-product-id'));
		}

		var guide = event.target.closest ? event.target.closest('.fs-catalogue-guide-link a') : null;
		if (guide) {
			var tab = document.querySelector('#tab-title-fs_catalogue_guides a');
			if (tab) {
				event.preventDefault();
				tab.click();
			}
		}
	});

	document.addEventListener('change', function (event) {
		if (!event.target.matches || !event.target.matches('.variations select')) {
			return;
		}
		var group = event.target.parentNode ? event.target.parentNode.querySelector('.fs-catalogue-swatches') : null;
		if (group) {
			syncGroup(group);
		}
	});

	document.addEventListener('DOMContentLoaded', function () {
		syncAll(document);
		paintWishlistButtons();
		renderWishlist();
		syncGalleries(document);
	});

	if (window.jQuery) {
		window.jQuery(document.body).on('woocommerce_update_variation_values reset_data found_variation woocommerce_gallery_reset_slide_position', function () {
			syncAll(document);
			syncGalleries(document);
		});
		window.jQuery(document.body).on('wc-product-gallery-after-init', function (event, gallery) {
			var node = gallery && gallery.jquery ? gallery.get(0) : gallery;
			syncGalleryControl(node || event.target);
		});
	}
}());
