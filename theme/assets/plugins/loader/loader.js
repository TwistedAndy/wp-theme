Twee.addModule('loader', '[data-loader]', function($, button) {

	var data = button.data('loader'),
		section = button.closest(data.wrapper);

	if (section.closest('.wrapper_box').length > 0) {
		section = section.closest('.wrapper_box');
	}

	var terms = $('[data-term]', section),
		search = $('[name="s"]', section),
		wrapper = section.find('.items'),
		animate = !wrapper.hasClass('carousel'),
		pages = button.is('[data-pages]'),
		request = null;

	var refreshItems = Twee.debounce(function() {
		section.trigger('reset');
	}, 1000);

	data.action = 'loader';
	data.noncer = tw_template.nonce;

	section.on('reset', function() {

		data = button.data('loader');
		data.offset = pages ? data.start : 0;

		button.data('loader', data);
		button.trigger('click');

		if (animate) {
			wrapper.removeAttr('style').css('height', wrapper.height());
		}

	});

	terms.on('click', function(e) {

		var term = $(this),
			list = term.closest('.woocommerce-widget-layered-nav-list');

		if (list.length > 0) {
			term.toggleClass('active').parent().toggleClass('chosen');
		} else {
			term.addClass('active').siblings().removeClass('active');
		}

		refreshItems();

		e.preventDefault();

		return false;

	});

	search.on('input', refreshItems);

	button.on('click', function(e) {

		data = button.data('loader');

		if (pages && e.target !== this) {

			var page = $(e.target).closest('[data-page]', this);

			if (page.length === 0) {
				return;
			}

			data.offset = data.start + page.data('page') * data.number;

		}

		data.terms = [];

		terms.filter('.active').each(function() {
			var term = $(this).data('term');
			if (term > 0) {
				data.terms.push(term);
			}
		});

		if (search.length > 0) {
			data.search = search.val();
		} else {
			data.search = '';
		}

		var previous = request;

		var current = request = $.ajax(tw_template.ajaxurl, {
			type: 'post',
			dataType: 'json',
			data: data,
			beforeSend: function() {
				button.addClass('loading');
				wrapper.addClass('loading');
			}
		}).done(function(response) {

			var heightOld = wrapper.height(),
				heightNew = 0;

			if (animate) {
				wrapper.removeAttr('style');
			}

			if (data.offset === 0 || pages) {
				wrapper.children().remove();
			}

			if (pages) {
				drawPages(response['pages']);
			} else {
				button.addClass('hidden');
			}

			if (response['result']) {

				wrapper.append($(response['result']));

				if (animate) {
					wrapper.removeAttr('style');
					heightNew = wrapper.height();
					wrapper.css('height', heightOld);
				}

				if (!pages && data.number > 0) {
					data.offset = data.offset + data.number;
					button.data('loader', data).toggleClass('hidden', !response['more']);
				}

				Twee.runModules(section);

				if (animate) {
					wrapper.animate({ height: heightNew }, 400, function() {
						wrapper.removeAttr('style');
					});
				}

			} else if (animate) {
				wrapper.removeAttr('style');
			}

		}).always(function() {

			if (current !== request) {
				return;
			}

			button.removeClass('loading');
			wrapper.removeClass('loading');
			section.trigger('loaded');

		});

		if (previous) {
			previous.abort();
		}

	});

	/**
	 * Redraw the page numbers. When one of them had the focus, give it to the
	 * same control in the new numbers, so a keyboard user stays in place
	 */
	function drawPages(html) {

		var control = $(document.activeElement).closest('[data-page]', button[0]),
			focus = $();

		button.html(html || '');

		if (control.length > 0) {

			if (control.hasClass('next') || control.hasClass('prev')) {
				focus = button.find(control.hasClass('next') ? 'button.next' : 'button.prev');
			}

			if (focus.length === 0) {
				focus = button.find('[aria-current]').attr('tabindex', '-1');
			}

			if (focus.length > 0) {
				focus[0].focus({ preventScroll: true });
			}

		}

		if (wrapper.offset().top < $(window).scrollTop()) {
			section[0].scrollIntoView({ behavior: 'smooth' });
		}

	}

});