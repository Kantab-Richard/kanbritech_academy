const { chromium } = require(process.argv[2]);
const assert = require('node:assert/strict');
const path = require('node:path');
(async () => {
  const browser = await chromium.launch({ channel: 'chrome', headless: true, args: ['--disable-gpu', '--renderer-process-limit=2'] });
  try {
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    for (const [route, label] of [['/coding', 'Coding'], ['/tutorials?class=basic-9', 'School Learning'], ['/past-questions?exam=waec', 'Past Questions'], ['/tuition', 'Tuition'], ['/course?course=html&topic=elements', 'Coding']]) {
      await page.goto('http://127.0.0.1:8002' + route);
      const active = page.locator('button[data-nav-section][aria-current="true"]');
      assert.equal(await active.getAttribute('data-nav-section'), label);
      for (const dark of [true, false]) {
        await page.evaluate(dark => document.documentElement.classList.toggle('dark', dark), dark);
        await page.waitForFunction(({ dark }) => getComputedStyle(document.querySelector('button[data-nav-section][aria-current="true"]')).backgroundColor === (dark ? 'rgb(25, 61, 53)' : 'rgb(223, 243, 235)'), { dark });
        assert.equal(await active.evaluate(element => getComputedStyle(element).backgroundColor), dark ? 'rgb(25, 61, 53)' : 'rgb(223, 243, 235)');
      }
    }
    await page.evaluate(() => document.documentElement.classList.add('dark'));
    await page.waitForFunction(() => getComputedStyle(document.querySelector('button[data-nav-section][aria-current="true"]')).backgroundColor === 'rgb(25, 61, 53)');
    await page.screenshot({ path: path.join(process.argv[3], 'storage/qa/navigation-active-desktop.png') });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('[data-mobile-menu-button]').click();
    const mobile = page.locator('[data-mobile-menu] a[aria-current="true"]');
    assert.equal(await mobile.textContent(), 'Coding');
    assert.equal(await mobile.evaluate(element => getComputedStyle(element).backgroundColor), 'rgb(25, 61, 53)');
    await page.screenshot({ path: path.join(process.argv[3], 'storage/qa/navigation-active-mobile.png') });
    console.log('PASS: current section remains highlighted on nested pages, light/dark desktop and mobile menus.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
