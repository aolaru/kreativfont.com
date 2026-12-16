/* Draw original font outlines locally. Preview text never leaves the page. */
const ENGINE = 'https://cdn.jsdelivr.net/pyodide/v0.29.0/full/';
let runtime;
let loadedBrotli;
let queue = Promise.resolve();

async function initialize(sourceUrl) {
  importScripts(ENGINE + 'pyodide.js');
  const pyodide = await loadPyodide({indexURL: ENGINE});
  const [response] = await Promise.all([fetch(sourceUrl), pyodide.loadPackage(['fonttools', 'shapely'])]);
  if (!response.ok) throw new Error('The original drawing rules could not load');
  const scope = pyodide.runPython("{'__name__': 'kreativ_original_geometric'}");
  await pyodide.runPythonAsync(await response.text(), {globals: scope});
  return {pyodide, scope};
}

async function generate(data) {
  const {id, action, settings, familyName, sourceUrl} = data;
  try {
    runtime ??= initialize(sourceUrl);
    const {pyodide, scope} = await runtime;
    scope.set('settings_json', JSON.stringify(settings));
    pyodide.runPython(`
settings = json.loads(settings_json)
font_settings = settings['weight'], settings['width'], settings['terminals'], settings.get('alternates', settings)
`, {globals: scope});
    let name = '';
    let coverage = '';
    if (action === 'export') {
      loadedBrotli ??= pyodide.loadPackage('brotli');
      await loadedBrotli;
      scope.set('family', familyName);
      const buildRecord = await pyodide.runPythonAsync(`
prepared = prepare_export(*font_settings, family, commercial=True)
json.dumps(prepared[1])
`, {globals: scope});
      const {url, nonce, licenseHash, accepted} = data.authorization;
      const body = new URLSearchParams({action: 'kreativ_geometric_export', nonce,
        export: JSON.stringify({...JSON.parse(buildRecord), accept: accepted, license_sha256: licenseHash})});
      const response = await fetch(url, {method: 'POST', credentials: 'same-origin', body,
        signal: AbortSignal.timeout(20000)});
      const grant = await response.json();
      if (!response.ok || !grant.success) {
        self.postMessage({id, exportError: grant.data?.message || 'The resale license could not be issued. Try again.'});
        return;
      }
      scope.set('grant_json', JSON.stringify(grant.data));
      name = await pyodide.runPythonAsync(`
package, filename = package_export(prepared, json.loads(grant_json))
with open('/kreativ-result', 'wb') as result:
    result.write(package)
filename
`, {globals: scope});
    } else {
      coverage = await pyodide.runPythonAsync(`
preview, coverage = preview_font(*font_settings)
with open('/kreativ-result', 'wb') as result:
    result.write(preview)
coverage
`, {globals: scope});
    }
    const bytes = pyodide.FS.readFile('/kreativ-result');
    pyodide.FS.unlink('/kreativ-result');
    self.postMessage({id, name, coverage, bytes: bytes.buffer}, [bytes.buffer]);
  } catch {
    self.postMessage({id, error: true});
  }
}

self.onmessage = ({data}) => {
  queue = queue.then(() => generate(data));
};
