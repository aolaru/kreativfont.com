(() => {
  const root = document.getElementById('kpp-studio');
  if (!root || !document.getElementById('kpp-heading-font')) return;
  const el = key => document.getElementById(`kpp-${key}`);
  const roles = ['heading', 'body'];
  const fields = ['heading-font','body-font','heading-size','body-size','heading-leading','body-leading','heading-text','body-text','color','background'];
  const samples = {
    editorial: ['How the city learned to slow down', 'At the edge of the old market, the day starts with coffee, conversation, and the sound of shutters opening.'],
    poster: ['Open Studio\nFriday, 18 June', 'Prints, lettering, and work in progress. 6–9 pm at Studio 04, 25 Market Street. Free entry.'],
    product: ['The Field Notebook', 'A pocket notebook with 96 uncoated pages, a stitched binding, and enough room for daily notes.']
  };
  const faces = new Map(), pending = {heading: 0, body: 0}, loaded = {heading: false, body: false};
  const storageKey = 'kreativ-pro-pairings-v1';
  function updateSave() {
    const ready = loaded.heading && loaded.body;
    el('save').disabled = !ready;
    el('copy').disabled = !ready;
  }
  function updatePreview() {
    roles.forEach(role => {
      const preview = el(`${role}-preview`), size = el(`${role}-size`).value, leading = el(`${role}-leading`).value;
      preview.textContent = el(`${role}-text`).value;
      preview.style.fontSize = `${size}px`; preview.style.lineHeight = leading;
      el(`${role}-size-value`).textContent = `${size} px`; el(`${role}-leading-value`).textContent = Number(leading).toFixed(1);
    });
    el('specimen').style.color = el('color').value; el('specimen').style.backgroundColor = el('background').value;
  }
  async function loadFont(role) {
    const select = el(`${role}-font`), option = select.selectedOptions[0], seq = ++pending[role];
    loaded[role] = false; updateSave(); el(`${role}-status`).textContent = 'Loading font…';
    if (!option || !option.dataset.fontUrl || !window.FontFace) { el(`${role}-status`).textContent = 'Font preview unavailable.'; return; }
    const name = `KreativPair-${option.value}`;
    try {
      if (!faces.has(name)) {
        const face = new FontFace(name, `url(${JSON.stringify(option.dataset.fontUrl)})`);
        faces.set(name, face.load().then(font => { document.fonts.add(font); return font; }));
      }
      await faces.get(name);
      if (seq !== pending[role]) return;
      el(`${role}-preview`).style.fontFamily = `"${name}", sans-serif`;
      loaded[role] = true; el(`${role}-status`).textContent = ''; updateSave();
    } catch (_) {
      faces.delete(name);
      if (seq === pending[role]) { el(`${role}-preview`).style.fontFamily = 'sans-serif'; el(`${role}-status`).textContent = 'Could not load this font. Choose another style.'; }
    }
  }
  function readSaved() {
    try { const result = JSON.parse(localStorage.getItem(storageKey) || '[]'); return Array.isArray(result) ? result.filter(item => item && typeof item === 'object').slice(0,30) : []; }
    catch (_) { return []; }
  }
  function store(items) {
    try { localStorage.setItem(storageKey, JSON.stringify(items)); return true; }
    catch (_) { el('status').textContent = 'Could not save on this device. Check your browser storage settings.'; return false; }
  }
  function renderSaved() {
    const items = readSaved(), list = el('saved-list'); list.replaceChildren(); el('count').textContent = `${items.length} saved`;
    if (!items.length) return;
    items.forEach((item, index) => {
      const row = document.createElement('article'); row.className = 'kpp-saved-item';
      const name = document.createElement('p'); name.textContent = `${item.headingLabel || 'Headline'} + ${item.bodyLabel || 'Body'}`;
      const actions = document.createElement('div'), restore = document.createElement('button'), remove = document.createElement('button');
      restore.type = 'button'; restore.textContent = 'Open'; remove.type = 'button'; remove.textContent = 'Remove';
      restore.addEventListener('click', () => {
        if (!roles.every(role => Array.from(el(`${role}-font`).options).some(option => option.value === item[`${role}-font`]))) { el('status').textContent = 'A font in this pairing is no longer installed.'; return; }
        fields.forEach(key => { if (typeof item[key] === 'string') el(key).value = item[key]; });
        el('sample').value = '';
        updatePreview(); roles.forEach(loadFont); el('status').textContent = 'Pairing opened.';
      });
      remove.addEventListener('click', () => { const next = readSaved(); next.splice(index, 1); if (store(next)) { renderSaved(); el('status').textContent = 'Pairing removed.'; } });
      actions.append(restore, remove); row.append(name, actions); list.append(row);
    });
  }
  fields.filter(key => !key.endsWith('-font')).forEach(key => el(key).addEventListener('input', updatePreview));
  el('sample').addEventListener('change', () => {
    const sample = samples[el('sample').value];
    if (!sample) return;
    [el('heading-text').value, el('body-text').value] = sample;
    updatePreview();
  });
  roles.forEach(role => el(`${role}-text`).addEventListener('input', () => { el('sample').value = ''; }));
  roles.forEach(role => el(`${role}-font`).addEventListener('change', () => loadFont(role)));
  el('swap').addEventListener('click', () => { const first = el('heading-font').value; el('heading-font').value = el('body-font').value; el('body-font').value = first; roles.forEach(loadFont); });
  el('copy').addEventListener('click', async () => {
    const describe = (role, label) => {
      const font = el(`${role}-font`).selectedOptions[0].textContent;
      const size = el(`${role}-size`).value;
      const leading = el(`${role}-leading`).value;
      return `${label}: ${font}, ${size} px, line height ${leading}`;
    };
    const notes = [
      describe('heading', 'Headline'), describe('body', 'Body'),
      `Text: ${el('color').value}`, `Background: ${el('background').value}`
    ];
    try {
      await navigator.clipboard.writeText(notes.join('\n'));
      el('status').textContent = 'Pairing settings copied.';
    } catch (_) {
      el('status').textContent = 'The browser could not copy the settings.';
    }
  });
  el('save').addEventListener('click', () => {
    const items = readSaved(); if (items.length >= 30) { el('status').textContent = 'You can save up to 30 pairings on this device.'; return; }
    const item = Object.fromEntries(fields.map(key => [key, el(key).value]));
    item.headingLabel = el('heading-font').selectedOptions[0].textContent; item.bodyLabel = el('body-font').selectedOptions[0].textContent;
    items.unshift(item); if (store(items)) { renderSaved(); el('status').textContent = 'Pairing saved on this device.'; }
  });
  const distinct = Array.from(el('body-font').options).find(option => option.value !== el('heading-font').value && !option.value.startsWith('andrei-'));
  if (distinct) el('body-font').value = distinct.value;
  updatePreview(); renderSaved(); roles.forEach(loadFont);
})();
