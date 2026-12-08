(() => {
  const weight = document.querySelector('#kfg-weight');
  const width = document.querySelector('#kfg-width');
  const buttons = [...document.querySelectorAll('.kfg-preset')];
  const download = document.querySelector('#kfg-download');
  const status = document.querySelector('#kfg-status');
  const preview = document.querySelector('.kfg-preview');
  let worker;
  let fontReady = false;
  download.disabled = true;
  status.textContent = 'Loading preview font…';
  const face = new FontFace('KreativPrototype', `url(${JSON.stringify(kreativFontGenerator.fontUrl)})`, {weight:'100 1000', stretch:'25% 151%'});
  face.load().then(font => { document.fonts.add(font); fontReady = true; download.disabled = false; status.textContent = ''; }).catch(() => { status.textContent = 'Could not load the preview font. Reload the page to try again.'; });
  function update() {
    document.querySelector('#kfg-weight-value').value = weight.value;
    document.querySelector('#kfg-width-value').value = width.value;
    preview.style.fontVariationSettings = `"wght" ${weight.value}, "wdth" ${width.value}, "opsz" 14`;
    buttons.forEach(button => {
      const active = button.dataset.weight === weight.value && button.dataset.width === width.value;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });
  }
  buttons.forEach(button => button.addEventListener('click', () => { weight.value = button.dataset.weight; width.value = button.dataset.width; update(); }));
  weight.addEventListener('input', update);
  width.addEventListener('input', update);
  function fail() { status.textContent = 'Export failed. Check your connection and try again.'; download.disabled = !fontReady; if (worker) worker.terminate(); worker = null; }
  download.addEventListener('click', () => {
    const settings = {weight: Number(weight.value), width: Number(width.value)};
    download.disabled = true;
    status.textContent = 'Preparing your font. The first export downloads the font engine and may take a little while…';
    try {
      if (!worker) {
        worker = new Worker(kreativFontGenerator.workerUrl);
        worker.onerror = fail;
        worker.onmessage = event => {
          if (event.data.error) { fail(); return; }
          const url = URL.createObjectURL(new Blob([event.data.font], {type:'font/ttf'}));
          const link = document.createElement('a');
          link.href = url;
          link.download = `kreativ-prototype-w${event.data.weight}-d${event.data.width}.ttf`;
          link.click();
          setTimeout(() => URL.revokeObjectURL(url), 10000);
          status.textContent = 'Your font is ready. The license is linked below.';
          download.disabled = false;
        };
      }
      worker.postMessage({...settings, fontUrl:kreativFontGenerator.fontUrl});
    } catch (error) { fail(); }
  });
  update();
})();
