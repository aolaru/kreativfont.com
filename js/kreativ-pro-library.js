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
    const details = card.querySelector('.kpl-original-details');
    const panel = card.querySelector('.kpl-original-analysis');
    if (!select || !preview || !details || !panel || !window.FontFace) return;
    const loaded = new Map();
    let analysis = {};
    try { analysis = JSON.parse(details.dataset.analysis); } catch (_) { /* Keep preview usable. */ }
    function make(tag, className, value) {
      const node = document.createElement(tag);
      if (className) node.className = className;
      if (value !== undefined) node.textContent = value;
      return node;
    }
    function renderAnalysis() {
      panel.replaceChildren();
      if (!details.open) return;
      const data = analysis[select.value];
      if (!data) { panel.append(make('p', '', 'Character and feature information is unavailable.')); return; }
      const head = make('h4', '', `Character set · ${data.characters.length}`);
      panel.append(head, make('p', 'kpl-original-note', 'Select a group to browse the mapped characters for this style.'));
      const groups = new Map([['Uppercase', []], ['Lowercase', []], ['Numbers', []], ['Punctuation', []], ['Symbols', []], ['Marks and spaces', []]]);
      data.characters.forEach(item => {
        const cat = item[2];
        const group = cat === 'Lu' ? 'Uppercase' : cat === 'Ll' ? 'Lowercase' : cat[0] === 'N' ? 'Numbers' : cat[0] === 'P' ? 'Punctuation' : cat[0] === 'M' || cat[0] === 'Z' ? 'Marks and spaces' : 'Symbols';
        groups.get(group).push(item);
      });
      groups.forEach((items, title) => {
        if (!items.length) return;
        const group = make('details', 'kpl-original-group');
        group.append(make('summary', '', `${title} · ${items.length}`));
        const grid = make('div', 'kpl-original-characters');
        items.forEach(([code, name, category]) => {
          const codepoint = `U+${code.toString(16).toUpperCase().padStart(4, '0')}`;
          const cell = make('div', 'kpl-original-character');
          cell.title = `${codepoint} ${name}`;
          cell.setAttribute('aria-label', `${name}, ${codepoint}`);
          const glyph = make('span', 'kpl-original-glyph', category[0] === 'Z' ? 'SPACE' : `${category[0] === 'M' ? '◌' : ''}${String.fromCodePoint(code)}`);
          glyph.setAttribute('aria-hidden', 'true');
          const label = make('small', '', codepoint); label.setAttribute('aria-hidden', 'true');
          cell.append(glyph, label); grid.append(cell);
        });
        group.append(grid); panel.append(group);
      });
      panel.append(make('h4', '', 'OpenType features'));
      if (data.kerning.length) {
        panel.append(make('p', 'kpl-original-note', 'Kerning adjusts the spacing of these pairs.'));
        const comparison = make('div', 'kpl-original-comparison');
        [['OFF', '0'], ['ON', '1']].forEach(([label, enabled]) => {
          const box = make('div'); box.append(make('small', '', label));
          const sample = make('p', 'kpl-original-feature-sample', data.kerning.join('  '));
          sample.style.fontFeatureSettings = `"kern" ${enabled}`; box.append(sample); comparison.append(box);
        });
        panel.append(comparison);
        const label = make('label', 'kpl-original-toggle'); const input = make('input');
        input.type = 'checkbox'; input.checked = true; input.addEventListener('change', () => { preview.style.fontFeatureSettings = `"kern" ${input.checked ? 1 : 0}`; });
        label.append(input, document.createTextNode(' Apply kerning to preview')); panel.append(label);
        preview.style.fontFeatureSettings = '"kern" 1';
      } else {
        preview.style.fontFeatureSettings = 'normal';
        panel.append(make('p', 'kpl-original-note', 'No optional feature examples were found for this style.'));
      }
      if (data.automatic.length) panel.append(make('p', 'kpl-original-note', `Automatic layout features: ${data.automatic.join(', ')}.`));
    }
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
        if (select.value === option.value) {
          [preview, ...panel.querySelectorAll('.kpl-original-glyph, .kpl-original-feature-sample')].forEach(el => { el.style.fontFamily = `"${name}", sans-serif`; });
        }
      } catch (_) {
        loaded.delete(name);
        preview.setAttribute('aria-label', 'Font preview unavailable');
      }
    }
    select.addEventListener('change', () => { renderAnalysis(); updateFont(); });
    details.addEventListener('toggle', () => { if (details.open) { renderAnalysis(); updateFont(); } });
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        if (entries.some(entry => entry.isIntersecting)) { observer.disconnect(); updateFont(); }
      }, {rootMargin: '300px'});
      observer.observe(card);
    } else { updateFont(); }
  });
})();
