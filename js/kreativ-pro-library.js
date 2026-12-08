(() => {
  const sample = document.querySelector('#kpl-sample');
  const style = document.querySelector('#kpl-style');
  const size = document.querySelector('#kpl-size');
  const output = document.querySelector('#kpl-size-output');
  const featureToggles = Array.from(document.querySelectorAll('.kpl-feature-toggle'));
  if (!sample || !style || !size || !output) return;
  if (!sample.disabled && typeof kreativProLibrary !== 'undefined') {
    const fonts = [['regular', '400', 'normal'], ['bold', '700', 'normal'], ['italic', '400', 'italic']];
    fonts.forEach(([name, weight, fontStyle]) => {
      const face = new FontFace('AndreiProPrivate', `url(${JSON.stringify(kreativProLibrary.fonts[name])})`, {weight, style: fontStyle});
      document.fonts.add(face);
    });
  }
  function update() {
    [sample, ...document.querySelectorAll('.kpl-font-preview')].forEach(element => {
      element.style.fontWeight = style.value === 'bold' ? '700' : '400';
      element.style.fontStyle = style.value === 'italic' ? 'italic' : 'normal';
    });
    sample.style.fontSize = `${size.value}px`;
    sample.style.fontFeatureSettings = featureToggles.map(input => `'${input.value}' ${input.checked ? 1 : 0}`).join(', ');
    output.value = `${size.value} px`;
  }
  style.addEventListener('change', update);
  size.addEventListener('input', update);
  featureToggles.forEach(input => input.addEventListener('change', update));
  update();
})();

(() => {
  document.querySelectorAll('[data-original-font]').forEach(card => {
    const select = card.querySelector('.kpl-original-style');
    const preview = card.querySelector('.kpl-original-preview');
    if (!select || !preview || !window.FontFace) return;
    const loaded = new Map();
    async function updateFont() {
      const option = select.selectedOptions[0];
      if (!option || !option.dataset.fontUrl) return;
      const name = `KreativOriginal-${card.dataset.originalFont}-${option.value}`;
      try {
        if (!loaded.has(name)) {
          const face = new FontFace(name, `url(${JSON.stringify(option.dataset.fontUrl)})`);
          loaded.set(name, face.load().then(font => { document.fonts.add(font); return font; }));
        }
        await loaded.get(name);
        if (select.value === option.value) preview.style.fontFamily = `"${name}", sans-serif`;
      } catch (_) {
        loaded.delete(name);
        preview.setAttribute('aria-label', 'Font preview unavailable');
      }
    }
    select.addEventListener('change', updateFont);
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) { observer.disconnect(); updateFont(); }
      }, {rootMargin: '300px'});
      observer.observe(card);
    } else { updateFont(); }
  });
})();
