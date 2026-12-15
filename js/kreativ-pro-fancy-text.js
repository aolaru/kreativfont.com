(() => {
  const root = document.querySelector('#kftpro');
  if (!root) return;
  const el = id => document.getElementById(`kftpro-${id}`);
  const text = el('text'), font = el('font'), canvas = el('canvas'), ctx = canvas.getContext('2d');
  const download = el('download'), fit = el('fit'), status = el('status'), unicode = el('unicode-output');
  const preset = el('layout'), photo = el('photo'), transparent = el('transparent'), color = el('color');
  const faces = new Map(), photos = new Map();
  let selectedFont = '', fontRequest = 0, photoRequest = 0, backgroundPhoto = null, usePhotoTextColor = false;
  const presets = {
    custom: { padding: .075, top: .05, bottom: .95, center: .5 },
    showcase: { padding: .09, top: .1, bottom: .8, center: .45, format: '1600x900', align: 'left', size: '158', leading: '1.1', caption: true },
    poster: { padding: .085, top: .1, bottom: .9, center: .64, format: '1080x1350', align: 'left', size: '136', leading: '1.1' },
    social: { padding: .1, top: .08, bottom: .92, center: .5, format: '1200x1200', align: 'center', size: '112', leading: '1.2' },
  };
  const maps = {
    bold: [0x1d400, 0x1d41a, 0x1d7ce], italic: [0x1d434, 0x1d44e, null],
    bolditalic: [0x1d468, 0x1d482, null], monospace: [0x1d670, 0x1d68a, 0x1d7f6],
    circled: [0x24b6, 0x24d0, null]
  };
  function styledText(value, kind) {
    const [upper, lower, digits] = maps[kind];
    return Array.from(value, char => {
      const n = char.codePointAt(0);
      if (kind === 'italic' && char === 'h') return 'ℎ';
      if (n >= 65 && n <= 90) return String.fromCodePoint(upper + n - 65);
      if (n >= 97 && n <= 122) return String.fromCodePoint(lower + n - 97);
      if (kind === 'circled' && n >= 48 && n <= 57) return n === 48 ? '⓪' : String.fromCodePoint(0x2460 + n - 49);
      if (digits && n >= 48 && n <= 57) return String.fromCodePoint(digits + n - 48);
      return char;
    }).join('');
  }
  function updateUnicode() { unicode.textContent = styledText(text.value, el('unicode-style').value); el('copy-status').textContent = ''; }
  el('copy').addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(unicode.textContent); el('copy-status').textContent = 'Copied'; }
    catch (_) { el('copy-status').textContent = 'Select the styled text above and copy it.'; }
  });
  function wrapLine(line, limit) {
    if (!line) return [''];
    const lines = []; let current = '', lastSpace = -1;
    for (const char of line) {
      if (current && ctx.measureText(current + char).width > limit) {
        if (lastSpace >= 0) { const rest = current.slice(lastSpace + 1); lines.push(current.slice(0, lastSpace)); current = rest + char; }
        else { lines.push(current); current = char; }
        lastSpace = current.lastIndexOf(' ');
      } else { current += char; if (char === ' ') lastSpace = current.length - 1; }
    }
    lines.push(current); return lines;
  }
  const dimensions = () => el('format').value.split('x').map(Number);
  const photoUrl = () => !transparent.checked && photo?.selectedOptions[0]?.dataset.imageUrl;

  function applyPreset() {
    const settings = presets[preset.value];
    if (settings.format) {
      for (const field of ['format', 'align', 'size', 'leading']) {
        el(field).value = settings[field];
      }
    }
    draw();
  }

  function layout(size, width, height) {
    const settings = presets[preset.value];
    ctx.font = `${size}px "${selectedFont}"`;
    ctx.textBaseline = 'middle';
    const pad = Math.round(width * settings.padding);
    const lines = text.value.split(/\r?\n/).flatMap(line => wrapLine(line, width - 2 * pad));
    ctx.textAlign = el('align').value;
    const x = ctx.textAlign === 'left' ? pad : ctx.textAlign === 'right' ? width - pad : width / 2;
    const lineHeight = size * Number(el('leading').value);
    const start = height * settings.center - (lines.length - 1) * lineHeight / 2;
    // Use painted glyph bounds so descenders, swashes and long words are included in the check.
    const fits = lines.every((line, index) => {
      if (!line.trim()) return true;
      const bounds = ctx.measureText(line);
      const baseline = start + index * lineHeight;
      return x - bounds.actualBoundingBoxLeft >= 0 && x + bounds.actualBoundingBoxRight <= width
        && baseline - bounds.actualBoundingBoxAscent >= height * settings.top
        && baseline + bounds.actualBoundingBoxDescent <= height * settings.bottom;
    });
    return { lines, start, x, lineHeight, fits, pad };
  }
  function updateControls() {
    const [width, height] = dimensions();
    el('dimensions').textContent = `${width} × ${height}`;
    el('size-value').textContent = `${el('size').value} px`;
    el('leading-value').textContent = Number(el('leading').value).toFixed(1);
    const withPhoto = Boolean(photoUrl());
    if (photo) photo.disabled = transparent.checked;
    el('background').disabled = transparent.checked || withPhoto;
    fit.disabled = !selectedFont || !text.value.trim();
    download.disabled = !selectedFont || (withPhoto && !backgroundPhoto);
  }

  function drawBackground(width, height) {
    if (transparent.checked) return;
    if (backgroundPhoto) {
      const scale = Math.max(width / backgroundPhoto.naturalWidth, height / backgroundPhoto.naturalHeight);
      const scaledWidth = backgroundPhoto.naturalWidth * scale;
      const scaledHeight = backgroundPhoto.naturalHeight * scale;
      ctx.drawImage(backgroundPhoto, (width - scaledWidth) / 2, (height - scaledHeight) / 2, scaledWidth, scaledHeight);
      if (usePhotoTextColor) {
        ctx.fillStyle = 'rgba(0, 0, 0, .24)';
        ctx.fillRect(0, 0, width, height);
      }
    } else {
      ctx.fillStyle = el('background').value;
      ctx.fillRect(0, 0, width, height);
    }
  }

  function draw() {
    updateControls();
    if (!selectedFont) return;
    const [width, height] = dimensions();
    canvas.width = width;
    canvas.height = height;
    drawBackground(width, height);
    const { lines, x, start, lineHeight, fits, pad } = layout(Number(el('size').value), width, height);
    ctx.fillStyle = color.value;
    lines.forEach((line, i) => ctx.fillText(line, x, start + i * lineHeight));
    if (presets[preset.value].caption) {
      ctx.font = `600 ${Math.round(width * .023)}px system-ui, sans-serif`;
      ctx.textAlign = 'left';
      ctx.fillText(font.selectedOptions[0].textContent.trim(), pad, height * .88, width - 2 * pad);
    }
    if (photoUrl() && !backgroundPhoto) {
      status.textContent = '';
    } else {
      status.textContent = fits ? 'Ready to download. Missing characters may use a fallback font.' : 'Text may be clipped. Fit the text, reduce the size, or shorten the copy.';
    }
  }
  function fitText() {
    const [width, height] = dimensions();
    const size = el('size');
    let min = Number(size.min), max = Number(size.value);
    let best = min;
    while (min <= max) {
      const candidate = Math.floor((min + max) / 2);
      if (layout(candidate, width, height).fits) {
        best = candidate;
        min = candidate + 1;
      } else {
        max = candidate - 1;
      }
    }
    size.value = String(best);
    draw();
  }
  async function loadFont() {
    const option = font.selectedOptions[0]; const seq = ++fontRequest; selectedFont = '';
    updateControls();
    if (!option || !option.dataset.fontUrl || !window.FontFace || !ctx) { status.textContent = 'The graphic preview is unavailable. Check your Pro font library.'; return; }
    status.textContent = 'Loading font…';
    const name = `KreativFancy-${option.value}`;
    try {
      if (!faces.has(name)) { const face = new FontFace(name, `url(${JSON.stringify(option.dataset.fontUrl)})`); faces.set(name, face.load().then(loaded => { document.fonts.add(loaded); return loaded; })); }
      await faces.get(name);
      if (seq !== fontRequest) return;
      selectedFont = name; draw();
    } catch (_) { faces.delete(name); if (seq === fontRequest) status.textContent = 'This font could not be loaded. Try another style.'; }
  }

  async function loadPhoto() {
    const url = photoUrl();
    const seq = ++photoRequest;
    backgroundPhoto = null;
    if (url && color.value === color.defaultValue) {
      color.value = '#ffffff';
      usePhotoTextColor = true;
    } else if (!url && usePhotoTextColor) {
      color.value = color.defaultValue;
      usePhotoTextColor = false;
    }
    if (photo) el('photo-status').textContent = url ? 'Loading background photo…' : '';
    draw();
    if (!url) return;

    try {
      if (!photos.has(url)) {
        const image = new Image();
        image.src = url;
        photos.set(url, image.decode().then(() => image).catch(error => {
          photos.delete(url);
          throw error;
        }));
      }
      const image = await photos.get(url);
      if (seq !== photoRequest) return;
      backgroundPhoto = image;
      el('photo-status').textContent = '';
      draw();
    } catch (_) {
      if (seq === photoRequest) {
        el('photo-status').textContent = 'This photo could not be loaded. Choose another background or reload the page.';
      }
    }
  }

  ['size', 'leading', 'background', 'format', 'align'].forEach(id => el(id).addEventListener('input', draw));
  color.addEventListener('input', () => { usePhotoTextColor = false; draw(); });
  preset.addEventListener('change', applyPreset);
  transparent.addEventListener('change', loadPhoto);
  photo?.addEventListener('change', loadPhoto);
  text.addEventListener('input', () => { updateUnicode(); draw(); });
  el('unicode-style').addEventListener('change', updateUnicode);
  font.addEventListener('change', loadFont);
  fit.addEventListener('click', fitText);
  download.addEventListener('click', () => {
    if (download.disabled) return;
    try {
      canvas.toBlob(blob => {
        if (!blob) { status.textContent = 'The PNG could not be created.'; return; }
        const url = URL.createObjectURL(blob), link = document.createElement('a');
        link.href = url; link.download = 'kreativ-fancy-text.png'; link.click();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
      }, 'image/png');
    } catch (_) {
      status.textContent = 'The PNG could not be created. Try a different background.';
    }
  });

  const incoming = new URLSearchParams(window.location.hash.slice(1));
  const incomingFont = [...font.options].find(option => option.value === incoming.get('font'));
  if (incomingFont) font.value = incomingFont.value;
  const incomingPhoto = photo && [...photo.options].find(option => option.value === incoming.get('photo'));
  if (incomingPhoto) photo.value = incomingPhoto.value;
  const incomingLayout = incoming.get('layout');
  if (Object.hasOwn(presets, incomingLayout)) {
    preset.value = incomingLayout;
    applyPreset();
  }
  const incomingText = incoming.get('text');
  if (incomingText) {
    text.value = incomingText.slice(0, text.maxLength);
  } else if (incomingFont && preset.value === 'showcase') {
    text.value = 'Aa Bb Cc\n0123456789';
  }
  updateUnicode();
  loadFont();
  loadPhoto();
})();
