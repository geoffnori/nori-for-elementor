/*! Nori: Smooth Scroll. Momentum scrolling via Lenis; off for reduced motion and in the editor. */
(function (w, d) {
	'use strict';
	var N = w.NoriFE;
	if (!N) { return; }

	N.start(function () {
		if (N.reducedMotion() || typeof w.Lenis === 'undefined') { return; }
		var opts = N.settings('smooth-scroll', { duration: 0.8, wheelMultiplier: 1, syncTouch: false, anchorOffset: 0 });
		var lenis = new w.Lenis({
			duration: Number(opts.duration) || 0.8,
			easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
			orientation: 'vertical',
			gestureOrientation: 'vertical',
			smoothWheel: true,
			wheelMultiplier: Number(opts.wheelMultiplier) || 1,
			syncTouch: !!opts.syncTouch,
			touchMultiplier: 1.5,
			// A box with its own scrollbar (the open mobile menu, a popup, a long list) scrolls itself.
			prevent: function (node) {
				if (node === d.body || node === d.documentElement || node.scrollHeight <= node.clientHeight + 1) { return false; }
				return /auto|scroll/.test(w.getComputedStyle(node).overflowY);
			}
		});

		function raf(time) {
			lenis.raf(time);
			w.requestAnimationFrame(raf);
		}
		w.requestAnimationFrame(raf);

		function targetOf(hash) {
			var id = hash.slice(1);
			try { id = decodeURIComponent(id); } catch (x) {} // "#50%" isn't valid encoding: use it as written.
			return d.getElementById(id);
		}

		/** Moves keyboard focus to the target, as the browser does for a normal in-page link. */
		function focusOn(target) {
			if (target.tabIndex < 0 && !target.hasAttribute('data-nori-anchor')) {
				// A section or heading isn't a control: let it take focus until focus moves on, without a ring
				// around it.
				var own = target.hasAttribute('tabindex'), outline = target.style.outline;
				if (!own) { target.setAttribute('tabindex', '-1'); }
				target.setAttribute('data-nori-anchor', '');
				target.style.outline = 'none';
				target.addEventListener('blur', function () {
					if (!own) { target.removeAttribute('tabindex'); }
					target.removeAttribute('data-nori-anchor');
					target.style.outline = outline;
				}, { once: true });
			}
			target.focus({ preventScroll: true });
		}

		// In-page anchors go through Lenis so they glide instead of jumping.
		d.addEventListener('click', function (e) {
			var link = e.target.closest && e.target.closest('a[href^="#"]');
			// Leave clicks another script has handled, and clicks that open a new tab, alone.
			if (!link || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (link.target && link.target !== '_self')) { return; }
			var hash = link.getAttribute('href');
			var target = hash.length > 1 ? targetOf(hash) : null;
			if (!target) { return; }
			e.preventDefault();
			// Put the spot in the address, so the Back button and a copied link work as with a normal link.
			if (w.location.hash !== (link.hash || hash)) {
				try { w.history.pushState(null, '', w.location.pathname + w.location.search + hash); } catch (x) {}
			}
			focusOn(target);
			lenis.scrollTo(target, { offset: -(Number(opts.anchorOffset) || 0) });
		});

		N.lenis = lenis;
		w.siteLenis = lenis; // Backwards compatible with the old snippet.
	});
})(window, document);
