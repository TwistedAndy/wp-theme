Twee.addModule('header', '.header_box', function($, wrapper) {

	var submenus = $('.submenu', wrapper),
		menu = $('.menu', wrapper),
		mobile = window.matchMedia('(max-width: 64rem)'),
		touch = window.matchMedia('(hover: none)');

	mobile.addEventListener('change', function() {
		submenus.removeClass('opened parent');
	});

	$(document).on('pointerdown', function(e) {
		if (!mobile.matches && menu.has(e.target).length === 0) {
			submenus.removeClass('opened');
		}
	});

	$(window).on('beforeunload pagehide', function() {
		togglePanel(false);
	});

	wrapper.on('click', '.menu_btn', function(e) {
		togglePanel('is_menu', true);
		e.preventDefault();
	});

	wrapper.on('click', '.search_btn', function(e) {
		togglePanel('is_search', true);
		e.preventDefault();
	});

	wrapper.nextAll('section').first().find('.fixed').attr('id', 'contents');

	wrapper.on('click', function(e) {
		if (e.target === this) {
			togglePanel(false);
		}
	});

	submenus.each(function() {

		var submenu = $(this),
			list = $('> ul', submenu),
			link = $('> a', submenu),
			back = $('> .back', list);

		link.click(function(e) {
			if (mobile.matches) {
				e.preventDefault();
			}
		});

		if (back.length === 0) {
			back = $('<li class="back">' + link.text() + '</li>');
			list.prepend(back);
		}

		submenu.click(function(e) {

			var opened = submenu.hasClass('opened');

			submenus.removeClass('opened parent');

			if (mobile.matches) {
				submenu.addClass('opened').parents('.submenu').addClass('opened parent');
				submenus.find('.sub-menu').scrollTop(0);
			} else if (touch.matches && !opened && $(e.target).closest('a').is(link)) {
				submenu.addClass('opened').parents('.submenu').addClass('opened');
				e.preventDefault();
			}

			e.stopPropagation();

		});

		back.click(function(e) {
			submenu.removeClass('opened').parents('.submenu').removeClass('parent');
			e.stopPropagation();
		});

	});

	function togglePanel(toggleClass, lock) {

		var classes = ['is_search', 'is_cart', 'is_search', 'is_menu'].filter(function(value) {
			return value !== toggleClass;
		});

		wrapper.removeClass(classes.join(' '));

		if (!toggleClass || wrapper.hasClass(toggleClass)) {

			wrapper.removeClass(toggleClass);

			if (toggleClass === 'is_search') {
				$('[name="s"]', wrapper).blur();
			}

			Twee.unlockScroll();

		} else {

			wrapper.addClass(toggleClass);

			if (toggleClass === 'is_search') {
				$('[name="s"]', wrapper).focus();
			}

			if (lock) {
				Twee.lockScroll();
			}

		}

	}

});