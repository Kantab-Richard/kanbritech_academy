const { chromium } = require(process.argv[2]);
const assert = require('node:assert/strict');

(async () => {
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  const page = await browser.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  try {
    await page.goto('http://127.0.0.1:8002/course.php?course=html&topic=hex', { waitUntil: 'domcontentloaded' });
    assert.equal(new URL(page.url()).pathname, '/course');
    assert.equal(new URL(page.url()).searchParams.get('topic'), 'hex');
    await page.locator('.kb-course-sidebar [data-topic-slug="rgb"]').click();
    await page.waitForURL('**/course?course=html&topic=rgb');
    assert.equal(await page.locator('.kb-course-lesson-title').textContent(), 'RGB');
    await page.reload({ waitUntil: 'domcontentloaded' });
    assert.equal(await page.locator('.kb-course-lesson-title').textContent(), 'RGB');
    await page.goto('http://127.0.0.1:8002/login.php', { waitUntil: 'domcontentloaded' });
    assert.equal(new URL(page.url()).pathname, '/login');
    await page.getByRole('link', { name: 'Register for free' }).click();
    assert.equal(new URL(page.url()).pathname, '/register');
    await page.goto('http://127.0.0.1:8002/index.php', { waitUntil: 'domcontentloaded' });
    assert.equal(new URL(page.url()).pathname, '/');
    assert.deepEqual(errors, []);
    console.log('PASS: clean browser addresses, sidebar AJAX navigation, reload, registration links, and home redirect.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
