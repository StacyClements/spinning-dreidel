/* Spinning Dreidel: tiny, dependency-free. Click to spin, × to hide for this visit. */
(function () {
	'use strict';
	var KEY = 'spdrHidden';
	var L = window.spdrL10n || {};
	var names = ['nun', 'gimel', 'hei', 'shin'];
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function hiddenThisVisit() {
		try { return window.sessionStorage.getItem(KEY) === '1'; } catch (e) { return false; }
	}

	Array.prototype.forEach.call(document.querySelectorAll('.spdr'), function (el) {
		if (el.hasAttribute('data-spdr-closable') && hiddenThisVisit()) {
			el.classList.add('is-hidden');
			return;
		}
		var close = el.querySelector('.spdr__close');
		if (close) {
			close.addEventListener('click', function () {
				el.classList.add('is-hidden');
				try { window.sessionStorage.setItem(KEY, '1'); } catch (e) {}
			});
		}
		var btn = el.querySelector('.spdr__btn');
		var out = el.querySelector('.spdr__result');
		if (!btn || !out) { return; }
		var timer = 0;
		btn.addEventListener('click', function () {
			clearTimeout(timer);
			var pick = Math.floor(Math.random() * 4);
			el.classList.remove('is-landed');
			out.textContent = '';
			function land() {
				el.style.setProperty('--land', (-90 * pick) + 'deg');
				el.classList.remove('is-fast');
				el.classList.add('is-landed');
				out.textContent = L[names[pick]] || '';
				timer = setTimeout(function () {
					el.classList.remove('is-landed');
					out.textContent = '';
				}, 5000);
			}
			if (reduce) { land(); return; }
			el.classList.add('is-fast');
			timer = setTimeout(land, 1400);
		});
	});
}());
