(() => {
  const studio = document.querySelector('[data-original-geometric]');
  if (!studio) return;

  const weight = studio.querySelector('#kgo-weight');
  const width = studio.querySelector('#kgo-width');
  const terminals = studio.querySelector('#kgo-terminals');
  const alternates = studio.querySelector('#kgo-alternates');
  const size = studio.querySelector('#kgo-size');
  const sample = studio.querySelector('#kgo-sample');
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
      terminals: terminals.value, alternates: alternates.value};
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
      sample.style.fontFamily = `${face.family}, sans-serif`;
      if (loadedFace) document.fonts.delete(loadedFace);
      loadedFace = face;
      coverage = new Set(result.coverage);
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
    const chosen = settings();
    presets.forEach(button => button.setAttribute('aria-pressed', String(
      Number(button.dataset.weight) === chosen.weight &&
      Number(button.dataset.width) === chosen.width &&
      button.dataset.terminals === chosen.terminals &&
      button.dataset.alternates === chosen.alternates
    )));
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
    weight.value = button.dataset.weight;
    width.value = button.dataset.width;
    terminals.value = button.dataset.terminals;
    alternates.value = button.dataset.alternates;
    updateDesign();
  }));
  [weight, width].forEach(input => input.addEventListener('input', updateDesign));
  [terminals, alternates].forEach(input => input.addEventListener('change', updateDesign));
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
      download.disabled = false;
    }
  });

  updateSize();
  updateDesign();
})();
