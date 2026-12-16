(() => {
  const studio = document.querySelector('[data-original-geometric]');
  if (!studio) return;

  const weight = studio.querySelector('#kgo-weight');
  const width = studio.querySelector('#kgo-width');
  const terminals = studio.querySelector('#kgo-terminals');
  const aCrossbar = studio.querySelector('#kgo-a-crossbar');
  const aForm = studio.querySelector('#kgo-a-form');
  const gForm = studio.querySelector('#kgo-g-form');
  const spacing = studio.querySelector('#kgo-spacing');
  const size = studio.querySelector('#kgo-size');
  const sample = studio.querySelector('#kgo-sample');
  const spacingSample = studio.querySelector('#kgo-spacing-sample');
  const previewStatus = studio.querySelector('#kgo-preview-status');
  const coverageStatus = studio.querySelector('#kgo-coverage-status');
  const exportStatus = studio.querySelector('#kgo-status');
  const form = studio.querySelector('#kgo-export');
  const name = studio.querySelector('#kgo-name');
  const accept = studio.querySelector('#kgo-accept');
  const download = form?.querySelector('button');
  const presets = [...studio.querySelectorAll('.kfg-starts button')];
  let worker;
  let previewTimer;
  let desiredPreview = 0;
  let readyPreview = 0;
  let requestId = 0;
  let loadedFace;
  let coverage;
  const requests = new Map();

  if (!('Worker' in window) || !('FontFace' in window)) {
    previewStatus.textContent = 'This browser cannot run the original font engine.';
    return;
  }

  function settings() {
    return {weight: weight.valueAsNumber, width: width.valueAsNumber,
      terminals: terminals.value, a_crossbar: aCrossbar.value, a_form: aForm.value,
      g_form: gForm.value, spacing: spacing.valueAsNumber};
  }

  function applySettings(chosen) {
    weight.value = chosen.weight;
    width.value = chosen.width;
    terminals.value = chosen.terminals;
    aCrossbar.value = chosen.a_crossbar;
    aForm.value = chosen.a_form;
    gForm.value = chosen.g_form;
    spacing.value = chosen.spacing;
    updateDesign();
  }

  function failWorker() {
    worker?.terminate();
    worker = undefined;
    for (const {timer, reject} of requests.values()) {
      clearTimeout(timer);
      reject(new Error('The original font engine stopped.'));
    }
    requests.clear();
  }

  function getWorker() {
    if (!worker) {
      worker = new Worker(kreativOriginalGeometric.workerUrl);
      worker.onerror = failWorker;
      worker.onmessageerror = failWorker;
      worker.onmessage = ({data}) => {
        const request = requests.get(data.id);
        if (!request) return;
        clearTimeout(request.timer);
        requests.delete(data.id);
        if (data.exportError) {
          request.reject(new Error(data.exportError));
        } else if (data.error) {
          request.reject(new Error('The original font could not build.'));
          failWorker();
        } else {
          request.resolve(data);
        }
      };
    }
    return worker;
  }

  function build(action, chosenSettings, familyName = '', authorization) {
    return new Promise((resolve, reject) => {
      const current = getWorker();
      const id = ++requestId;
      const timer = setTimeout(failWorker, 120000);
      requests.set(id, {resolve, reject, timer});
      current.postMessage({id, action, settings: chosenSettings, familyName, authorization,
        sourceUrl: kreativOriginalGeometric.sourceUrl});
    });
  }

  function showCoverage() {
    if (!coverage) return;
    const characters = new Set(sample.value.normalize('NFC'));
    const missing = [...characters].filter(char => !coverage.has(char) && !'\t\n\r'.includes(char));
    coverageStatus.textContent = missing.length
      ? 'Outside this font’s character set: ' + missing.slice(0, 6).join(' ') + (missing.length > 6 ? ' …' : '')
      : '';
  }

  async function renderPreview(id) {
    try {
      const result = await build('preview', settings());
      if (id !== desiredPreview) return;
      const face = await new FontFace(`KreativOriginalGeometric${id}`, result.bytes).load();
      if (id !== desiredPreview) return;
      document.fonts.add(face);
      sample.style.fontFamily = spacingSample.style.fontFamily = `${face.family}, sans-serif`;
      if (loadedFace) document.fonts.delete(loadedFace);
      loadedFace = face;
      coverage = new Set(result.coverage);
      readyPreview = id;
      showCoverage();
      if (download && !download.hasAttribute('aria-busy')) download.disabled = false;
      previewStatus.textContent = '';
    } catch {
      if (id === desiredPreview) {
        previewStatus.textContent = 'The preview could not load. Change a setting to retry.';
      }
    }
  }

  function updateDesign() {
    studio.querySelector('#kgo-weight-value').value = weight.value;
    studio.querySelector('#kgo-width-value').value = width.value + '%';
    studio.querySelector('#kgo-spacing-value').value = spacing.value + ' units';
    const chosen = settings();
    presets.forEach(button => button.setAttribute('aria-pressed', String(
      Number(button.dataset.weight) === chosen.weight &&
      Number(button.dataset.width) === chosen.width &&
      button.dataset.terminals === chosen.terminals &&
      button.dataset.aCrossbar === chosen.a_crossbar &&
      button.dataset.aForm === chosen.a_form &&
      button.dataset.gForm === chosen.g_form &&
      Number(button.dataset.spacing) === chosen.spacing
    )));
    if (download) download.disabled = true;
    previewStatus.textContent = loadedFace ? 'Updating letterforms…' : 'Loading the original font engine…';
    clearTimeout(previewTimer);
    const id = ++desiredPreview;
    previewTimer = setTimeout(() => renderPreview(id), 160);
  }

  function updateSize() {
    studio.querySelector('#kgo-size-value').value = size.value + ' px';
    studio.style.setProperty('--kfg-preview-size', size.value + 'px');
  }

  presets.forEach(button => button.addEventListener('click', () => {
    const preset = button.dataset;
    applySettings({weight: preset.weight, width: preset.width, terminals: preset.terminals,
      a_crossbar: preset.aCrossbar, a_form: preset.aForm, g_form: preset.gForm, spacing: preset.spacing});
  }));
  [weight, width, spacing].forEach(input => input.addEventListener('input', updateDesign));
  [terminals, aCrossbar, aForm, gForm].forEach(input => input.addEventListener('change', updateDesign));
  studio.querySelector('#kgo-kern').addEventListener('change', event => {
    spacingSample.style.fontKerning = event.target.checked ? 'normal' : 'none';
  });
  size.addEventListener('input', updateSize);
  sample.addEventListener('input', showCoverage);
  studio.querySelector('#kgo-alphabet').addEventListener('click', () => {
    sample.value = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ\nabcdefghijklmnopqrstuvwxyz\n0123456789 · AV To Wa\nĂ Â Î Ș Ț   ă â î ș ț\nȘase țări și șapte sate.';
    size.value = '36';
    updateSize();
    showCoverage();
    sample.focus();
  });

  form?.addEventListener('submit', async event => {
    event.preventDefault();
    if (download.disabled || !form.reportValidity()) return;
    download.disabled = true;
    download.setAttribute('aria-busy', 'true');
    exportStatus.textContent = 'Building the TTF, WOFF2 and specimen…';
    try {
      const authorization = {url: kreativOriginalGeometric.exportUrl, nonce: kreativOriginalGeometric.exportNonce,
        licenseHash: form.dataset.licenseHash, accepted: accept.checked};
      const result = await build('export', settings(), name.value.trim(), authorization);
      const url = URL.createObjectURL(new Blob([result.bytes], {type: 'application/zip'}));
      const link = document.createElement('a');
      link.href = url;
      link.download = result.name;
      document.body.append(link);
      link.click();
      link.remove();
      setTimeout(() => URL.revokeObjectURL(url), 10000);
      exportStatus.textContent = 'Downloaded ' + result.name;
      accept.checked = false;
    } catch (error) {
      exportStatus.textContent = error.message || 'The ZIP could not export. Try again.';
    } finally {
      download.removeAttribute('aria-busy');
      download.disabled = readyPreview !== desiredPreview;
    }
  });

  const draftBox = studio.querySelector('#kgo-draft');
  const openDraft = studio.querySelector('#kgo-open-draft');
  const removeDraft = studio.querySelector('#kgo-remove-draft');
  const draftStatus = studio.querySelector('#kgo-draft-status');
  const draftKey = 'kreativ-geometric-drafts-v1:' + kreativOriginalGeometric.draftScope;
  let drafts = [];
  try {
    const stored = JSON.parse(localStorage.getItem(draftKey));
    if (Array.isArray(stored)) drafts = stored.filter(draft => draft && typeof draft.name === 'string' && draft.settings);
  } catch { /* Draft storage may be unavailable. */ }

  function refreshDrafts(selected = '') {
    draftBox.replaceChildren(new Option('Choose a design', ''),
      ...drafts.map(draft => new Option(draft.name, draft.name)));
    draftBox.value = selected;
    openDraft.disabled = removeDraft.disabled = !draftBox.value;
  }

  function storeDrafts(next, selected, message) {
    try {
      localStorage.setItem(draftKey, JSON.stringify(next));
    } catch {
      draftStatus.textContent = 'This browser could not save the change.';
      return;
    }
    drafts = next;
    refreshDrafts(selected);
    draftStatus.textContent = message;
  }

  draftBox.addEventListener('change', () => {
    openDraft.disabled = removeDraft.disabled = !draftBox.value;
  });
  studio.querySelector('#kgo-save-draft').addEventListener('click', () => {
    const designName = name.value.trim().replace(/ +/g, ' ');
    if (!/^[A-Za-z0-9][A-Za-z0-9 -]{0,39}$/.test(designName)) {
      draftStatus.textContent = 'Enter a family name before saving.';
      name.focus();
      return;
    }
    const previous = drafts.filter(draft => draft.name.toLowerCase() !== designName.toLowerCase());
    if (previous.length >= 20) {
      draftStatus.textContent = 'Remove a saved design to make room for a new one.';
      return;
    }
    name.value = designName;
    storeDrafts([{name: designName, settings: settings(), sample: sample.value, size: size.value}, ...previous],
      designName, 'Saved ' + designName + '.');
  });
  openDraft.addEventListener('click', () => {
    const draft = drafts.find(item => item.name === draftBox.value);
    if (!draft) return;
    name.value = draft.name;
    sample.value = (draft.sample || '').slice(0, sample.maxLength);
    size.value = draft.size;
    if (accept) accept.checked = false;
    applySettings(draft.settings);
    updateSize();
    draftStatus.textContent = 'Opened ' + draft.name + '.';
  });
  removeDraft.addEventListener('click', () => {
    const removed = draftBox.value;
    if (removed) storeDrafts(drafts.filter(draft => draft.name !== removed), '', 'Removed ' + removed + '.');
  });

  refreshDrafts();
  updateSize();
  updateDesign();
})();
