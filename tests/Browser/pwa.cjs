const {chromium} = require('playwright-core');
const assert = require('node:assert/strict');
const {PWA_URL:base,PWA_EMAIL:email,PWA_PASSWORD:password,PWA_LOCAL_SELF_SIGNED:local} = process.env;
const isolated = base && base === process.env.FIT_URL && /^http:\/\/127\.0\.0\.1:\d+$/.test(base);
assert((base?.startsWith('https://') || isolated) && email && password, 'Provide HTTPS test URL and test account');
(async()=>{
    const context=await chromium.launchPersistentContext('',{channel:isolated ? undefined : 'chrome',headless:true,viewport:{width:360,height:820},
        args:local==='1' && new URL(base).hostname==='127.0.0.1'?['--ignore-certificate-errors']:[]});
    try {

        context.setDefaultTimeout(10000);
        const page=await context.newPage();
        const errors=[];
        page.on('pageerror', error=>errors.push(error.message));
        await page.goto(base+'/login');
        await page.waitForFunction(()=>navigator.serviceWorker.controller!==null);
        const client=await context.newCDPSession(page);
        await client.send('Page.enable');
        const manifest=await client.send('Page.getAppManifest');
        assert.equal(JSON.parse(manifest.data).display,'standalone');
        assert.deepEqual((await client.send('Page.getInstallabilityErrors')).installabilityErrors,[]);
        console.log('Manifest and installability OK');
        await page.fill('[name=email]',email);
        await page.fill('[name=password]',password);
        await page.click('button.primary');
        await page.goto(base+'/profile');
        await page.getByText(email,{exact:false}).first().waitFor();
        const second=await context.newPage();
        await second.goto(base+'/profile');
        await context.setOffline(true);
        await page.locator('#offline-notice').waitFor();
        const writes=[];
        page.on('request',r=>{if(r.method()!=='GET')writes.push(r.method())});
        await page.click('#menu-trigger');
        await page.click('form[action="/logout"] button');
        assert.deepEqual(writes,[]);
        const offline=await page.goto(base+'/dashboard');
        assert.equal(offline.status(),503);
        assert.match(await page.innerText('body'),/không lưu thay đổi/);
        for(const width of [360,390,768,1440]){
            await page.setViewportSize({width,height:820});
            assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
        }
        assert(await page.evaluate(()=>fetch('/api/v1/conversations').then(()=>false,()=>true)));
        await context.setOffline(false);
        await page.setViewportSize({width:360,height:820});
        await page.goto(base+'/profile');
        await page.click('#menu-trigger');
        await page.click('form[action="/logout"] button');
        await second.waitForURL(base+'/');
        await page.goBack();
        await page.waitForURL('**/login');
        for(const tab of [page,second])assert(!(await tab.innerText('body')).includes(email));
        const cached=await page.evaluate(async()=>{
            const paths=[];
            for(const name of await caches.keys()){
                const cache=await caches.open(name);
                for(const request of await cache.keys())paths.push(new URL(request.url).pathname);
            }
            return paths.sort();
        });
        assert.deepEqual(cached,['/icons/fit90-192-v2.png','/icons/fit90-512-v2.png','/icons/maskable-512-v2.png','/offline.html']);
        assert.deepEqual(errors,[]);
        console.log('Offline, write prevention, cache, multi-tab logout and Back OK');
    } finally { await context.close(); }
})().catch(error=>{console.error(error);process.exitCode=1});
