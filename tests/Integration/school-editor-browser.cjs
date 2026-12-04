const { chromium } = require(process.argv[2]);
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const assert = require('node:assert/strict');
const root = process.argv[3], base = 'http://127.0.0.1:8002';
const token = crypto.randomBytes(6).toString('hex');
const slug = 'school-browser-' + token, sectionTitle = 'Browser Test ' + token;
(async () => {
  let browser, context, uploaded, savedRevision;
  const original = fs.readFileSync(path.join(root, 'content/school-outlines.json'), 'utf8');
  const originalData = JSON.parse(original);
  const auth = JSON.parse(fs.readFileSync(path.join(root, 'storage/qa/studio-auth.json'), 'utf8'));
  const api = async data => {
    const response = await context.request.post(base + '/api/school-lessons.php', { data: { ...data, _csrf: auth.csrf } });
    return { response, data: await response.json() };
  };
  try {
    browser = await chromium.launch({ channel: 'chrome', headless: true, args: ['--disable-gpu', '--renderer-process-limit=2'] });
    context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
    await context.addCookies([{ name: 'PHPSESSID', value: auth.session, url: base }]);
    const page = await context.newPage();
    page.setDefaultTimeout(10000);
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    const response = await page.goto(base + '/admin/school-lessons?class=basic-9&subject=mathematics');
    assert.equal(response.status(), 200);
    await page.waitForFunction(() => !document.querySelector('#school-new').disabled);
    await page.getByRole('button', { name: 'New lesson', exact: true }).click();
    await page.getByLabel('Title', { exact: true }).fill('Browser Lesson ' + token);
    await page.getByLabel('URL name', { exact: true }).fill(slug);
    await page.getByLabel('Section', { exact: true }).selectOption('new');
    await page.getByLabel('New section title', { exact: true }).fill(sectionTitle);
    await page.getByLabel('Summary', { exact: true }).fill('A test summary.');
    await page.getByLabel('Lesson content', { exact: true }).fill('Learn place value.\n<script>window.shouldNotRun = true</script>');
    const imageBytes = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j9f8AAAAASUVORK5CYII=', 'base64');
    const uploadResponse = page.waitForResponse(response => response.url().endsWith('/api/school-lessons.php') && response.request().method() === 'POST');
    await page.locator('#school-upload').setInputFiles({ name: 'lesson.png', mimeType: 'image/png', buffer: imageBytes });
    const upload = await (await uploadResponse).json();
    assert.equal(upload.success, true, JSON.stringify(upload)); uploaded = upload.image.src;
    await page.getByLabel('Alternative text', { exact: true }).fill('Place value diagram');
    await page.getByLabel('Caption', { exact: true }).fill('A test image caption');
    await page.getByRole('tab', { name: 'Preview', exact: true }).click();
    const preview = page.frameLocator('#school-preview-frame');
    await preview.getByRole('heading', { name: 'Browser Lesson ' + token }).waitFor();
    await preview.getByAltText('Place value diagram').waitFor();
    assert.equal(await preview.locator('script').count(), 0);
    assert.ok(await preview.getByAltText('Place value diagram').evaluate(image => image.complete && image.naturalWidth > 0));
    await page.getByRole('tab', { name: 'Write', exact: true }).click();
    await page.getByRole('button', { name: 'Save lesson', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('#school-save-state').textContent === 'Saved');
    const state = await (await context.request.get(base + '/api/school-lessons.php?class=basic-9&subject=mathematics')).json();
    savedRevision = state.revision;
    assert.equal(state.rows.find(row => row.topic.slug === slug).topic.status, 'draft');
    const url = base + '/tutorials?' + new URLSearchParams({ class: 'basic-9', subject: 'mathematics', topic: slug });
    assert.equal((await context.request.get(url)).status(), 404, 'A draft cannot be accessed publicly, even by an admin.');
    assert.ok(!(await (await context.request.get(base + '/sitemap.xml')).text()).includes('topic=' + slug));
    const missingCsrf = await context.request.post(base + '/api/school-lessons.php', { data: { action: 'delete' } });
    assert.equal(missingCsrf.status(), 419);
    const badUpload = await context.request.post(base + '/api/school-lessons.php', { multipart: { action: 'upload', _csrf: auth.csrf, image: { name: 'not-an-image.png', mimeType: 'image/png', buffer: Buffer.from('<?php echo "bad";') } } });
    assert.equal(badUpload.status(), 422);
    const conflict = await api({ action: 'delete', class: 'basic-9', subject: 'mathematics', original_slug: slug, revision: 'stale' });
    assert.equal(conflict.response.status(), 409);
    await page.getByLabel('Status', { exact: true }).selectOption('published');
    await page.getByRole('button', { name: 'Save lesson', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('#school-save-state').textContent === 'Saved');
    const published = await (await context.request.get(base + '/api/school-lessons.php?class=basic-9&subject=mathematics')).json(); savedRevision = published.revision;
    const publicPage = await context.newPage();
    assert.equal((await publicPage.goto(url)).status(), 200);
    await publicPage.getByAltText('Place value diagram').waitFor();
    assert.ok(await publicPage.getByAltText('Place value diagram').evaluate(image => image.complete && image.naturalWidth > 0));
    assert.ok((await (await context.request.get(base + '/sitemap.xml')).text()).includes('topic=' + slug));
    const shots = path.join(root, 'storage/qa/school-editor'); fs.mkdirSync(shots, { recursive: true });
    await page.screenshot({ path: path.join(shots, 'desktop.png'), fullPage: true });
    await publicPage.screenshot({ path: path.join(shots, 'published.png') });
    for (const width of [1024, 390]) {
      await page.setViewportSize({ width, height: 900 });
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `Editor overflow at ${width}`);
      await page.screenshot({ path: path.join(shots, width + '-editor.png'), fullPage: true });
    }
    await page.getByLabel('Lesson content', { exact: true }).fill('Unsaved change');
    page.once('dialog', dialog => dialog.dismiss());
    await page.getByRole('button', { name: 'New lesson', exact: true }).click();
    assert.equal(await page.getByLabel('Lesson content', { exact: true }).inputValue(), 'Unsaved change');
    page.once('dialog', dialog => dialog.accept());
    await page.reload();
    await page.waitForFunction(() => !document.querySelector('#school-new').disabled);
    await page.locator(`[data-school-topic="${slug}"]`).click();
    await page.getByLabel('Status', { exact: true }).selectOption('draft');
    await page.getByRole('button', { name: 'Save lesson', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('#school-save-state').textContent === 'Saved');
    const draft = await (await context.request.get(base + '/api/school-lessons.php?class=basic-9&subject=mathematics')).json(); savedRevision = draft.revision;
    assert.equal((await context.request.get(url)).status(), 404);
    page.once('dialog', dialog => dialog.accept());
    await page.getByRole('button', { name: 'Remove lesson', exact: true }).click();
    await page.waitForFunction(() => document.querySelector('#school-form').hidden);
    const deleted = await (await context.request.get(base + '/api/school-lessons.php?class=basic-9&subject=mathematics')).json(); savedRevision = deleted.revision;
    assert.ok(!deleted.rows.some(row => row.topic.slug === slug));
    assert.deepEqual(errors, []);
    console.log('PASS: school editor UI, upload/preview/image rendering, create draft, public and sitemap isolation, publish/unpublish, input validation, CSRF, revision conflict, unsaved changes, desktop/mobile and removal.');
  } finally {
    if (context) {
      const response = await context.request.get(base + '/api/education.php?file=school-outlines.json');
      const current = await response.json();
      if (current.success) {
        const data = JSON.parse(current.content);
        const subjects = data.classes['basic-9'];
        if (subjects?.mathematics) subjects.mathematics = subjects.mathematics.filter(section => section.title !== sectionTitle);
        if (!originalData.classes['basic-9']?.mathematics && subjects?.mathematics?.length === 0) delete subjects.mathematics;
        if (!originalData.classes['basic-9'] && subjects && Object.keys(subjects).length === 0) delete data.classes['basic-9'];
        if (Object.keys(data.classes).length === 0 && !Array.isArray(originalData.classes)) data.classes = {};
        // Restore bytes only when no unrelated content changed during the browser test.
        assert.deepEqual(data, originalData, 'Unrelated content changed; do not overwrite it.');
        const restored = await context.request.post(base + '/api/education.php', { data: { _csrf: auth.csrf, file: 'school-outlines.json', content: original, revision: current.revision } });
        assert.equal(restored.status(), 200);
      }
    }
    if (browser) await browser.close();
    if (uploaded && /^\/assets\/images\/school\/[a-f0-9]{32}\.png$/.test(uploaded)) fs.unlinkSync(path.join(root, 'public', uploaded));
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
