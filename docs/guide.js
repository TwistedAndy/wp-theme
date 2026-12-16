(() => {
	'use strict';

	// The copy buttons of the code samples
	document.addEventListener('click', (event) => {
		const copy = event.target.closest('[data-copy]');
		if (copy) {
			navigator.clipboard?.writeText(copy.closest('.code').querySelector('code').textContent).then(() => {
				copy.textContent = 'Copied';
				setTimeout(() => (copy.textContent = 'Copy'), 1500);
			});
		}
	});

	// The table of contents: mark the section in view
	const toc = document.querySelector('.wrapper_box .sidebar'),
		links = new Map([...toc.querySelectorAll('a')].map((link) => [link.hash.slice(1), link])),
		// The menu at the top: a link marks its section and the sections after it, until the next link
		top = [...document.querySelectorAll('.header_box .menu a')],
		parts = new Map(),
		observer = new IntersectionObserver((entries) => {
			entries.forEach((entry) => {
				const link = entry.isIntersecting && links.get(entry.target.id);
				if (!link) {
					return;
				}
				links.forEach((item) => item.parentElement.classList.toggle('active', item === link));
				top.forEach((item) => item.parentElement.classList.toggle('active', item === parts.get(entry.target.id)));
				if (link.offsetTop < toc.scrollTop || link.offsetTop + link.offsetHeight > toc.scrollTop + toc.clientHeight) {
					toc.scrollTo({ top: link.offsetTop - toc.clientHeight / 2, behavior: 'smooth' });
				}
			});
		}, { rootMargin: '-80px 0px -65% 0px' });

	let part = null;
	document.querySelectorAll('.wrapper_box .section').forEach((section) => {
		part = top.find((link) => link.hash === '#' + section.id) || part;
		parts.set(section.id, part);
		observer.observe(section);
	});

	// Prism loads with "defer", after this script
	document.addEventListener('DOMContentLoaded', () => window.Prism?.highlightAll());

})();
