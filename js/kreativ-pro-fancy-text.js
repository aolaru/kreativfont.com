(() => {
  const root = document.querySelector('#kftpro');
  if (!root) return;
  const el = id => document.getElementById(`kftpro-${id}`);
  const text = el('text'), font = el('font'), canvas = el('canvas'), ctx = canvas.getContext('2d');
  const download = el('download'), status = el('status'), unicode = el('unicode-output');
  const faces = new Map(); let selectedFont = '', request = 0;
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
    const chars = Array.from(line); const lines = []; let current = '', lastSpace = -1;
    while (chars.length) {
      const char = chars.shift();
      if (current && ctx.measureText(current + char).width > limit) {
        if (lastSpace >= 0) { const rest = current.slice(lastSpace + 1); lines.push(current.slice(0, lastSpace)); current = rest + char; }
        else { lines.push(current); current = char; }
        lastSpace = current.lastIndexOf(' ');
      } else { current += char; if (char === ' ') lastSpace = current.length - 1; }
    }
    lines.push(current); return lines;
  }
  function draw() {
    if (!selectedFont) return;
    const [width, height] = el('format').value.split('x').map(Number);
    canvas.width = width; canvas.height = height;
    if (!el('transparent').checked) { ctx.fillStyle = el('background').value; ctx.fillRect(0, 0, width, height); }
    const size = Number(el('size').value), leading = Number(el('leading').value);
    el('size-value').textContent = `${size} px`; el('leading-value').textContent = leading.toFixed(1);
    ctx.font = `${size}px "${selectedFont}"`; ctx.fillStyle = el('color').value; ctx.textAlign = el('align').value; ctx.textBaseline = 'middle';
    const pad = Math.round(width * 0.075), available = width - 2 * pad;
    const lines = text.value.split(/\r?\n/).flatMap(line => wrapLine(line, available));
    const lineHeight = size * leading, blockHeight = lines.length * lineHeight;
    const x = ctx.textAlign === 'left' ? pad : ctx.textAlign === 'right' ? width - pad : width / 2;
    const start = (height - blockHeight) / 2 + lineHeight / 2;
    lines.forEach((line, i) => ctx.fillText(line, x, start + i * lineHeight));
    status.textContent = blockHeight > height * 0.85 ? 'Some text may be clipped. Reduce the size or shorten the text.' : 'Ready to download. Missing characters may use a fallback font.';
    download.disabled = false;
  }
  async function loadFont() {
    const option = font.selectedOptions[0]; const seq = ++request; selectedFont = ''; download.disabled = true;
    if (!option || !option.dataset.fontUrl || !window.FontFace) { status.textContent = 'No font is available. Install a font in the Pro library to create a graphic.'; return; }
    status.textContent = 'Loading font…';
    const name = `KreativFancy-${option.value}`;
    try {
      if (!faces.has(name)) { const face = new FontFace(name, `url(${JSON.stringify(option.dataset.fontUrl)})`); faces.set(name, face.load().then(loaded => { document.fonts.add(loaded); return loaded; })); }
      await faces.get(name);
      if (seq !== request) return;
      selectedFont = name; draw();
    } catch (_) { faces.delete(name); if (seq === request) status.textContent = 'This font could not be loaded. Try another style.'; }
  }
  ['size', 'leading', 'color', 'background', 'format', 'align', 'transparent'].forEach(id => el(id).addEventListener('input', draw));
  text.addEventListener('input', () => { updateUnicode(); draw(); });
  el('unicode-style').addEventListener('change', updateUnicode);
  font.addEventListener('change', loadFont);
  download.addEventListener('click', () => {
    if (!selectedFont) return;
    canvas.toBlob(blob => {
      if (!blob) { status.textContent = 'The PNG could not be created.'; return; }
      const url = URL.createObjectURL(blob), link = document.createElement('a'); link.href = url; link.download = 'kreativ-fancy-text.png'; link.click(); setTimeout(() => URL.revokeObjectURL(url), 1000);
    }, 'image/png');
  });
  updateUnicode(); loadFont();
})();
