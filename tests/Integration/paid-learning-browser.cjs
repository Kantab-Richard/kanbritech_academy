const { chromium } = require(process.argv[2]);
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
(async () => {
  const root = process.argv[3], state = JSON.parse(fs.readFileSync(path.join(root, 'storage/qa/paid-test.json')));
  const keepFixtureSessions = setInterval(() => {
    for (const account of Object.values(state.accounts)) {
      const file = path.join(root, 'storage/sessions', 'sess_' + account.session);
      if (fs.existsSync(file)) fs.utimesSync(file, new Date(), new Date());
    }
  }, 10000);
  const base = 'http://127.0.0.1:8002';
  const browser = await chromium.launch({ headless: true, channel: 'chrome' });
  const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const student = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
  const guest = await browser.newContext();
  for (const context of [admin, student, guest]) { context.setDefaultTimeout(120000); context.setDefaultNavigationTimeout(120000); }
  for (const [context, account] of [[admin, state.accounts.admin], [student, state.accounts.student]]) {
    await context.addCookies([{ name: 'PHPSESSID', value: account.session, domain: '127.0.0.1', path: '/' }]);
    await context.route('https://fonts.googleapis.com/**', route => route.fulfill({ body: '' }));
    await context.route('https://cdn.tailwindcss.com/**', route => route.fulfill({ contentType: 'application/javascript', body: 'window.tailwind = {};' }));
  }
  const post = (context, account, data) => context.request.post(base + '/api/learning.php', { data: { ...data, _csrf: account.csrf, course: state.course } });
  const page = await admin.newPage(), learner = await student.newPage();
  const errors = [];
  for (const p of [page, learner]) p.on('pageerror', error => errors.push(error.message));
  const ready = () => page.waitForFunction(() => document.querySelector('.studio-main')?.getAttribute('aria-busy') === 'false');
  const shots = path.join(root, 'storage/qa/paid-learning'); fs.mkdirSync(shots, { recursive: true });
  try {
    for (const context of [guest, student]) {
      const locked = await context.request.get(`${base}/course?course=${state.course}&topic=one`, { timeout: 120000 });
      assert.ok(!(await locked.text()).includes('PRIVATE-PAID-LESSON-ONE'));
      assert.equal((await context.request.get(`${base}/api/course-topic.php?course=${state.course}&topic=one`)).status(), 403);
    }
    assert.equal((await guest.request.get(base + '/api/learning.php')).status(), 401);
    assert.equal((await student.request.get(base + '/api/learning.php')).status(), 403);
    assert.equal((await post(student, state.accounts.student, { action: 'enroll', user_id: state.accounts.student.id })).status(), 403);
    assert.equal((await post(student, state.accounts.student, { action: 'complete', topic: 'one', completed: true })).status(), 403);
    assert.equal((await admin.request.post(base + '/api/learning.php', { data: { action: 'enroll', course: state.course, user_id: state.accounts.student.id } })).status(), 419);
    const free = await guest.request.get(base + '/course?course=html&topic=introduction');
    assert.ok(!(await free.text()).includes('data-paid-progress'));
    const freeTrack = await student.request.post(base + '/api/learning.php', { data: { action: 'visit', course: 'html', topic: 'introduction', _csrf: state.accounts.student.csrf } });
    assert.equal(freeTrack.status(), 422);
    console.log('PASS: guest/non-enrolled restrictions, admin authorization, CSRF, free course isolation.');
    await page.goto(`${base}/admin/lessons?course=${state.course}`); await ready();
    await page.getByRole('button', { name: 'Course settings', exact: true }).click();
    const settings = page.locator('#settings');
    assert.equal(await settings.getByLabel('Course access').inputValue(), 'paid');
    await settings.getByLabel('Category', { exact: true }).fill('Testing');
    await settings.getByLabel('Price', { exact: true }).fill('120.50');
    await settings.getByRole('button', { name: 'Save settings' }).click();
    await page.locator('#studio-message').filter({ hasText: 'Course settings saved.' }).waitFor(); await ready();
    assert.equal(JSON.parse(fs.readFileSync(path.join(root, 'content/courses', state.course, 'course.json'))).price, '120.50');
    await page.goto(base + '/admin/enrollments'); await ready();
    await page.getByLabel('Student email').fill(state.accounts.student.email);
    await page.locator('#enrollment-course').selectOption(state.course);
    await page.getByLabel('Payment confirmed / access approved').check();
    await page.getByRole('button', { name: 'Grant enrollment' }).click(); await ready();
    await page.locator('#enrollments-body').getByText(state.accounts.student.email, { exact: true }).waitFor();
    await page.screenshot({ path: path.join(shots, 'enrollments-desktop.png') });
    assert.equal((await student.request.get(`${base}/api/course-topic.php?course=${state.course}&topic=one`)).status(), 200);
    await learner.goto(`${base}/course?course=${state.course}&topic=one`, { waitUntil: 'domcontentloaded' });
    await learner.getByText('PRIVATE-PAID-LESSON-ONE', { exact: true }).waitFor();
    await learner.getByLabel('Lesson completed').check();
    await learner.locator('[data-progress-status]').filter({ hasText: '50% complete' }).waitFor();
    await learner.reload({ waitUntil: 'domcontentloaded' });
    assert.ok(await learner.getByLabel('Lesson completed').isChecked());
    const visitTwo = learner.waitForResponse(response => response.url().endsWith('/api/learning.php') && response.request().postDataJSON()?.action === 'visit');
    await learner.goto(`${base}/course?course=${state.course}&topic=two`, { waitUntil: 'domcontentloaded' });
    assert.equal((await visitTwo).status(), 200);
    await learner.goto(base + '/user_dashboard', { waitUntil: 'domcontentloaded' });
    await learner.getByText('1 of 2 lessons completed', { exact: false }).waitFor();
    const resume = learner.getByRole('link', { name: 'Continue learning' });
    assert.ok((await resume.getAttribute('href')).includes('topic=two'));
    await learner.screenshot({ path: path.join(shots, 'dashboard-desktop.png') });
    await learner.setViewportSize({ width: 390, height: 844 });
    await learner.screenshot({ path: path.join(shots, 'dashboard-mobile.png') });
    assert.ok(await learner.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: path.join(shots, 'enrollments-mobile.png') });
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
    page.once('dialog', dialog => dialog.accept());
    await page.locator(`[data-revoke-user="${state.accounts.student.id}"][data-revoke-course="${state.course}"]`).click(); await ready();
    assert.equal((await student.request.get(`${base}/api/course-topic.php?course=${state.course}&topic=one`)).status(), 403);
    assert.equal((await post(student, state.accounts.student, { action: 'complete', topic: 'one' })).status(), 403);
    await post(admin, state.accounts.admin, { action: 'enroll', user_id: state.accounts.student.id });
    const restored = await post(student, state.accounts.student, { action: 'visit', topic: 'two' });
    assert.equal((await restored.json()).progress.percent, 50);
    const undone = await post(student, state.accounts.student, { action: 'complete', topic: 'one', completed: false });
    assert.equal((await undone.json()).progress.percent, 0);
    assert.deepEqual(errors, []);
    console.log('PASS: settings, enrollment UI, paid lesson access, persistent completion, resume, mobile layouts, revocation and retained progress.');
  } finally { clearInterval(keepFixtureSessions); await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
