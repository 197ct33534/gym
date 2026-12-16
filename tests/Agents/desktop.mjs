import assert from 'node:assert/strict';
import { pathToFileURL } from 'node:url';
import { join } from 'node:path';
import { createRequire } from 'node:module';
const { FIT_URL: base, FIT_TOOLS: tools, FIT_OUT: outDir, FIT_PASS } = process.env;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const root = join(tools, 'web-agent-testers');
const pw = createRequire(join(root, 'package.json'))('playwright');
const { Recorder } = await import(
    pathToFileURL(join(root, 'plugins/web-agent-testers/scripts/browser.ts'))
);
const rec = new Recorder(pw, {
    url: base + '/login',
    device: 'desktop',
    outDir,
    theme: 'dark',
    persona: { id: 'desktop', locale: 'vi-VN', profile: 'Người tập gym', goal: 'Ghi tập và dinh dưỡng' },
});
try {
    await rec.open();
    const p = rec.page;
    p.setDefaultTimeout(10000);
    await p.setViewportSize({ width: 1314, height: 881 });
    const errors = [];
    p.on('pageerror', (e) => errors.push(e.message));
    p.on('response', (r) => {
        if (r.status() >= 400 && !r.url().endsWith('/404-test')) errors.push(r.status() + ' ' + r.url());
    });
    const go = async (path) => {
            const r = await p.goto(base + path);
            assert.equal(r.status(), path === '/404-test' ? 404 : 200, path);
            assert.equal(new URL(p.url()).pathname, new URL(path, base).pathname);
        },
        sel = (s) => p.locator(s).first(),
        click = (s) => sel(s).click(),
        fill = (n, v) => sel('[name="' + n + '"]').fill(v),
        submit = async (s) => {
            await Promise.all([p.waitForNavigation(), click(s)]);
            if (await p.locator('.field-error,[role=alert]:visible').count())
                throw Error(
                    (await p.locator('.field-error,[role=alert]:visible').allTextContents()).join(' '),
                );
        };

    for (const path of ['/register', '/forgot-password', '/login']) await go(path);
    await fill('email', 'desktop@example.test');
    await fill('password', FIT_PASS);
    await submit('button.primary');
    await go('/dashboard');
    await rec.screen(true);
    const links = await p.locator('#menu nav a').evaluateAll((items) => items.map((a) => a.pathname));
    for (const path of links) {
        await click('#menu nav a[href="' + path + '"]');
        await p.waitForURL(base + path);
        assert.equal(await sel('#menu nav a[aria-current]').getAttribute('href'), path);
    }
    assert.equal(await p.locator('#menu nav a').count(), 11);
    await go('/workout-plans');
    await click('form[action="/workouts"] button');
    await click('[data-dismiss]');
    assert.equal(new URL(p.url()).pathname, '/workout-plans');
    await click('form[action="/workouts"] button');
    await submit('dialog button[data-accept]');
    console.log('started', p.url());
    await click('[data-rest]');
    await p.waitForTimeout(1100);
    assert.match(await sel('#rest').innerText(), /^Nghỉ \d+:\d{2}$/);
    await click('button.text-red-300');
    await submit('dialog button[data-accept]');
    console.log('cancelled', p.url());
    await click('form[action="/workouts"] button');
    await submit('dialog button[data-accept]');
    await fill('reps', '10');
    await fill('load_kg', '15');
    await fill('rest_seconds', '60');
    await submit('form[action$="/sets"] button');
    await click('form[action$="/finish"] button');
    await submit('dialog button[data-accept]');
    assert((await p.innerText('body')).includes('Đã hoàn tất'));
    const log = new URL(p.url()).pathname;
    await go('/profile');
    await fill('age', '28');
    await submit('form[action="/profile"] button.primary');
    assert.equal(await sel('[name=age]').inputValue(), '28');
    await go('/goals');
    await fill('kcal_target', '');
    await click('form[action="/goals"] button.primary');
    console.log('required', await sel('.field-error').innerText());
    await fill('kcal_target', '2450');
    await submit('form[action="/goals"] button.primary');
    assert.equal(await sel('[name=kcal_target]').inputValue(), '2450');
    await go('/progress');
    await click('#record button');
    assert.equal(await p.locator('.field-error').count(), 1);
    await fill('kg', '119.5');
    await fill('waist_cm', '105');
    await submit('#record button');
    console.log('progress', p.url());
    await go('/habits');
    await fill('volume_ml', '250');
    await submit('form[action="/tracking/water"] button');
    await fill('sleep_minutes', '420');
    await fill('active_minutes', '40');
    await submit('form[action^="/tracking/habits"] button.primary');
    console.log('habits', p.url());
    await go('/foods/create');
    await click('button.primary');
    console.log('food missing', await sel('.field-error').innerText());
    for (const [n, v] of Object.entries({
        name: 'Thử món',
        preparation: 'Sống',
        source: 'Nhãn thử',
        serving_label: 'Suất',
        serving_size: '100',
        kcal: '100',
        protein_g: '5',
        fat_g: '4',
        carbs_g: '11',
    }))
        await fill(n, v);
    await submit('form[action="/foods"] button.primary');
    console.log('food', p.url());
    await go('/meal-plans');
    await fill('title', 'Tuần thử');
    await submit('form[action="/meal-plans"] button');
    console.log('plan', p.url());
    const plan = new URL(p.url()).pathname;
    await go('/diary');
    await p.fill('input[type=search]', 'uc ga');
    await p.waitForFunction(() => document.querySelectorAll('.ingredient-options button').length === 1);
    assert.match(await sel('.ingredient-options').innerText(), /Ức gà/);
    console.log(
        await sel('.ingredient-options')
            .innerText()
            .then((s) => s.slice(0, 78)),
    );
    await click('.ingredient-options button');
    let amount = 'items[0][amount]';
    const unit = 'select[name$="[unit]"]';
    console.log('preview', await sel('#add output').innerText());
    await fill(amount, '150');
    assert.match(await sel('#add output').innerText(), /15\.000 g/);
    await p.selectOption(unit, 'g');
    await fill(amount, '0');
    await click('form[action="/meals"] button.primary');
    console.log(await sel('.field-error').innerText());
    await fill(amount, '150');
    await submit('form[action="/meals"] button.primary');
    assert.match(await sel('.nutrient-strip').innerText(), /247,5 kcal/);
    await click('section.tile details summary');
    await click('form[action^="/items/"] button.text-red-300');
    await click('[data-dismiss]');
    await click('form[action^="/items/"] button.text-red-300');
    await submit('dialog button[data-accept]');
    assert.equal(await p.locator('section.tile details').count(), 0);
    await go('/dashboard');
    assert.equal(await p.locator('.matrix .done').count(), 1);
    assert.equal(await p.locator('#menu a[aria-current]').count(), 1);
    await click('[aria-label="Ngày trước"]');
    console.log('prev', await sel('.training-hero').innerText());
    await go('/reports');
    await click('a[href*="period=month"]');
    console.log('month', p.url());
    await go('/');
    await click('#install-guide summary');
    await click('a[href="/workout-plans"]');
    assert.equal(new URL(p.url()).pathname, '/workout-plans');
    await go('/');
    await click('a.primary');
    assert.equal(new URL(p.url()).pathname, '/dashboard');
    await go('/exercises');
    await p.fill('#exercise-query', 'keo xo');
    assert.equal(await p.locator('[data-exercise]:visible').count(), 1);
    await click('article:visible summary');
    console.log('guide', await sel('article:visible p').innerText());
    for (const path of ['/foods', '/diary', plan + '/edit-item?day=0&slot=lunch']) {
        await go(path);
        const nav = p.locator('nav[aria-label="Phân trang"]');
        assert.equal(await nav.count(), 1, path);
        await nav.scrollIntoViewIfNeeded();
        const y = await p.evaluate(() => scrollY);
        await nav.getByText('Tiếp').click();
        await nav.getByText('Trang 2', { exact: false }).waitFor();
        if (y > 150) assert.ok((await p.evaluate(() => scrollY)) > 0, path);
    }
    await go('/conversations');
    assert(!(await p.getByText('+ Hỏi mới').count()));
    console.log(
        'AI',
        await sel('main')
            .innerText()
            .then((v) => v.slice(-140)),
    );
    await go('/recognitions');
    assert(!/API_KEY/.test(await p.innerText('main')));
    await go('/404-test');
    console.log('404', await p.title());
    for (const path of [
        '/',
        '/profile',
        '/dashboard',
        '/workout-plans',
        '/workouts',
        log,
        '/exercises',
        '/workout-plans/create',
        '/foods',
        '/foods/create',
        '/diary',
        '/progress',
        '/goals',
        '/reports',
        '/habits',
        '/conversations',
        '/recognitions',
        '/meal-plans',
        plan,
        '/404-test',
    ]) {
        await go(path);
        if (['/progress', '/reports', '/diary', '/workout-plans'].includes(path)) await rec.screen();
        for (const width of [360, 768, 1314]) {
            await p.setViewportSize({ width, height: 881 });
            await p.waitForTimeout(80);
            let outside = await p.evaluate(() =>
                document.documentElement.scrollWidth > innerWidth
                    ? [...document.querySelectorAll('main *,header *,footer *')]
                          .filter((e) => e.getBoundingClientRect().right > innerWidth)
                          .slice(0, 4)
                          .map((e) => e.tagName + e.className.toString().slice(0, 24))
                    : null,
            );
            if (outside) errors.push({ path, width, outside });
        }
        if (path === '/dashboard')
            assert.match(
                await sel('.daypicker label').getAttribute('data-date-display'),
                /^\d{2}\/\d{2}\/\d{4}$/,
            );
    }
    await go('/dashboard');
    assert.equal(await sel('.dial b').innerText(), '0');
    console.log('responsive done');
    assert.deepEqual(errors, []);
} finally {
    await rec.close();
}
