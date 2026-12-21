document.querySelectorAll('[data-payment-checkout]').forEach((form) => {
  const options = form.querySelector('[data-demo-options]');
  if (!options) return;
  const update = () => {
    const demo = form.querySelector('[name="provider"]:checked')?.value === 'demo';
    options.hidden = !demo;
    options.querySelectorAll('input, select').forEach((field) => { field.disabled = !demo; });
  };
  form.querySelectorAll('[name="provider"]').forEach((field) => field.addEventListener('change', update));
  update();
});

document.querySelectorAll('.row-actions').forEach((menu) => {
  const summary = menu.querySelector(':scope > summary');
  const items = menu.querySelector(':scope > .row-actions__items');
  if (!summary || !items || !items.animate) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let motion = null;
  let closing = false;
  summary.addEventListener('click', (event) => {
    if (reducedMotion.matches) {
      motion?.cancel();
      if (closing) menu.open = false;
      closing = false;
      return;
    }
    event.preventDefault();
    const shouldClose = menu.open && !closing;
    motion?.cancel();
    closing = shouldClose;
    if (!shouldClose) menu.open = true;

    const current = items.animate(
      shouldClose
        ? [{ opacity: 1, transform: 'translateY(0)' }, { opacity: 0, transform: 'translateY(-4px)' }]
        : [{ opacity: 0, transform: 'translateY(-4px)' }, { opacity: 1, transform: 'translateY(0)' }],
      { duration: 160, easing: 'cubic-bezier(.2,.7,.3,1)' },
    );
    motion = current;
    current.finished.then(() => {
      if (motion !== current) return;
      if (shouldClose) menu.open = false;
      closing = false;
      motion = null;
    }).catch(() => {});
  });
});
