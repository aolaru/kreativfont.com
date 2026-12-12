(() => {
  const root = document.getElementById('kpn-studio');
  if (!root) return;

  const el = key => document.getElementById(`kpn-${key}`);
  const key = 'kreativ-pro-names-v1';
  const words = {
    modern: ['Forma', 'Nexa', 'Vela', 'Sora', 'Linea', 'Vero', 'Arco', 'Modo', 'Nova', 'Luma', 'Aero', 'Nori'],
    editorial: ['Folio', 'Morrow', 'Quill', 'Linden', 'Mira', 'Letter', 'Olive', 'Atelier', 'Solace', 'Vale', 'Page', 'Story'],
    playful: ['Poppy', 'Jelly', 'Mallow', 'Bongo', 'Zippy', 'Koko', 'Mimi', 'Tango', 'Doodle', 'Pico', 'Wobble', 'Bumble'],
    heritage: ['Foundry', 'Alder', 'Briar', 'Oak', 'Copper', 'Fable', 'Juniper', 'Granite', 'Cedar', 'Grove', 'Amber', 'Mason'],
    geometric: ['Orbit', 'Axis', 'Circle', 'Vector', 'Grid', 'Angle', 'Prism', 'Vertex', 'Arc', 'Module', 'Radius', 'Plane'],
  };

  function saved() {
    try {
      const items = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(items) ? [...new Set(items.filter(name => typeof name === 'string' && name.trim()))].slice(0, 100) : [];
    } catch (_) {
      return [];
    }
  }

  function store(items) {
    try {
      localStorage.setItem(key, JSON.stringify(items));
      return true;
    } catch (_) {
      el('status').textContent = 'Browser storage is unavailable.';
      return false;
    }
  }

  async function copy(value, message) {
    try {
      await navigator.clipboard.writeText(value);
      el('status').textContent = message;
    } catch (_) {
      el('status').textContent = 'Select the text and copy it manually.';
    }
  }

  function button(label, fn) {
    const element = document.createElement('button');
    element.type = 'button';
    element.textContent = label;
    element.addEventListener('click', fn);
    return element;
  }

  function specimenLink(name) {
    const link = document.createElement('a');
    const url = new URL(root.dataset.fancyUrl);
    url.hash = new URLSearchParams({ text: name }).toString();
    link.href = url.href;
    link.className = 'kpt-button';
    link.textContent = 'Try in Fancy Text';
    link.setAttribute('aria-label', `Try ${name} in Fancy Text`);
    return link;
  }

  function row(name, isSaved) {
    const item = document.createElement('div');
    item.className = 'kpn-item';
    const info = document.createElement('div');
    info.className = 'kpn-item-info';
    const title = document.createElement('strong');
    title.textContent = name;
    const styles = document.createElement('p');
    styles.textContent = `${name} Regular · ${name} Bold · ${name} Italic`;
    info.append(title, styles);

    const actions = document.createElement('div');
    actions.className = 'kpn-item-actions';
    const copyButton = button('Copy', () => copy(name, 'Name copied.'));
    copyButton.setAttribute('aria-label', `Copy ${name}`);
    const saveButton = button(isSaved ? 'Remove' : 'Save', () => changeShortlist(name, isSaved));
    if (isSaved) {
      saveButton.setAttribute('aria-label', `Remove ${name}`);
      actions.append(specimenLink(name));
    } else {
      saveButton.dataset.saveName = name;
    }
    actions.append(copyButton, saveButton);
    item.append(info, actions);
    return item;
  }

  function updateSaveButtons(items) {
    el('results').querySelectorAll('button[data-save-name]').forEach(control => {
      const name = control.dataset.saveName;
      const isSaved = items.includes(name);
      control.disabled = isSaved;
      control.textContent = isSaved ? 'Saved' : 'Save';
      control.setAttribute('aria-label', isSaved ? `${name} is saved` : `Save ${name}`);
    });
  }

  function renderSaved(items) {
    const list = el('saved-list');
    list.replaceChildren(...items.map(name => row(name, true)));
    el('copy-list').disabled = items.length === 0;
    el('saved-empty').hidden = items.length > 0;
    updateSaveButtons(items);
  }

  function changeShortlist(name, remove) {
    const items = saved();
    if (!remove && items.length >= 100) {
      el('status').textContent = 'Shortlist is full (100 names).';
      return;
    }
    const next = remove ? items.filter(item => item !== name) : [name, ...items.filter(item => item !== name)];
    if (store(next)) {
      renderSaved(next);
      el('status').textContent = remove ? 'Name removed.' : 'Name saved.';
    }
  }

  function generate() {
    const bank = [...words[el('direction').value]];
    const input = el('keyword').value.trim().replace(/\s+/g, ' ');
    const twoWords = el('format').value === 'two';
    for (let i = bank.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [bank[i], bank[j]] = [bank[j], bank[i]];
    }

    const names = bank.slice(0, 8).map((word, i) => {
      if (input) return twoWords ? `${input} ${word}` : `${input.replace(/\s/g, '')}${word.toLowerCase()}`;
      return twoWords ? `${word} ${bank[(i + 4) % bank.length]}` : word;
    });
    el('results').replaceChildren(...names.map(name => row(name, false)));
    el('count').textContent = `${names.length} ideas`;
    el('status').textContent = '';
    updateSaveButtons(saved());
  }

  el('form').addEventListener('submit', event => {
    event.preventDefault();
    generate();
  });
  el('copy-list').addEventListener('click', () => copy(saved().join('\n'), 'Shortlist copied.'));
  renderSaved(saved());
  generate();
})();
