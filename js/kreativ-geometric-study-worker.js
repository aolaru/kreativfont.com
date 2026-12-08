/* All glyph construction runs locally; no source font or AI model is used. */
const ENGINE = 'https://cdn.jsdelivr.net/pyodide/v0.29.0/full/';
let runtime;
async function initialize(sourceUrl) {
  importScripts(ENGINE + 'pyodide.js');
  const pyodide = await loadPyodide({indexURL: ENGINE});
  await pyodide.loadPackage('fonttools');
  const response = await fetch(sourceUrl);
  if (!response.ok) throw new Error('Could not load geometric rules');
  await pyodide.runPythonAsync(await response.text());
  return pyodide;
}
self.onmessage = async ({data}) => {
  try {
    const {weight, width, sourceUrl, id} = data;
    if (!Number.isInteger(weight) || weight < 60 || weight > 145 || !Number.isInteger(width) || width < 75 || width > 125) throw new Error('Invalid settings');
    if (!runtime) runtime = initialize(sourceUrl);
    const pyodide = await runtime;
    pyodide.globals.set('selected_weight', weight); pyodide.globals.set('selected_width', width);
    await pyodide.runPythonAsync("open('/geometry.ttf', 'wb').write(make_font(selected_weight, selected_width))");
    const bytes = pyodide.FS.readFile('/geometry.ttf');
    self.postMessage({id, weight, width, font:bytes.buffer}, [bytes.buffer]);
  } catch (error) { runtime = null; self.postMessage({id:data.id, error:String(error)}); }
};
