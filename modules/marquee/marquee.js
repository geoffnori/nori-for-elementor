/*! Nori: Marquee. Clones the content of .custom-marquee-np for a gap-free loop.
    Clones get aria-hidden and lose their ids, so screen readers and crawlers see each item once. */
(function (w, d) {
	'use strict';
	var N = w.NoriFE;
	if (!N) { return; }

	var opts = N.settings('marquee', { direction: 'left', pauseOnHover: true, pauseButton: true, pauseLabel: 'Pause scrolling', playLabel: 'Play scrolling' });
	var FOCUSABLE = 'a, button, input, select, textarea, [tabindex]';

	function copy(track) {
		var clone = track.cloneNode(true);
		clone.setAttribute('aria-hidden', 'true');
		clone.removeAttribute('id');
		var withIds = clone.querySelectorAll('[id]');
		for (var j = 0; j < withIds.length; j++) { withIds[j].removeAttribute('id'); }
		var focusables = clone.querySelectorAll(FOCUSABLE);
		for (var k = 0; k < focusables.length; k++) { focusables[k].setAttribute('tabindex', '-1'); }
		return clone;
	}

	/** A copy added later starts its animation later: move it to where the other ones are. */
	function inStep(track, clone) {
		var a = track.getAnimations ? track.getAnimations()[0] : null;
		var b = clone.getAnimations ? clone.getAnimations()[0] : null;
		if (!a || !b) { return; }
		if (a.startTime !== null) { b.startTime = a.startTime; } else { b.currentTime = a.currentTime; }
	}

	/** Two copies fill the row when the items are wide. A few small logos on a wide screen need more, or the
	    row runs empty at the end of each loop. */
	function fill(marquee, track, copies) {
		var one = track.offsetWidth, room = marquee.clientWidth;
		marquee.classList.toggle('nori-marquee-wide', one > room);
		// Hidden (a closed tab or popup), or its images haven't loaded. With reduced motion the row stands still.
		if (!one || !room || N.reducedMotion()) { return; }
		var need = Math.min(40, Math.ceil(room / one)), added = [];
		while (copies.length + added.length < need) { added.push(copy(track)); }
		if (!added.length) { return; }
		var last = copies[copies.length - 1];
		added.forEach(function (c) { marquee.insertBefore(c, last.nextSibling); last = c; });
		if (marquee.clientWidth > room) {
			// This row is as wide as what's in it, so more copies only make it wider: leave it as it was.
			added.forEach(function (c) { c.remove(); });
			return;
		}
		added.forEach(function (c) { inStep(track, c); copies.push(c); });
	}

	function build(marquee) {
		if (marquee.getAttribute('data-nori-marquee') === 'ready') { return; } // Idempotent.

		// Carry the gap set in Elementor over to the loop before zeroing the container's own gap.
		var gap = w.getComputedStyle(marquee).columnGap;
		if (gap && gap !== 'normal' && !marquee.style.getPropertyValue('--marquee-gap')) {
			marquee.style.setProperty('--marquee-gap', gap);
		}

		var track = d.createElement('div');
		track.className = 'nori-marquee-track';
		while (marquee.firstChild) {
			track.appendChild(marquee.firstChild);
		}
		marquee.appendChild(track);

		var copies = [copy(track), copy(track)];
		copies.forEach(function (c) { marquee.appendChild(c); });

		var speed = marquee.getAttribute('data-marquee-speed');
		if (speed && /^\d+(\.\d+)?$/.test(speed)) {
			marquee.style.setProperty('--marquee-speed', speed + 's');
		}

		if (!marquee.hasAttribute('data-marquee-direction') && opts.direction === 'right') {
			marquee.setAttribute('data-marquee-direction', 'right');
		}
		if (!opts.pauseOnHover) { marquee.classList.add('no-hover-pause-np'); }

		if (opts.pauseButton && !N.reducedMotion()) {
			var toggle = d.createElement('button');
			toggle.type = 'button';
			toggle.className = 'nori-marquee-toggle';
			toggle.setAttribute('aria-label', opts.pauseLabel);
			toggle.textContent = '❚❚';
			toggle.addEventListener('click', function () {
				var paused = marquee.classList.toggle('is-paused-np');
				toggle.setAttribute('aria-label', paused ? opts.playLabel : opts.pauseLabel);
				toggle.textContent = paused ? '▶' : '❚❚';
				// The mouse is still over the row after pressing Play: run anyway, until it leaves and comes back.
				marquee.classList.toggle('nori-marquee-play', !paused);
			});
			marquee.addEventListener('mouseenter', function () { marquee.classList.remove('nori-marquee-play'); });
			// A touch screen has no hover: the button shows once someone touches the row, and stays.
			marquee.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') { marquee.classList.add('nori-marquee-touched'); } });
			marquee.appendChild(toggle);
		}

		// Keyboard focus on a link in the row holds it still. Focus on the button doesn't, or Play would do nothing.
		marquee.addEventListener('focusin', function (e) {
			marquee.classList.toggle('nori-marquee-focus', !(e.target.closest && e.target.closest('.nori-marquee-toggle')));
		});
		marquee.addEventListener('focusout', function () { marquee.classList.remove('nori-marquee-focus'); });

		marquee.setAttribute('data-nori-marquee', 'ready');
		marquee.classList.add('nori-marquee-ready');

		function refill() {
			fill(marquee, track, copies);
			// With reduced motion a row that doesn't fit scrolls sideways: without links in it, the keyboard
			// needs the row itself to land on.
			if (N.reducedMotion() && marquee.classList.contains('nori-marquee-wide') && !track.querySelector(FOCUSABLE) && !marquee.hasAttribute('tabindex')) {
				marquee.setAttribute('tabindex', '0');
			}
		}
		refill();
		// Images that load later, web fonts and a wider window change how many copies it takes.
		if (w.ResizeObserver) {
			var ro = new w.ResizeObserver(refill);
			ro.observe(marquee);
			ro.observe(track);
		} else {
			w.addEventListener('load', refill);
			w.addEventListener('resize', refill);
		}
	}

	N.start(function () {
		var list = d.querySelectorAll('.custom-marquee-np');
		for (var i = 0; i < list.length; i++) { build(list[i]); }
	});
})(window, document);
