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
