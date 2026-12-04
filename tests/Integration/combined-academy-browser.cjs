const { chromium } = require(process.argv[2]);
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = process.argv[3];
const base = 'http://127.0.0.1:8002';
(async () => {
  const fixture = 'past-questions/combine-browser-' + require('node:crypto').randomBytes(6).toString('hex') + '.txt';
  const fixturePath = path.join(root, 'content', fixture);
  fs.writeFileSync(fixturePath, 'Browser-only test content.');
  let browser;
  try {
    browser = await chromium.launch({ channel: 'chrome', headless: true, args: ['--disable-gpu', '--renderer-process-limit=2'] });
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const shots = path.join(root, 'storage/qa/combined-academy');
    fs.mkdirSync(shots, { recursive: true });
    for (const width of [1440, 1024, 390]) {
      await page.setViewportSize({ width, height: 900 });
      for (const route of ['/', '/coding', '/tutorials?class=basic-9&subject=mathematics', '/past-questions?exam=waec&subject=mathematics&year=2026&paper=objectives', '/tuition']) {
        const response = await page.goto(base + route);
        assert.equal(response.status(), 200, route);
        await page.locator('main h1').waitFor();
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `Overflow at ${width} ${route}`);
        assert.equal(await page.locator('link[rel="canonical"]').count(), 1);
        if (route === '/') {
          assert.equal(await page.locator('.academy-areas > a').count(), 4);
          assert.equal(await page.locator('.academy-course').count(), 10);
        }
        await page.screenshot({ path: path.join(shots, `${width}-${route === '/' ? 'home' : route.slice(1).split('?')[0]}.png`), fullPage: false });
      }
    }
    await page.goto(base + '/');
    await page.locator('[data-mobile-menu-button]').click();
    await page.locator('[data-mobile-menu] a', { hasText: 'Past Questions' }).click();
    await page.waitForURL('**/past-questions');
    await page.goto(base + '/course?course=html&topic=elements');
    await page.locator('[data-try-coding]').click();
    await page.locator('[data-code-editor="html"]').fill('<h1>Combined academy test</h1>');
    await page.locator('[data-coding-run]').click();
    await page.frameLocator('[data-coding-preview]').getByText('Combined academy test').waitFor();
    await page.locator('[data-coding-close]').first().click();
    await page.locator('#kb-coding-dialog').waitFor({ state: 'hidden' });
    const anonymous = await page.request.get(base + '/api/education.php');
    assert.equal(anonymous.status(), 401);
    const auth = JSON.parse(fs.readFileSync(path.join(root, 'storage/qa/studio-auth.json'), 'utf8'));
    await page.context().addCookies([{ name: 'PHPSESSID', value: auth.session, url: base }]);
    await page.goto(base + '/admin/education');
    await page.locator('#education-file option[value="school-outlines.json"]').waitFor({ state: 'attached' });
    await page.locator('#education-file').selectOption('school-outlines.json');
    await page.waitForFunction(() => !document.querySelector('#education-content').disabled);
    const original = await page.locator('#education-content').inputValue();
    const loaded = await (await page.request.get(base + '/api/education.php?file=school-outlines.json')).json();
    assert.equal((await page.request.post(base + '/api/education.php', { data: { file: 'school-outlines.json', content: original, revision: loaded.revision } })).status(), 419);
    assert.equal((await page.request.get(base + '/api/education.php?file=../.env')).status(), 422);
    assert.equal((await page.request.post(base + '/api/education.php', { data: { _csrf: auth.csrf, file: 'school-outlines.json', content: original, revision: 'stale' } })).status(), 409);
    assert.equal((await page.request.post(base + '/api/education.php', { data: { _csrf: auth.csrf, file: 'school-outlines.json', content: '{"classes":7}', revision: loaded.revision } })).status(), 422);
    await page.locator('#education-file').selectOption(fixture);
    await page.waitForFunction(() => document.querySelector('#education-content').value === 'Browser-only test content.');
    await page.locator('#education-content').fill('Edited browser-only test content.');
    await Promise.all([page.waitForResponse(response => response.url().endsWith('/api/education.php') && response.request().method() === 'POST'), page.getByRole('button', { name: 'Save changes', exact: true }).click()]);
    await page.getByRole('status').filter({ hasText: 'Saved.' }).waitFor();
    assert.equal(fs.readFileSync(fixturePath, 'utf8'), 'Edited browser-only test content.');
    await page.screenshot({ path: path.join(shots, 'admin-mobile.png') });
    assert.deepEqual(errors, []);
    console.log('PASS: desktop/mobile routes, no overflow, navigation, coding popup, unified admin, authorization, CSRF, traversal rejection, conflict protection, validation and fixture save.');
  } finally { if (browser) await browser.close(); if (fs.existsSync(fixturePath)) fs.unlinkSync(fixturePath); }
})().catch(error => { console.error(error); process.exitCode = 1; });
