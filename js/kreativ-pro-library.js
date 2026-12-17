// Curated examples; other covered languages can still be previewed with custom text.
const kreativLanguageSamples = {
  en: ['The quick brown fox jumps over the lazy dog.', ''],
  ro: ['În fiecare dimineață, soarele strălucește peste oraș.', 'ăâîșțĂÂÎȘȚ'],
  fr: ['Portez ce vieux whisky au juge blond qui fume.', 'àâæçéèêëîïôœùûüÿÀÂÆÇÉÈÊËÎÏÔŒÙÛÜŸ'],
  de: ['Franz jagt im komplett verwahrlosten Taxi quer durch Bayern.', 'äöüßÄÖÜẞ'],
  es: ['El veloz murciélago hindú comía feliz cardillo y kiwi.', 'áéíñóúüÁÉÍÑÓÚÜ'],
  pt: ['À noite, vovô João vê a música e o coração da cidade.', 'áâãàçéêíóôõúüÁÂÃÀÇÉÊÍÓÔÕÚÜ'],
  it: ['La città è bella, perché ogni giorno c’è più luce.', 'àèéìíîòóùúÀÈÉÌÍÎÒÓÙÚ'],
  nl: ['Pa’s wijze lynx bezag vroom het fikse aquaduct.', 'éëïĳÉËÏĲ'],
  pl: ['Pchnąć w tę łódź jeża lub ośm skrzyń fig.', 'ąćęłńóśźżĄĆĘŁŃÓŚŹŻ'],
  cs: ['Příliš žluťoučký kůň úpěl ďábelské ódy.', 'áčďéěíňóřšťúůýžÁČĎÉĚÍŇÓŘŠŤÚŮÝŽ'],
  sk: ['Kŕdeľ ďatľov učí koňa žrať kôru.', 'áäčďéíĺľňóôŕšťúýžÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ'],
  hu: ['Árvíztűrő tükörfúrógép.', 'áéíóöőúüűÁÉÍÓÖŐÚÜŰ'],
  tr: ['Pijamalı hasta yağız şoföre çabucak güvendi.', 'çğıİöşüÇĞIÖŞÜ'],
  da: ['Høj bly gom vandt fræk sexquiz på wc.', 'æøåÆØÅ'],
  nb: ['Vår kjære blåbærøy er vakker i høst.', 'æøåÆØÅ'],
  nn: ['Vår kjære blåbærøy er vakker om hausten.', 'æøåÆØÅ'],
  sv: ['Flygande bäckasiner söka hwila på mjuka tuvor.', 'åäöÅÄÖ'],
  fi: ['Törkylempijävongahdus säväyttää.', 'äöåÄÖÅ'],
  is: ['Kæmi ný öxi hér ykist þjófum nú bæði víl og ádrepa.', 'áðéíóúýþæöÁÐÉÍÓÚÝÞÆÖ'],
  hr: ['Čista voda žubori kroz šumu i polje.', 'čćđšžČĆĐŠŽ'],
  sl: ['Šerif bo za vajo spet kuhal domače žgance.', 'čšžČŠŽ'],
  et: ['Põdur Zagrebi tšellomängija-följetonist Ciqo külmetas kehvas garaažis.', 'šžõäöüŠŽÕÄÖÜ'],
  lt: ['Įlinkdama fechtuotojo špaga blykčioja gręžtuvėlio šviesoje.', 'ąčęėįšųūžĄČĘĖĮŠŲŪŽ'],
  lv: ['Muļķa hipiji mēģina nogaršot svešu jūras zālīti.', 'āčēģīķļņšūžĀČĒĢĪĶĻŅŠŪŽ'],
  ca: ['L’excel·lent música omple la plaça de llum.', 'àçèéíïòóúüÀÇÈÉÍÏÒÓÚÜ'],
  id: ['Pagi yang cerah membawa semangat baru.', ''],
  sw: ['Asubuhi njema, dunia ina mwanga na rangi.', '']
};

/** Display Fontconfig's language matches without treating them as a shaping guarantee. */
function kreativLanguageCoverage(target, codes, state) {
  const previous = target.querySelector('.kpl-language-coverage');
  state = state || kreativLanguageState(previous);
  target.replaceChildren();
  if (!Array.isArray(codes)) { target.textContent = 'Language coverage is unavailable for this style.'; return; }
  const block = document.createElement('details'); block.className = 'kpl-language-coverage'; block.open = Boolean(state.open);
  const summary = document.createElement('summary'); summary.textContent = `Language coverage · ${codes.length} entries`;
  const note = document.createElement('p'); note.className = 'kpl-language-note';
  note.textContent = 'Estimated from Fontconfig’s language character requirements. This checks mapped characters, not shaping or design quality. Languages not listed may still be usable. Select a language to preview it.';
  const searchLabel = document.createElement('label'); searchLabel.textContent = 'Find a language';
  const search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Search by name or code'; search.value = state.query || ''; searchLabel.append(search);
  const list = document.createElement('ul'); list.className = 'kpl-language-list';
  const preview = document.createElement('section'); preview.className = 'kpl-language-preview'; preview.hidden = true;
  const title = document.createElement('h4');
  const hint = document.createElement('p'); hint.className = 'kpl-language-note';
  const textLabel = document.createElement('label'); textLabel.textContent = 'Preview text';
  const input = document.createElement('textarea'); input.rows = 3; input.className = 'kpl-language-text';
  textLabel.append(input);
  const rendered = document.createElement('div'); rendered.className = target.classList.contains('kpl-andrei-languages') ? 'kpl-language-rendered kpl-font-preview' : 'kpl-language-rendered kpl-original-language-sample';
  const key = document.createElement('p'); key.className = 'kpl-language-note';
  preview.append(title, hint, textLabel, rendered, key);
  let selected = codes.includes(state.selected) ? state.selected : null;
  function displayText() {
    const example = kreativLanguageSamples[selected] || kreativLanguageSamples[(selected || '').split('-')[0]];
    const distinctive = new Set(Array.from(example ? example[1] : ''));
    rendered.replaceChildren();
    Array.from(input.value).forEach(char => {
      if (distinctive.has(char)) { const mark = document.createElement('mark'); mark.textContent = char; rendered.append(mark); }
      else rendered.append(document.createTextNode(char));
    });
    key.textContent = distinctive.size ? 'Highlighted characters are distinctive to this language’s sample.' : '';
  }
  function selectLanguage(entry, preserveText) {
    selected = entry.code; preview.hidden = false; preview.dataset.language = entry.code;
    preview.dataset.name = entry.name; title.textContent = `${entry.name} (${entry.code}) preview`;
    const example = kreativLanguageSamples[entry.code] || kreativLanguageSamples[entry.code.split('-')[0]];
    hint.textContent = example ? 'Edit the sample text to explore this style.' : 'No sample sentence is available yet. Enter your own text to preview this language.';
    input.value = preserveText ? state.text : (example ? example[0] : '');
    input.lang = entry.code; rendered.lang = entry.code;
    input.dir = 'auto'; rendered.dir = 'auto';
    const card = target.closest('[data-original-font]');
    const source = target.classList.contains('kpl-andrei-languages') ? document.querySelector('#kpl-sample') : card && card.querySelector('.kpl-original-preview');
    if (source) { rendered.style.fontFamily = source.style.fontFamily; rendered.style.fontWeight = source.style.fontWeight; rendered.style.fontStyle = source.style.fontStyle; }
    displayText();
    list.querySelectorAll('button').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.language === selected)));
  }
  input.addEventListener('input', displayText);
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
    matching.forEach(entry => { const item = document.createElement('li'); const button = document.createElement('button'); button.type = 'button'; button.dataset.language = entry.code; button.textContent = `${entry.name} (${entry.code})`; button.setAttribute('aria-pressed', String(selected === entry.code)); button.addEventListener('click', () => selectLanguage(entry, false)); item.append(button); list.append(item); });
    empty.hidden = matching.length !== 0; empty.textContent = query ? 'No matching language entries.' : 'No language entries matched this font.';
  }
  search.addEventListener('input', update); update();
  if (selected) selectLanguage(entries.find(entry => entry.code === selected), true);
  block.append(summary, note, searchLabel, list, empty, preview); target.append(block);
}

function kreativLanguageState(block) {
  if (!block) return {};
  const search = block.querySelector('input[type="search"]');
  const preview = block.querySelector('.kpl-language-preview');
  const text = block.querySelector('.kpl-language-text');
  return {open: block.open, query: search ? search.value : '', selected: preview && !preview.hidden ? preview.dataset.language : null, text: text ? text.value : ''};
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
    const previewPanel = card.querySelector('.kpl-family-preview');
    const details = card.querySelector('.kpl-original-details');
    const panel = card.querySelector('.kpl-original-analysis');
    if (!select || !preview || !previewPanel || !details || !panel || !window.FontFace) return;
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
      const languageState = kreativLanguageState(previousCoverage);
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
          [preview, ...panel.querySelectorAll('.kpl-original-glyph, .kpl-original-feature-sample, .kpl-original-language-sample')].forEach(el => { el.style.fontFamily = `"${name}", sans-serif`; });
        }
      } catch (_) {
        loaded.delete(name);
        preview.setAttribute('aria-label', 'Font preview unavailable');
      }
    }
    select.addEventListener('change', () => { renderAnalysis(); updateFont(); });
    details.addEventListener('toggle', () => { if (details.open) { renderAnalysis(); updateFont(); } });
    previewPanel.addEventListener('toggle', () => { if (previewPanel.open) updateFont(); });
    if (previewPanel.open) updateFont();
  });

  function openLinkedFamily() {
    const target = document.getElementById(location.hash.slice(1));
    const panel = target?.querySelector(':scope > .kpl-family-preview');
    if (panel) panel.open = true;
  }
  window.addEventListener('hashchange', openLinkedFamily);
  openLinkedFamily();
})();

(() => {
  for (const link of document.querySelectorAll('[data-specimen-family]')) {
    const card = link.closest('[data-original-font]');
    const style = card ? card.querySelector('.kpl-original-style') : document.querySelector('#kpl-style');
    const text = card ? card.querySelector('.kpl-original-preview') : document.querySelector('#kpl-sample');
    if (!style || !text) continue;
    const url = new URL(link.href);
    const update = () => {
      const parameters = new URLSearchParams({layout: 'showcase', font: link.dataset.specimenFamily + '-' + style.value});
      if (text.value.trim() && text.value !== text.defaultValue) parameters.set('text', text.value.slice(0, 500));
      url.hash = parameters.toString();
      link.href = url.href;
    };
    style.addEventListener('change', update);
    text.addEventListener('input', update);
    update();
  }

  const filters = document.querySelector('.kpl-library-filters');
  if (!filters) return;
  const search = document.querySelector('#kpl-family-search');
  const language = document.querySelector('#kpl-family-language');
  const style = document.querySelector('#kpl-family-style');
  const clear = document.querySelector('#kpl-clear-filters');
  const status = document.querySelector('#kpl-library-status');
  const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
  const names = typeof Intl.DisplayNames === 'function' ? new Intl.DisplayNames(['en'], {type: 'language'}) : null;
  const languageName = code => {
    try { return names?.of(code) || code; } catch { return code; }
  };
  const labels = new Map(), codes = new Set();

  const families = [...document.querySelectorAll('[data-original-font], [data-library-featured]')].map(card => {
    const featured = card.hasAttribute('data-library-featured');
    const source = featured ? card : card.querySelector('.kpl-original-details');
    let coverage;
    try { coverage = JSON.parse(source?.dataset.coverage || '{}'); } catch { coverage = {}; }
    const options = featured ? document.querySelectorAll('#kpl-style option') : card.querySelectorAll('.kpl-original-style option');
    const styles = [...options].map(option => {
      const label = option.textContent.trim();
      const key = normalize(label);
      const languages = new Set(coverage?.[option.value] || []);
      labels.set(key, label);
      for (const code of languages) codes.add(code);
      return {key, languages};
    });
    return {card, styles, name: normalize(card.querySelector('h3').textContent)};
  });

  for (const [code, label] of [...codes].map(code => [code, languageName(code)]).sort((a, b) => a[1].localeCompare(b[1]))) {
    language.add(new Option(label, code));
  }
  for (const [key, label] of [...labels].sort((a, b) => a[1].localeCompare(b[1]))) {
    style.add(new Option(label, key));
  }

  function applyFilters() {
    const query = normalize(search.value.trim());
    const filteredByStyle = style.value || language.value;
    let visible = 0;
    for (const family of families) {
      const matchingStyle = !filteredByStyle || family.styles.some(item =>
        (!style.value || item.key === style.value) && (!language.value || item.languages.has(language.value)));
      family.card.hidden = !family.name.includes(query) || !matchingStyle;
      if (!family.card.hidden) ++visible;
    }
    status.textContent = visible ? visible + (visible === 1 ? ' family' : ' families') : 'No families match these filters.';
    clear.disabled = !query && !filteredByStyle;
  }

  search.addEventListener('input', applyFilters);
  [language, style].forEach(input => input.addEventListener('change', applyFilters));
  clear.addEventListener('click', () => {
    search.value = language.value = style.value = '';
    applyFilters();
    search.focus();
  });
  filters.hidden = false;
  applyFilters();
})();
