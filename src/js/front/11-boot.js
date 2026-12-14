	// Buttons that stay at the top: a block around them with “overflow: hidden”
	// (page builders' rows, e.g. WPBakery in WoodMart) stops that. “clip”
	// cuts off the same, without stopping it. One that scrolls itself: left so.
	function freeSticky(el) {
		for (var a = el.parentElement; a && a !== document.body && a !== document.documentElement; a = a.parentElement) {
			var cs = getComputedStyle(a);
			if (/auto|scroll/.test(cs.overflowX + cs.overflowY)) { return; }
			if (cs.overflowX === 'hidden') { a.style.overflowX = 'clip'; }
			if (cs.overflowY === 'hidden') { a.style.overflowY = 'clip'; }
		}
	}

	// [cmm_menus] as tabs in a block of its own (page builders: WPBakery, Elementor): “sticky” holds only inside
	// the block around them, which ends with them. Then a copy of them stays at the top instead (setupCompact()).
	function tabsToCopy(part) {
		var boxes = groupBoxes(part);
		var last = boxes[boxes.length - 1];
		// With a look of its own at the top (Block → fixed): always the copy, so the page does not move when it changes.
		if (!last || (part.parentElement.contains(last) && !$('.has-tabsfix', part))) { return; }
		part.classList.remove('cmm-part--sticky');
		part.classList.add('cmm-part--sticktabs');
	}

	// The bar staying at the top (the search, the tabs): solid only while it is there and the page scrolls under it
	// (is-pinned); in its own place it is as the page (no band of another colour). A mark of 1 px just before it
	// shows where its own place is.
	function pinWatch(bar) {
		var mark = document.createElement('span');
		mark.setAttribute('aria-hidden', 'true');
		mark.style.cssText = 'display:block;height:0;margin:0;padding:0;visibility:hidden';
		bar.parentNode.insertBefore(mark, bar);
		var busy = false;
		function check() {
			busy = false;
			var cs = getComputedStyle(bar);
			var pinned = cs.position === 'sticky' && mark.getBoundingClientRect().top < (parseFloat(cs.top) || 0) - 0.5;
			bar.classList.toggle('is-pinned', pinned);
		}
		function later() { if (!busy) { busy = true; window.requestAnimationFrame(check); } }
		window.addEventListener('scroll', later, { passive: true });
		window.addEventListener('resize', later);
		check();
	}

	function boot() {
		$$('.cmm-part--menus.cmm-part--sticky').forEach(tabsToCopy);
		$$('.cmm-part--sticky').forEach(freeSticky);
		$$('.cmm-tools, .cmm.cmm-part--sticky').forEach(pinWatch);
		$$('.cmm-multi').forEach(setupMulti);
		$$('.cmm[data-menu]').forEach(init);
		$$('.cmm-cattiles').forEach(setupCompact);
		// The menu pictures staying at the top (Choosing a menu → Behaviour): a small copy of them too.
		$$('.cmm-part--sticktiles .cmm-nav--menus.cmm-menutiles, .cmm-part--sticktabs .cmm-nav--menus, .cmm-menustick .cmm-nav--menus').forEach(setupCompact);
		$$('.cmm-nav--menus').forEach(setupJumpSpy);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
