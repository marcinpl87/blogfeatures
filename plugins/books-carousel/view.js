(function () {
	'use strict';

	// Every carousel finds its track and buttons inside its own wrapper,
	// so several blocks on one page never share state.
	function init(root) {
		if (root.dataset.bfBooksReady) {
			return;
		}
		root.dataset.bfBooksReady = '1';

		var track = root.querySelector('.bf-books-track');
		var prev = root.querySelector('.bf-books-nav--prev');
		var next = root.querySelector('.bf-books-nav--next');
		if (!track || !prev || !next) {
			return;
		}

		function step() {
			var card = track.querySelector('.bf-books-card');
			if (!card) {
				return track.clientWidth;
			}
			var gap = parseFloat(getComputedStyle(track).columnGap) || 0;
			return card.getBoundingClientRect().width + gap;
		}

		function update() {
			var left = Math.round(track.scrollLeft);
			var max = Math.round(track.scrollWidth - track.clientWidth);
			prev.disabled = left <= 4;
			next.disabled = left >= max - 4;
		}

		prev.addEventListener('click', function () {
			track.scrollBy({ left: -step(), behavior: 'smooth' });
		});
		next.addEventListener('click', function () {
			track.scrollBy({ left: step(), behavior: 'smooth' });
		});

		track.addEventListener('scroll', update, { passive: true });
		if ('ResizeObserver' in window) {
			new ResizeObserver(update).observe(track);
		} else {
			window.addEventListener('resize', update);
		}
		track.querySelectorAll('img').forEach(function (img) {
			if (!img.complete) {
				img.addEventListener('load', update, { once: true });
			}
		});
		update();
	}

	function start() {
		document.querySelectorAll('.bf-books').forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
