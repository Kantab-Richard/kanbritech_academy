const { chromium } = require(process.argv[2]);
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
(async () => {
  const root = process.argv[3], base = 'http://127.0.0.1:8002';
  const browser = await chromium.launch({ headless: true, channel: 'chrome', args: ['--disable-gpu', '--renderer-process-limit=2'] });
  try {
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  context.setDefaultTimeout(120000); context.setDefaultNavigationTimeout(120000);
  await context.route('https://fonts.googleapis.com/**', route => route.fulfill({ body: '' }));
  const page = await context.newPage(), errors = [];
  page.on('pageerror', error => errors.push(error.message));
  const shots = path.join(root, 'storage/qa/seo'); fs.mkdirSync(shots, { recursive: true });
    let response = await context.request.get(base + '/sitemap.xml');
    assert.equal(response.status(), 200); assert.ok(response.headers()['content-type'].includes('xml'));
    const xml = await response.text();
    await page.goto(base + '/site-map', { waitUntil: 'domcontentloaded' });
    assert.ok(await page.evaluate(source => {
      const doc = new DOMParser().parseFromString(source, 'application/xml');
      return !doc.querySelector('parsererror') && doc.getElementsByTagName('loc').length >= 111;
    }, xml));
    assert.ok(xml.includes('course=html&amp;topic=hex'));
    assert.ok(!xml.includes('/admin') && !xml.includes('/login') && !xml.includes('.php'));
    const lessonLinks = page.locator('.sections a'); assert.ok(await lessonLinks.count() >= 109);
    const schema = JSON.parse(await page.locator('#seo-schema').textContent()); assert.equal(schema['@type'], 'ItemList');
    await page.screenshot({ path: path.join(shots, 'directory-desktop.png') });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: path.join(shots, 'directory-mobile.png') });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    response = await context.request.get(base + '/robots.txt'); assert.ok((await response.text()).includes('Disallow: /'));
    assert.ok((await context.request.get(base + '/login')).headers()['x-robots-tag'].includes('noindex'));
    response = await context.request.get(base + '/course?course=html&topic=not-a-real-lesson'); assert.equal(response.status(), 404);
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto(base + '/course?course=html&topic=hex', { waitUntil: 'domcontentloaded' });
    assert.ok((await page.title()).includes('HEX'));
    assert.ok((await page.locator('link[rel=canonical]').getAttribute('href')).endsWith('topic=hex'));
    await page.locator('[data-course-topic-link][data-topic-slug="elements"]').first().click();
    await page.waitForFunction(() => document.title.includes('HTML Elements'));
    assert.ok((await page.locator('link[rel=canonical]').getAttribute('href')).endsWith('topic=elements'));
    assert.ok((await page.locator('meta[property="og:url"]').getAttribute('content')).endsWith('topic=elements'));
    assert.ok((await page.locator('meta[name=description]').getAttribute('content')).length > 20);
    assert.deepEqual(errors, []);
    console.log('PASS: valid sitemap XML, server-rendered directory, nested lessons, mobile layout, private/local noindex, 404s, and AJAX metadata.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
