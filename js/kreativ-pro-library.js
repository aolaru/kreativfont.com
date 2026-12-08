/** Display Fontconfig's language matches without treating them as a shaping guarantee. */
function kreativLanguageCoverage(target, codes, state) {
  const previous = target.querySelector('.kpl-language-coverage');
  const priorSearch = previous && previous.querySelector('input');
  state = state || (previous ? {open: previous.open, query: priorSearch ? priorSearch.value : ''} : {});
  target.replaceChildren();
  if (!Array.isArray(codes)) { target.textContent = 'Language coverage is unavailable for this style.'; return; }
  const block = document.createElement('details'); block.className = 'kpl-language-coverage'; block.open = Boolean(state.open);
  const summary = document.createElement('summary'); summary.textContent = `Language coverage · ${codes.length} entries`;
  const note = document.createElement('p'); note.className = 'kpl-language-note';
  note.textContent = 'Estimated from Fontconfig’s language character requirements. This checks mapped characters, not shaping or design quality. Languages not listed may still be usable.';
  const searchLabel = document.createElement('label'); searchLabel.textContent = 'Find a language';
  const search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Search by name or code'; search.value = state.query || ''; searchLabel.append(search);
  const list = document.createElement('ul'); list.className = 'kpl-language-list';
  const empty = document.createElement('p'); empty.className = 'kpl-language-note'; empty.hidden = true;
  let names;
  try { names = new Intl.DisplayNames(['en'], {type: 'language'}); } catch (_) { names = null; }
  const entries = codes.map(code => {
    let name = code;
    try { if (names) name = names.of(code) || code; } catch (_) { /* Keep the Fontconfig code. */ }
    return {code, name};
  }).sort((a, b) => a.name.localeCompare(b.name) || a.code.localeCompare(b.code));
  function update() {
    const query = search.value.trim().toLocaleLowerCase(); list.replaceChildren();
    const matching = entries.filter(entry => `${entry.name} ${entry.code}`.toLocaleLowerCase().includes(query));
    matching.forEach(entry => { const item = document.createElement('li'); item.textContent = `${entry.name} (${entry.code})`; list.append(item); });
    empty.hidden = matching.length !== 0; empty.textContent = query ? 'No matching language entries.' : 'No language entries matched this font.';
  }
  search.addEventListener('input', update); update();
  block.append(summary, note, searchLabel, list, empty); target.append(block);
}

/** Build one inspector per character set; copy the selected Unicode character itself. */
function kreativCharacterInspector(scope, mount, glyphClass, onSelect) {
  const inspector = document.createElement('div');
  inspector.className = 'kpl-inspector';
  inspector.hidden = true;
  const visual = document.createElement('span');
  visual.className = `kpl-inspector-glyph ${glyphClass}`;
  visual.setAttribute('aria-hidden', 'true');
  const info = document.createElement('div');
  const code = document.createElement('strong');
  const name = document.createElement('p');
  const manualLabel = document.createElement('label');
  manualLabel.textContent = 'Character to copy';
  const manual = document.createElement('input');
  manual.type = 'text'; manual.readOnly = true;
  manualLabel.append(manual);
  const copy = document.createElement('button');
  copy.type = 'button'; copy.className = 'kpl-inspector-copy'; copy.textContent = 'Copy character';
  const status = document.createElement('span');
  status.className = 'kpl-inspector-status'; status.setAttribute('role', 'status');
  info.append(code, name, manualLabel, copy, status);
  inspector.append(visual, info); mount.append(inspector);
  let selected = null;
  function select(button) {
    const value = Number(button.dataset.codepoint);
    if (!Number.isInteger(value) || value < 0 || value > 0x10ffff) return;
    scope.querySelectorAll('[data-codepoint][aria-pressed="true"]').forEach(el => el.setAttribute('aria-pressed', 'false'));
    button.setAttribute('aria-pressed', 'true');
    const category = button.dataset.category || '';
    selected = String.fromCodePoint(value);
    const invisible = category.startsWith('Z') || category === 'Cc' || category === 'Cf';
    visual.textContent = category.startsWith('Z') ? 'SPACE' : invisible ? 'CONTROL' : `${category.startsWith('M') ? '◌' : ''}${selected}`;
    visual.classList.toggle('kpl-inspector-space', invisible);
    code.textContent = `U+${value.toString(16).toUpperCase().padStart(4, '0')}`;
    name.textContent = button.dataset.name || '';
    manual.value = selected;
    status.textContent = '';
    inspector.hidden = false;
    if (onSelect) onSelect(value, visual);
  }
  scope.addEventListener('click', event => {
    const button = event.target.closest('button[data-codepoint]');
    if (button && scope.contains(button)) {
      select(button);
      inspector.scrollIntoView({block: 'nearest', behavior: 'smooth'});
    }
  });
  copy.addEventListener('click', async () => {
    if (selected === null) return;
    try {
      if (!navigator.clipboard || !navigator.clipboard.writeText) throw new Error('Clipboard unavailable');
      await navigator.clipboard.writeText(selected);
      status.textContent = 'Copied';
    } catch (_) {
      manual.focus(); manual.select();
      status.textContent = 'Press copy to copy the selected character.';
    }
  });
  return {select};
}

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
  const languageBox = document.querySelector('.kpl-andrei-languages');
  let coverage = {};
  try { if (languageBox) coverage = JSON.parse(languageBox.dataset.coverage); } catch (_) { /* Show an unavailable message. */ }
  function updateLanguages() { if (languageBox) kreativLanguageCoverage(languageBox, coverage[style.value]); }
  style.addEventListener('change', updateLanguages);
  updateLanguages();
  const characters = document.querySelector('.kpl-characters');
  const inspectorMount = characters && characters.querySelector('.kpl-character-inspector-mount');
  if (characters && inspectorMount) kreativCharacterInspector(characters, inspectorMount, 'kpl-font-preview', update);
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
    let coverage = {};
    try { coverage = JSON.parse(details.dataset.coverage); } catch (_) { /* Show an unavailable message. */ }
    let selectedCode = null;
    try { analysis = JSON.parse(details.dataset.analysis); } catch (_) { /* Keep preview usable. */ }
    function make(tag, className, value) {
      const node = document.createElement(tag);
      if (className) node.className = className;
      if (value !== undefined) node.textContent = value;
      return node;
    }
    function renderAnalysis() {
      const previousCoverage = panel.querySelector('.kpl-language-coverage');
      const previousSearch = previousCoverage && previousCoverage.querySelector('input');
      const languageState = previousCoverage ? {open: previousCoverage.open, query: previousSearch ? previousSearch.value : ''} : {};
      panel.replaceChildren();
      if (!details.open) return;
      const data = analysis[select.value];
      if (!data) { panel.append(make('p', '', 'Character and feature information is unavailable.')); return; }
      const languageBox = make('div', 'kpl-original-languages');
      kreativLanguageCoverage(languageBox, coverage[select.value], languageState);
      panel.append(languageBox);
      const head = make('h4', '', `Character set · ${data.characters.length}`);
      panel.append(head, make('p', 'kpl-original-note', 'Select a group, then choose a character to inspect.'));
      const characterArea = make('div', 'kpl-original-character-area');
      const mount = make('div', 'kpl-character-inspector-mount');
      characterArea.append(mount); panel.append(characterArea);
      const inspector = kreativCharacterInspector(characterArea, mount, 'kpl-original-glyph', (value, visual) => {
        selectedCode = value;
        visual.style.fontFamily = preview.style.fontFamily;
      });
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
          const cell = make('button', 'kpl-original-character');
          cell.type = 'button'; cell.dataset.codepoint = String(code); cell.dataset.name = name; cell.dataset.category = category; cell.setAttribute('aria-pressed', 'false');
          cell.title = `${codepoint} ${name}`;
          cell.setAttribute('aria-label', `${name}, ${codepoint}`);
          const glyph = make('span', 'kpl-original-glyph', category[0] === 'Z' ? 'SPACE' : category === 'Cc' || category === 'Cf' ? 'CONTROL' : `${category[0] === 'M' ? '◌' : ''}${String.fromCodePoint(code)}`);
          if (category[0] === 'Z' || category === 'Cc' || category === 'Cf') glyph.classList.add('kpl-original-invisible');
          glyph.setAttribute('aria-hidden', 'true');
          const label = make('small', '', codepoint); label.setAttribute('aria-hidden', 'true');
          cell.append(glyph, label); grid.append(cell);
        });
        group.append(grid); characterArea.append(group);
      });
      const selectedButton = selectedCode === null ? null : characterArea.querySelector(`button[data-codepoint="${selectedCode}"]`);
      if (selectedButton) inspector.select(selectedButton);
      else selectedCode = null;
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
