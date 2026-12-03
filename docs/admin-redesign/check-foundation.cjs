/* Local fixture checks; requires the environment's Puppeteer + PostCSS.
 * No dependency is added to the application and no live app/DB is contacted.
 * First run: npm run build; php docs/admin-redesign/render-foundation.php
 */
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const puppeteer = require('puppeteer');
const postcss = require('postcss');

const root = path.resolve(__dirname, '../..');
const output = path.join(__dirname, 'phase2');
fs.mkdirSync(output, { recursive: true });
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'public/build/manifest.json')));
const originalManifest = JSON.parse(execFileSync('git', ['show', 'HEAD:public/build/manifest.json'], { cwd: root, encoding: 'utf8' }));
const oldCss = execFileSync('git', ['show', `HEAD:public/build/${originalManifest['resources/css/app.css'].file}`], { cwd: root, encoding: 'utf8' });
const newCss = fs.readFileSync(path.join(root, 'public/build', manifest['resources/css/app.css'].file), 'utf8');
const adminCss = fs.readFileSync(path.join(root, 'public/build', manifest['resources/css/admin.css'].file), 'utf8');

// New CSS must not contain a global selector or an employee-facing selector.
postcss.parse(adminCss).walkRules((rule) => {
    if (rule.parent.type === 'atrule' && rule.parent.name === 'keyframes') return;
    for (const selector of rule.selectors) {
        assert(selector.startsWith('.admin-workspace'), `Unscoped admin selector: ${selector}`);
        assert(!selector.includes('.kanmo-') && !selector.includes('[data-employee-form]'));
    }
});

function declarations(css) {
    const result = new Map();
    postcss.parse(css).walkRules((rule) => {
        const parents = [];
        for (let p = rule.parent; p && p.type !== 'root'; p = p.parent) {
            if (p.type === 'atrule') parents.unshift(`@${p.name} ${p.params}`);
        }
        for (const selector of rule.selectors) {
            const key = `${parents.join('|')}|${selector}`;
            const props = result.get(key) || {};
            rule.walkDecls((d) => { props[d.prop] = d.value + (d.important ? '!important' : ''); });
            result.set(key, props);
        }
    });
    return result;
}
const oldRules = declarations(oldCss);
const newRules = declarations(newCss);
const changedDeclarations = [];
const removedSelectors = [];
for (const [selector, props] of oldRules) {
    if (!newRules.has(selector)) { removedSelectors.push(selector); continue; }
    for (const [prop, value] of Object.entries(props)) {
        if (newRules.get(selector)[prop] !== value) changedDeclarations.push({ selector, prop, before: value, after: newRules.get(selector)[prop] });
    }
}
assert.equal(changedDeclarations.length, 0, 'Existing global declarations changed');

const mime = { '.css': 'text/css', '.js': 'text/javascript', '.jpeg': 'image/jpeg', '.png': 'image/png' };
const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1:8766');
    if (url.pathname === '/baseline-app.css') { res.setHeader('Content-Type', 'text/css'); res.end(oldCss); return; }
    if (['/', '/foundation', '/employee-form', '/employee-form-before'].includes(url.pathname)) {
        const fixture = url.pathname.startsWith('/employee-form') ? 'employee-form.html' : 'foundation.html';
        let html = fs.readFileSync(path.join(root, 'storage/app/admin-redesign', fixture), 'utf8');
        if (url.pathname.endsWith('-before')) html = html.replace(`/build/${manifest['resources/css/app.css'].file}`, '/baseline-app.css');
        res.setHeader('Content-Type', 'text/html; charset=utf-8'); res.end(html); return;
    }
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/img/')) {
        const publicRoot = path.join(root, 'public');
        const file = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
        if (file.startsWith(publicRoot + path.sep) && fs.existsSync(file) && fs.statSync(file).isFile()) {
            res.setHeader('Content-Type', mime[path.extname(file)] || 'application/octet-stream');
            fs.createReadStream(file).pipe(res); return;
        }
    }
    res.writeHead(404); res.end('Fixture resource not found');
});

let browser;
(async () => {
    await new Promise((resolve, reject) => { server.once('error', reject); server.listen(8766, '127.0.0.1', resolve); });
    const executable = [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    ].find(fs.existsSync);
    assert(executable, 'A current Chrome/Edge installation is required');
    browser = await puppeteer.launch({ executablePath: executable, headless: true, args: ['--no-first-run', '--disable-extensions'] });
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.setRequestInterception(true);
    page.on('request', (request) => {
        const url = new URL(request.url());
        // Existing font/FilePond resources only; never navigate to real app/Teams.
        const allowed = url.origin === 'http://127.0.0.1:8766'
            || ['fonts.googleapis.com', 'fonts.gstatic.com', 'unpkg.com'].includes(url.hostname);
        if (allowed && request.method() === 'GET') request.continue(); else request.abort();
    });
    const viewports = [
        ['desktop', 1920, 1080], ['laptop', 1366, 768], ['tablet', 768, 1024], ['mobile', 390, 844],
    ];
    const viewportResults = [];
    const pause = () => new Promise(resolve => setTimeout(resolve, 120));
    const reverseTab = async () => {
        await page.keyboard.down('Shift');
        await page.keyboard.press('Tab');
        await page.keyboard.up('Shift');
    };
    for (const [name, width, height] of viewports) {
        await page.setViewport({ width, height, deviceScaleFactor: 1 });
        await page.goto('http://127.0.0.1:8766/foundation', { waitUntil: 'networkidle0', timeout: 30000 });
        await page.evaluate(() => document.fonts.ready);
        const state = await page.evaluate(() => ({
            overflow: document.documentElement.scrollWidth > innerWidth,
            sidebarInert: document.querySelector('#admin-sidebar').inert,
            expanded: document.querySelector('[data-sidebar-toggle]').getAttribute('aria-expanded'),
            closeVisible: getComputedStyle(document.querySelector('[data-sidebar-close]')).display !== 'none',
            interLoaded: Array.from(document.fonts).some(font => font.family.includes('Inter') && font.status === 'loaded'),
        }));
        assert(!state.overflow, `${name}: page overflow`);
        assert.equal(state.sidebarInert, width < 1024);
        assert.equal(state.closeVisible, width < 1024);
        await page.screenshot({ path: path.join(output, `${name}.png`), fullPage: true });
        await page.click('[data-sidebar-toggle]');
        await pause();
        if (width < 1024) {
            assert(await page.$eval('.admin-body', el => el.inert));
            assert(await page.$eval('[data-sidebar-close]', el => el === document.activeElement));
            await page.keyboard.press('Tab');
            await reverseTab();
            assert(await page.$eval('[data-sidebar-close]', el => el === document.activeElement));
            await reverseTab();
            assert(await page.$eval('.admin-sidebar__logout button', el => el === document.activeElement));
            await page.screenshot({ path: path.join(output, `${name}-navigation.png`), fullPage: false });
            await page.keyboard.press('Escape');
            await pause();
            assert(await page.$eval('[data-sidebar-toggle]', el => el === document.activeElement));
            assert(await page.$eval('#admin-sidebar', el => el.inert));
        } else {
            assert(await page.$eval('[data-app-shell]', el => el.classList.contains('is-collapsed')));
            assert.equal(await page.$eval('[data-sidebar-toggle]', el => el.getAttribute('aria-expanded')), 'false');
            await page.screenshot({ path: path.join(output, `${name}-collapsed.png`), fullPage: false });
            await page.click('[data-sidebar-toggle]');
        }
        // Exercise the preserved Flowbite data-dropdown-toggle contract.
        await page.click('#fixture-source-trigger');
        await pause();
        assert(await page.$eval('#fixture-source-dropdown', el => getComputedStyle(el).display !== 'none'));
        viewportResults.push({ name, width, height, ...state, sidebarInteraction: 'passed', dropdown: 'passed' });
    }

    // Compare real protected Blade markup against committed global CSS, at matching states.
    const formResults = [];
    const geometry = new Set(['width', 'height', 'inline-size', 'block-size', 'perspective-origin', 'transform-origin']);
    const subpixelEquivalent = (prop, a, b) => {
        if (!geometry.has(prop) || typeof b !== 'string') return false;
        const numbers = value => Array.from(value.matchAll(/(-?[\d.]+)px/g), match => Number(match[1]));
        const first = numbers(a), second = numbers(b);
        return first.length > 0 && first.length === second.length
            && a.replace(/-?[\d.]+px/g, 'px') === b.replace(/-?[\d.]+px/g, 'px')
            && first.every((n, index) => Math.abs(n - second[index]) <= 1 / 32);
    };
    for (const [name, width, height] of viewports) {
        await page.setViewport({ width, height, deviceScaleFactor: 1 });
        const snapshots = [];
        for (const variant of ['before', 'after']) {
            await page.goto(`http://127.0.0.1:8766/employee-form${variant === 'before' ? '-before' : ''}`, { waitUntil: 'networkidle0', timeout: 30000 });
            await page.evaluate(() => document.fonts.ready);
            // Let the existing 500ms employee progress transition settle in both variants.
            await new Promise(resolve => setTimeout(resolve, 700));
            assert.equal(await page.$$eval('[data-admin-workspace]', els => els.length), 0);
            assert.equal(await page.$$eval('link[rel="stylesheet"]', els => els.filter(el => el.href.includes('/admin-')).length), 0);
            snapshots.push(await page.evaluate(() => Array.from(document.querySelectorAll('body *')).filter(el => !['SCRIPT', 'STYLE'].includes(el.tagName)).map(el => {
                const style = getComputedStyle(el);
                // Compare resolved rendering, not newly generated unused custom properties.
                return { tag: el.tagName, id: el.id, classes: el.getAttribute('class'),
                    style: Object.fromEntries(Array.from(style).filter(prop => !prop.startsWith('--'))
                        .map(prop => [prop, style.getPropertyValue(prop)])) };
            })));
            await page.screenshot({ path: path.join(output, `employee-form-${name}-${variant}.png`), fullPage: true });
        }
        let subpixelProperties = 0;
        const differences = snapshots[0].flatMap((element, index) => {
            const changed = Object.keys(element.style).filter(prop => {
                const a = element.style[prop], b = snapshots[1][index]?.style[prop];
                if (a === b) return false;
                if (subpixelEquivalent(prop, a, b)) { subpixelProperties++; return false; }
                return true;
            });
            return changed.length ? [{ index, tag: element.tag, id: element.id, classes: element.classes,
                properties: changed.map(prop => ({ prop, before: element.style[prop], after: snapshots[1][index]?.style[prop] })) }] : [];
        });
        assert.equal(snapshots[0].length, snapshots[1].length, `${name}: form DOM count`);
        if (differences.length) fs.writeFileSync(path.join(output, `form-${name}-differences.json`), JSON.stringify(differences, null, 2));
        assert.equal(differences.length, 0, `${name}: protected form computed styles differ; see form-${name}-differences.json`);
        formResults.push({ name, elementsCompared: snapshots[0].length, differences: differences.length, subpixelProperties,
            geometryTolerancePx: 1 / 32, state: 'first step, blank synthetic employee' });
    }
    assert.equal(errors.length, 0, `Browser JS errors: ${errors.join('; ')}`);
    const report = { fixtureOnly: true, appDatabase: 'disabled', browser: await browser.version(), viewports: viewportResults, protectedForm: formResults, browserErrors: errors, cssIsolation: 'all admin selectors scoped; protected route excludes entry', globalCss: { changedExistingDeclarations: changedDeclarations, removedLegacySelectors: removedSelectors }, limitations: ['Not a live authenticated route regression test', 'Form comparison covers initial synthetic state; no writes/uploads performed', 'Computed style comparison excludes unused custom properties and allows 1/32px geometry rounding', 'No approval of Dashboard pilot or other pages implied'] };
    fs.writeFileSync(path.join(output, 'checks.json'), JSON.stringify(report, null, 2) + '\n');
    console.log(JSON.stringify(report, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => {
    if (browser) await browser.close();
    server.close();
});
