const { chromium } = require(process.argv[2] || 'playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');

(async () => {
  let browser;
  try {
    browser = await chromium.launch({ headless: true });
  } catch {
    browser = await chromium.launch({ headless: true, channel: 'chrome' });
  }
  const context = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  const base = process.env.HTML_COURSE_URL || 'http://127.0.0.1:8002';
  const root = process.argv[3] || path.resolve(__dirname, '../..');
  const shots = path.join(root, 'storage/qa/html-course');
  fs.mkdirSync(shots, { recursive: true });
  const manifest = JSON.parse(fs.readFileSync(path.join(root, 'content/courses/html/course.json'), 'utf8'));
  const topics = [];
  const collect = items => items.forEach(item => { topics.push(item); collect(item.topics || []); });
  manifest.sections.forEach(section => collect(section.topics));
  try {
    for (const topic of process.env.HTML_SKIP_API ? [] : topics) {
      const response = await context.request.get(`${base}/api/course-topic.php?course=html&topic=${encodeURIComponent(topic.slug)}`);
      assert.equal(response.status(), 200, topic.slug);
      const body = await response.json();
      assert.equal(body.success, true, topic.slug);
      assert.equal(body.data.topic.slug, topic.slug);
      assert.ok(body.data.lesson_html.includes('kb-course-lesson-content'), topic.slug);
    }
    const open = async slug => {
      const response = await page.goto(`${base}/course.php?course=html&topic=${slug}`, { waitUntil: 'domcontentloaded' });
      assert.equal(response.status(), 200);
      await page.waitForLoadState('load');
      await page.locator('.kb-course-lesson-title').waitFor();
      await page.evaluate(() => document.fonts.ready);
      if (await page.locator('.kb-course-preview-frame').count()) {
        const height = await page.frameLocator('.kb-course-preview-frame').locator('body').evaluate(body => Math.max(body.scrollHeight, body.offsetHeight));
        await page.waitForFunction(expected => document.querySelector('.kb-course-preview-frame').getBoundingClientRect().height >= expected, height);
      }
    };
    await open('introduction');
    await page.screenshot({ path: path.join(shots, 'desktop.png'), fullPage: false });
    await page.locator('.kb-course-sidebar [data-topic-slug="rgb"]').click();
    await page.waitForURL('**topic=rgb');
    assert.equal(await page.locator('.kb-course-lesson-title').textContent(), 'RGB');
    const answer = page.locator('.kb-course-lesson-content details');
    await answer.locator('summary').click();
    assert.equal(await answer.getAttribute('open'), '');
    await open('quiz');
    await page.waitForFunction(() => document.querySelector('.kb-course-preview-frame')?.getBoundingClientRect().height > 600);
    let frame = page.frameLocator('.kb-course-preview-frame');
    for (let i = 1; i <= 8; i++) await frame.locator(`input[name="q${i}"][value="1"]`).check();
    await frame.getByRole('button', { name: 'Check answers', exact: true }).click();
    await frame.locator('#score').filter({ hasText: '8 / 8 correct' }).waitFor();
    await frame.getByRole('button', { name: 'Reset', exact: true }).click();
    assert.equal(await frame.locator('#score').textContent(), '');
    console.log('PASS: quiz scoring and reset.');
    await open('px-to-em');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.getByRole('button', { name: 'Convert', exact: true }).click();
    await frame.locator('#converted').filter({ hasText: '1.5em' }).waitFor();
    await frame.locator('#px').fill('0');
    await frame.getByRole('button', { name: 'Convert', exact: true }).click();
    assert.equal(await frame.locator('#converted').textContent(), '0em');
    console.log('PASS: converter, including zero.');
    await open('editor');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.locator('#source').fill('<h1>Edited practice page</h1>');
    await frame.getByRole('button', { name: 'Run HTML', exact: true }).click();
    await frame.frameLocator('#preview').getByRole('heading', { name: 'Edited practice page' }).waitFor();
    console.log('PASS: practice editor.');
    await open('buttons');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.getByRole('button', { name: 'Say hello' }).click();
    assert.equal(await frame.locator('#greeting').textContent(), 'Hello, learner!');
    await open('canvas');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.locator('canvas').waitFor();
    assert.ok(await frame.locator('canvas').evaluate(canvas => canvas.getContext('2d').getImageData(25, 25, 1, 1).data[3] > 0));
    await open('images');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.locator('img').evaluate(img => img.decode());
    assert.ok(await frame.locator('img').evaluate(img => img.naturalWidth > 0));
    await open('forms');
    frame = page.frameLocator('.kb-course-preview-frame');
    await frame.getByLabel('Full name').fill('Ama');
    await frame.getByRole('button', { name: 'Preview registration' }).click();
    await frame.locator('#result').filter({ hasText: 'Welcome, Ama' }).waitFor();
    console.log('PASS: button, canvas, image, and form.');
    await page.setViewportSize({ width: 390, height: 844 });
    for (const slug of ['introduction', 'tables', 'quiz', 'editor', 'keyboard-shortcuts']) {
      await open(slug);
      assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), `Mobile overflow: ${slug}`);
    }
    await page.screenshot({ path: path.join(shots, 'mobile.png'), fullPage: false });
    assert.deepEqual(errors, [], 'Browser JavaScript errors');
    console.log(`PASS: ${process.env.HTML_SKIP_API ? 'API checks skipped; ' : topics.length + ' topic API responses; '}desktop/mobile layout, sidebar navigation, practice disclosure, quiz, converter, editor, button, canvas, image, and form.`);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
