(() => {
  const motion = window.matchMedia('(any-hover: hover) and (prefers-reduced-motion: no-preference)');
  for (const artwork of document.querySelectorAll('.brand-artwork')) {
    const link = artwork.closest('a');
    let frame = 0;
    let x, y;
    function reset() {
      cancelAnimationFrame(frame);
      frame = 0;
      link.classList.remove('is-tilted');
    }
    function paint() {
      frame = 0;
      const box = link.getBoundingClientRect();
      const unit = value => Math.max(0, Math.min(1, value));
      const u = unit((x - box.left) / box.width);
      const v = unit((y - box.top) / box.height);
      link.style.setProperty('--tilt-x', ((0.5 - v) * 18) + 'deg');
      link.style.setProperty('--tilt-y', ((u - 0.5) * 26) + 'deg');
      link.style.setProperty('--shine', (90 - u * 80) + '%');
      link.classList.add('is-tilted');
    }
    function track(event) {
      if (!motion.matches || event.pointerType === 'touch') return;
      x = event.clientX;
      y = event.clientY;
      if (!frame) frame = requestAnimationFrame(paint);
    }
    link.addEventListener('pointerenter', track);
    link.addEventListener('pointermove', track);
    link.addEventListener('pointerleave', reset);
    link.addEventListener('pointercancel', reset);
    motion.addEventListener('change', reset);
    window.addEventListener('blur', reset);
    window.addEventListener('pagehide', reset);
  }
})();
