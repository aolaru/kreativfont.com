/* Browser-only prototype export. No settings or text are sent to the server. */
const PYODIDE_URL = 'https://cdn.jsdelivr.net/pyodide/v0.29.0/full/';
let runtime;
async function initialize(fontUrl) {
  importScripts(PYODIDE_URL + 'pyodide.js');
  const pyodide = await loadPyodide({indexURL: PYODIDE_URL});
  await pyodide.loadPackage('fonttools');
  const response = await fetch(fontUrl);
  if (!response.ok) throw new Error('Font could not be loaded');
  pyodide.FS.writeFile('/source.ttf', new Uint8Array(await response.arrayBuffer()));
  return pyodide;
}
self.onmessage = async ({data}) => {
  try {
    const {weight, width, fontUrl} = data;
    if (!Number.isInteger(weight) || weight < 100 || weight > 1000 || !Number.isInteger(width) || width < 25 || width > 151) throw new Error('Invalid settings');
    if (!runtime) runtime = initialize(fontUrl);
    const pyodide = await runtime;
    pyodide.globals.set('selected_weight', weight);
    pyodide.globals.set('selected_width', width);
    await pyodide.runPythonAsync(`
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
source = TTFont('/source.ttf')
axes = {axis.axisTag: axis.defaultValue for axis in source['fvar'].axes}
axes.update({'wght': selected_weight, 'wdth': selected_width, 'opsz': 14})
font = instantiateVariableFont(source, axes)
family = f'Kreativ Prototype W{selected_weight} D{selected_width}'
names = {1: family, 2: 'Regular', 3: family + ' Regular', 4: family, 6: f'KreativPrototype-W{selected_weight}D{selected_width}', 16: family, 17: 'Regular'}
for record in font['name'].names:
    if record.nameID in names:
        record.string = names[record.nameID].encode(record.getEncoding(), errors='replace')
font.save('/instance.ttf')
`);
    const bytes = pyodide.FS.readFile('/instance.ttf');
    self.postMessage({font:bytes.buffer, weight, width}, [bytes.buffer]);
  } catch (error) { runtime = null; self.postMessage({error: String(error)}); }
};
