const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { readFile } = require('node:fs/promises');
const path = require('node:path');
const { chromium, expect } = require('./tools/node_modules/@playwright/test');

const root = path.join(__dirname, '..');
const origin = 'https://kreativfont.com';
const libraryPath = '/pro/library/';
const workspacePath = '/pro/workspace/';
const fontSlug = 'kreativ-geometric-sans';
const packSlug = 'old-brush-strokes';
const inventory = JSON.parse(execFileSync('php', [
    path.join(__dirname, 'check-pro-catalog.php'), '--inventory', root,
], { encoding: 'utf8' }));

async function signIn(page) {
    const username = process.env.PRO_SMOKE_USERNAME;
    const password = process.env.PRO_SMOKE_PASSWORD;
    assert.ok(username && password, 'Configure both Pro smoke test credentials.');
    const login = new URL('/wp-login.php', origin);
    login.searchParams.set('redirect_to', origin + libraryPath);
    login.searchParams.set('jetpack-sso-show-default-form', '1');
    await page.goto(login.href, { waitUntil: 'domcontentloaded' });
    const form = page.locator('#loginform');
    const action = await form.getAttribute('action');
    assert.ok(new URL(action, page.url()).href === origin + '/wp-login.php', 'WordPress login form destination changed.');
    try {
        await form.locator('#user_login').fill(username);
        await form.locator('#user_pass').fill(password);
        await form.locator('#wp-submit').click();
        await page.waitForURL(origin + libraryPath);
    } catch {
        throw new Error('The Pro test account could not sign in through the WordPress login form.');
    }
}

async function openMemberPage(page, pathname) {
    const response = await page.goto(origin + pathname, { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), 200, `Could not open ${pathname} as a member.`);
    assert.equal(new URL(page.url()).pathname, pathname, `Unexpected redirect from ${pathname}.`);
}

async function downloadFile(page, control) {
    const [download] = await Promise.all([
        page.waitForEvent('download', { timeout: 45000 }),
        control.click(),
    ]);
    assert.equal(await download.failure(), null, 'The browser could not download the file.');
    return download.path();
}

function zipEntries(file) {
    execFileSync('unzip', ['-tqq', file], { stdio: 'pipe' });
    return execFileSync('unzip', ['-Z1', file], { encoding: 'utf8' }).trim().split(/\r?\n/);
}

async function checkLibrary(page) {
    await openMemberPage(page, libraryPath);
    const andrei = page.locator('a.kpl-download[href*="kreativ_pro_andrei_resource"][href*="resource=download"]');
    await expect(andrei).toBeVisible();
    const cards = page.locator('[data-original-font]');
    const families = await cards.evaluateAll(elements => elements.map(card => ({
        slug: card.dataset.originalFont,
        styles: [...card.querySelectorAll('.kpl-original-style option[data-font-url]')].map(style => style.value).sort(),
        canDownload: Boolean(card.querySelector('a[href*="kreativ_original_resource"][href*="resource=download"]')),
    })));
    assert.deepEqual(families.map(family => family.slug).sort(), Object.keys(inventory.fonts).sort(), 'The Pro library family list differs from the release.');
    for (const { slug, styles, canDownload } of families) {
        assert.deepEqual(styles, Object.keys(inventory.fonts[slug]).sort(), `Preview styles are missing for ${slug}.`);
        assert.ok(canDownload, `The download link is missing for ${slug}.`);
    }
    console.log(`Pro library shows ${families.length + 1} families with download links and original font preview controls.`);

    const geometric = page.locator(`[data-original-font="${fontSlug}"]`);
    const file = await downloadFile(page, geometric.getByRole('link', { name: /Download font files/ }));
    const entries = zipEntries(file);
    for (const extension of ['otf', 'ttf', 'woff2']) {
        assert.ok(entries.some(entry => entry.endsWith(`KreativGeometricSans-Regular.${extension}`)), `Geometric Sans ZIP is missing ${extension}.`);
    }
    assert.ok(entries.includes('KREATIV-FONT-PRO-LICENSE.txt'), 'Geometric Sans ZIP is missing the Pro license.');
    console.log('Kreativ Geometric Sans ZIP contains OTF, TTF, WOFF2 and the Pro license.');

    await page.locator('#kpl-family-search').fill('Andrei Pro');
    await page.locator('#kpl-family-language').selectOption('ro');
    await page.locator('#kpl-family-style').selectOption('italic');
    await expect(page.locator('#kpl-library-status')).toHaveText('1 family');
    await expect(page.locator('[data-library-featured]')).toBeVisible();
    await page.locator('#kpl-clear-filters').click();
    await expect(page.locator('#kpl-library-status')).toHaveText(`${families.length + 1} families`);
    await page.locator('#kpl-style').selectOption('italic');
    await page.locator('#kpl-sample').fill('Type worth keeping.');
    await page.getByRole('link', {name: 'Create specimen for Andrei Pro', exact: true}).click();
    await expect(page.locator('#kftpro-font')).toHaveValue('andrei-italic');
    await expect(page.locator('#kftpro-layout')).toHaveValue('showcase');
    await expect(page.locator('#kftpro-text')).toHaveValue('Type worth keeping.');
    await expect(page.getByRole('button', {name: 'Download PNG'})).toBeEnabled({timeout: 15000});
    console.log('The Pro library filters by language and style and opens the selected font in Fancy Text Pro.');
}

async function checkAssetPacks(page) {
    await openMemberPage(page, workspacePath);
    await expect(page.locator('#kfp-fonts .kfp-catalog-card')).toHaveCount(Math.min(3, Object.keys(inventory.fonts).length + 1));
    await expect(page.locator('#kfp-tools .kfp-catalog-grid img.kfp-cover')).toHaveCount(3);
    await expect(page.locator('#kfp-design-assets > .kfp-catalog-grid .kfp-design-pack')).toHaveCount(Math.min(3, inventory.packs.length));
    const cards = page.locator('#kfp-design-assets .kfp-design-pack');
    const links = await cards.locator('a[href*="kreativ_pro_design_asset"][href*="resource=download"]')
        .evaluateAll(anchors => anchors.map(anchor => new URL(anchor.href).searchParams.get('pack')));
    assert.equal(await cards.count(), inventory.packs.length, 'The Pro workspace pack count differs from the release.');
    assert.deepEqual(links.sort(), inventory.packs.sort(), 'The Pro workspace asset pack download list differs from the release.');
    console.log(`Pro workspace shows ${links.length} design asset packs with download links.`);

    const pack = cards.filter({ has: page.getByRole('heading', { name: 'Old Brush Strokes', exact: true }) });
    const collapsed = page.locator('#kfp-design-assets details:not([open])').filter({ has: pack });
    if (await collapsed.count()) await collapsed.locator('summary').click();
    const file = await downloadFile(page, pack.getByRole('link', { name: /Download Old Brush Strokes ZIP/ }));
    const entries = zipEntries(file);
    assert.equal(entries.filter(entry => /Old-brush-strokes-photo-\d+\.png$/.test(entry)).length, 4, 'Old Brush Strokes ZIP must contain four textures.');
    assert.ok(entries.includes('LICENSE.txt'), 'Old Brush Strokes ZIP is missing the license.');
    console.log('Old Brush Strokes ZIP contains four textures and the license.');

    await pack.getByRole('link', { name: /Edit Old Brush Strokes poster/ }).click();
    await expect(page.locator('#kftpro-layout')).toHaveValue('poster');
    await expect(page.locator('#kftpro-photo')).toHaveValue(packSlug);
    await expect(page.locator('#kftpro-font')).toHaveValue('muralio-style-1');
    await expect(page.locator('#kftpro-text')).toHaveValue('Painted\nLetters');
    const exportButton = page.getByRole('button', { name: 'Download PNG', exact: true });
    await expect(exportButton).toBeEnabled({ timeout: 15000 });
    await expect(page.locator('#kftpro-photo-status')).toBeEmpty();
    const hasTexture = await page.locator('#kftpro-canvas').evaluate(canvas => {
        const context = canvas.getContext('2d');
        const colors = [20, 100, 200, 300].map(x => String(context.getImageData(x, 20, 1, 1).data));
        return new Set(colors).size > 1;
    });
    assert.ok(hasTexture, 'The poster canvas did not render the brush texture.');
    const poster = await readFile(await downloadFile(page, exportButton));
    assert.ok(poster.subarray(0, 8).equals(Buffer.from('89504e470d0a1a0a', 'hex')), 'The poster download is not a PNG.');
    assert.equal(poster.readUInt32BE(16), 1080);
    assert.equal(poster.readUInt32BE(20), 1350);
    console.log('Fancy Text Pro exported the Old Brush Strokes poster at 1080 × 1350.');
}

async function run() {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({ acceptDownloads: true });
        const page = await context.newPage();
        page.setDefaultTimeout(15000);
        await signIn(page);
        const wpAdmin = await context.request.get(origin + '/wp-admin/admin.php?page=kreativ-pro-workspace', { maxRedirects: 0 });
        assert.equal(wpAdmin.status(), 403, 'Use a Pro subscriber account that cannot open the WordPress Pro admin page.');
        await checkLibrary(page);
        await checkAssetPacks(page);
        await openMemberPage(page, '/pro/geometric-generator/');
        await page.locator('#kgo-a-crossbar').selectOption('low');
        await page.locator('#kgo-a-form').selectOption('curved');
        await expect(page.locator('#kgo-g-form')).toHaveValue('upright');
        await page.locator('#kgo-spacing').fill('24');
        await page.locator('#kgo-name').fill('Pro Smoke Test');
        await page.getByRole('button', {name: 'Save current design'}).click();
        await page.reload({waitUntil: 'domcontentloaded'});
        await page.locator('#kgo-draft').selectOption('Pro Smoke Test');
        await page.locator('#kgo-open-draft').click();
        await expect(page.locator('#kgo-a-crossbar')).toHaveValue('low');
        await expect(page.locator('#kgo-spacing')).toHaveValue('24');
        await expect(page.locator('#kgo-spacing-sample')).toHaveCSS('font-family', /KreativOriginalGeometric/, {timeout: 60000});
        console.log('The geometric generator loads independent forms and spacing from a saved design.');
    } finally {
        await browser.close();
    }
}

run().catch(error => {
    console.error(`Pro member smoke test failed. ${error.message}`);
    process.exitCode = 1;
});
