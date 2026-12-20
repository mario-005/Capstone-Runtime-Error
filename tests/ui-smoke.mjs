// Run after npm run build, with Chrome --headless --remote-debugging-port=9224.
import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { readFile, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const build = new URL('../public/build/', import.meta.url);
const manifest = JSON.parse(await readFile(new URL('manifest.json', build)));
const css = manifest['resources/css/app.css'].file;
const js = manifest['resources/js/app.jsx'].file;
const html = `<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/${css}"></head><body><div id="app"></div><script>
window.__INITIAL_USER__ = {name:'UI Test', roles:[{name:'Admin'}]};
window.fetch = async (url, options = {}) => {
    if (String(url).endsWith('/units') && options.method === 'POST') {
        window.__UNIT_PAYLOAD__ = JSON.parse(options.body);
        window.__NEW_UNIT__ = {id:'unit-new', ...window.__UNIT_PAYLOAD__};
        return {ok:true,status:201,json:async () => ({data:window.__NEW_UNIT__})};
    }
    if (String(url).endsWith('/ingredients') && options.method === 'POST') {
        window.__INGREDIENT_PAYLOAD__ = JSON.parse(options.body);
        window.__NEW_INGREDIENT__ = {id:'ingredient-new',code:'BHN001',...window.__INGREDIENT_PAYLOAD__,base_unit:window.__NEW_UNIT__,physical_quantity:window.__INGREDIENT_PAYLOAD__.initial_quantity};
        return {ok:true,status:201,json:async () => ({data:window.__NEW_INGREDIENT__})};
    }
    if (String(url).endsWith('/ingredients/ingredient-new') && options.method === 'PATCH') {
        window.__EDIT_PAYLOAD__ = JSON.parse(options.body);
        Object.assign(window.__NEW_INGREDIENT__, window.__EDIT_PAYLOAD__);
        return {ok:true,status:200,json:async () => ({data:window.__NEW_INGREDIENT__})};
    }
    if (String(url).endsWith('/ingredients/ingredient-new') && options.method === 'DELETE') {
        window.__DELETED__ = true;
        return {ok:true,status:204};
    }
    if (window.__NEW_INGREDIENT__ && String(url).includes('/inventory/balances')) return {ok:true,status:200,json:async () => ({data:window.__DELETED__ ? [] : [window.__NEW_INGREDIENT__]})};
    if (window.__RECIPE_OPTIONS_ERROR__ && /\\/(ingredients|units)\\?/.test(String(url))) return {ok:false, status:500, json:async () => ({message:'Options unavailable'})};
    if (window.__RECIPE_OPTIONS__ && /\\/ingredients\\?/.test(String(url))) return {ok:true, status:200, json:async () => ({data:[window.__NEW_INGREDIENT__ || {id:'ingredient-1',name:'Ayam',base_unit_id:'unit-kg',base_unit:{code:'kg'}}]})};
    if (window.__RECIPE_OPTIONS__ && /\\/units\\?/.test(String(url))) return {ok:true, status:200, json:async () => ({data:[{id:'unit-portion',name:'Porsi',code:'porsi',dimension:'COUNT'}, ...(window.__NEW_UNIT__ ? [window.__NEW_UNIT__] : [])]})};
    if (/\\/recipe-versions$/.test(String(url)) && options.method === 'POST') {
        window.__RECIPE_PAYLOAD__ = JSON.parse(options.body);
        window.__RECIPE_VERSION__ = {id:'recipe-1',version_no:1,active:false,...window.__RECIPE_PAYLOAD__};
        return {ok:true,status:201,json:async () => ({data:window.__RECIPE_VERSION__})};
    }
    if (/\\/activate$/.test(String(url))) {
        window.__RECIPE_VERSION__.active = true;
        return {ok:true,status:200,json:async () => ({data:window.__RECIPE_VERSION__})};
    }
    if (String(url).endsWith('/menus') && options.method === 'POST') window.__MENU_PAYLOAD__ = JSON.parse(options.body);
    return {ok:true, status:200, json:async () => ({data: String(url).match(/menus\\?/) ? [{id:1,name:'Menu pengujian',code:'TEST',price:25000,active:true}] : [], kpi:{}, distribution:{}, meta:{total:0}})};
};
</script><script type="module" src="/${js}"></script></body></html>`;
const server = createServer(async (req, res) => {
    try {
        const path = new URL(req.url, 'http://localhost').pathname.slice(1);
        if (!path) {
            res.setHeader('Content-Type', 'text/html; charset=utf-8');
            res.end(html);
        } else if (/^assets\/[\w.-]+$/.test(path)) {
            res.setHeader('Content-Type', path.endsWith('.css') ? 'text/css' : 'text/javascript');
            res.end(await readFile(new URL(path, build)));
        } else {
            res.writeHead(404).end();
        }
    } catch {
        res.writeHead(500).end();
    }
});
await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
let socket;
let target;
const errors = [];
try {
    target = await (await fetch('http://localhost:9224/json/new?about:blank', { method: 'PUT' })).json();
    socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => { socket.onopen = resolve; socket.onerror = reject; });
    let id = 0;
    const pending = new Map();
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.method === 'Runtime.exceptionThrown') errors.push(message.params.exceptionDetails);
        if (message.id) {
            const entry = pending.get(message.id);
            pending.delete(message.id);
            message.error ? entry.reject(message.error) : entry.resolve(message.result);
        }
    };
    const call = (method, params = {}) => new Promise((resolve, reject) => {
        pending.set(++id, { resolve, reject });
        socket.send(JSON.stringify({ id, method, params }));
    });
    const evaluate = async expression => {
        const result = await call('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
        assert.equal(result.exceptionDetails, undefined, JSON.stringify(result.exceptionDetails));
        return result.result.value;
    };
    const settle = () => evaluate('new Promise(resolve => setTimeout(resolve, 250))');
    await call('Runtime.enable');
    await call('Page.enable');
    await call('Page.navigate', { url: `http://127.0.0.1:${server.address().port}` });
    await settle();
    for (const width of [1440, 768, 390, 320]) {
        await call('Emulation.setDeviceMetricsOverride', { width, height: 1000, deviceScaleFactor: 1, mobile: false });
        for (const theme of ['light', 'dark']) {
            await evaluate(`if (document.documentElement.dataset.theme !== '${theme}') document.querySelector('.theme-toggle-btn').click()`);
            for (const page of ['summary', 'showcase', 'orders', 'kitchen', 'catering', 'inventory', 'recipes', 'reports', 'new-order', 'whatsapp']) {
                await evaluate(`location.hash = '${page}'`);
                await settle();
                const result = await evaluate(`({ rendered: !!document.querySelector('main')?.textContent.trim(), width: document.documentElement.scrollWidth, viewport: innerWidth, overflow: [...document.querySelectorAll('main *')].filter(el => el.getBoundingClientRect().right > innerWidth + 1).slice(0, 4).map(el => el.className) })`);
                assert.ok(result.rendered, `${page} crashed`);
                assert.ok(result.width <= result.viewport + 1, `${page} ${theme} ${width}: ${JSON.stringify(result)}`);
                if (page === 'showcase' && [1440, 390].includes(width)) {
                    const { data } = await call('Page.captureScreenshot');
                    await writeFile(join(tmpdir(), `silih-ui-${width}-${theme}.png`), Buffer.from(data, 'base64'));
                }
            }
            console.log(`PASS ${width}px ${theme}: 10 pages, no viewport overflow`);
        }
    }
    await evaluate("document.querySelector('.hamburger').click()");
    await settle();
    assert.equal(await evaluate("document.querySelector('.sidebar').classList.contains('open')"), true);
    await call('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape' });
    await settle();
    assert.equal(await evaluate("document.querySelector('.sidebar').classList.contains('open')"), false);
    await evaluate("document.querySelector('.hamburger').click()");
    await settle();
    await evaluate("document.querySelector('.sidebar nav button').click()");
    await settle();
    assert.equal(await evaluate("location.hash"), '#showcase');
    assert.equal(await evaluate("document.querySelector('.sidebar').classList.contains('open')"), false);
    await evaluate("location.hash = 'new-order'");
    await settle();
    await evaluate("document.querySelector('.stepper .plus').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.cart-lines').textContent"), /Menu pengujian/);
    await evaluate("document.querySelector('.receipt > .btn').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.toast-container').textContent"), /nama pelanggan/);
    await evaluate("location.hash = 'whatsapp'");
    await settle();
    assert.equal(await evaluate("document.querySelector('.whatsapp-contact a').href"), 'https://wa.me/6281248851951');
    assert.doesNotMatch(await evaluate("document.querySelector('main').textContent"), /GOWA|Simulator|Docker/);
    await evaluate("document.querySelector('.whatsapp-contact button').click()");
    await settle();
    assert.equal(await evaluate('location.hash'), '#new-order');
    await evaluate("location.hash = 'recipes'");
    await settle();
    for (const width of [1440, 390]) {
        await call('Emulation.setDeviceMetricsOverride', { width, height: 1000, deviceScaleFactor: 1, mobile: false });
        for (const theme of ['light', 'dark']) {
            await evaluate(`if (document.documentElement.dataset.theme !== '${theme}') document.querySelector('.theme-toggle-btn').click()`);
            await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent.includes('Tambah Menu Baru')).click()");
            await settle();
            assert.equal(await evaluate("document.querySelectorAll('.modal-card input').length"), 1);
            assert.equal(await evaluate("document.activeElement.id"), 'new-menu-name');
            assert.ok(await evaluate("document.documentElement.scrollWidth <= innerWidth + 1"));
            await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
            await settle();
            assert.match(await evaluate("document.querySelector('.toast-container').textContent"), /Nama hidangan wajib diisi/);
            await evaluate("document.querySelector('.modal-card button[type=button]:not(.modal-close)').click()");
            await settle();
            assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
        }
    }
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent.includes('Tambah Menu Baru')).click()");
    await settle();
    await evaluate(`(() => {
        const input = document.getElementById('new-menu-name');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set.call(input, 'Nasi Liwet');
        input.dispatchEvent(new Event('input', {bubbles:true}));
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.deepEqual(await evaluate('window.__MENU_PAYLOAD__'), {name:'Nasi Liwet', active:true});
    assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent.includes('Tambah Menu Baru')).click()");
    await settle();
    await evaluate("document.querySelector('.modal-close').click()");
    await settle();
    assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent.includes('Tambah Menu Baru')).click()");
    await settle();
    await call('Input.dispatchKeyEvent', {type:'keyDown', key:'Escape', code:'Escape'});
    await settle();
    assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Resep').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.modal-card').textContent"), /belum tersedia/);
    assert.equal(await evaluate("document.querySelector('.modal-card button[type=submit]').disabled"), true);
    await evaluate("document.querySelector('.modal-close').click(); window.__RECIPE_OPTIONS_ERROR__ = true");
    await settle();
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Resep').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.modal-card [role=alert]').textContent"), /Options unavailable/);
    await evaluate("document.querySelector('.modal-close').click(); window.__RECIPE_OPTIONS_ERROR__ = false; window.__RECIPE_OPTIONS__ = true");
    await settle();
    for (const width of [1440, 390, 320]) {
        await call('Emulation.setDeviceMetricsOverride', {width,height:1000,deviceScaleFactor:1,mobile:false});
        for (const theme of ['light', 'dark']) {
            await evaluate(`if (document.documentElement.dataset.theme !== '${theme}') document.querySelector('.theme-toggle-btn').click()`);
            await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Resep').click()");
            await settle();
            assert.ok(await evaluate("document.documentElement.scrollWidth <= innerWidth + 1"));
            await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
            await settle();
            assert.match(await evaluate("document.querySelector('.modal-card [role=alert]').textContent"), /lebih dari nol/);
            await evaluate("[...document.querySelectorAll('.modal-card button')].find(button => button.textContent === 'Tambah Bahan').click()");
            await settle();
            assert.equal(await evaluate("document.querySelectorAll('.modal-card fieldset').length"), 2);
            await evaluate("[...document.querySelectorAll('.modal-card button')].find(button => button.textContent === 'Hapus Bahan 2').click()");
            await settle();
            assert.equal(await evaluate("document.querySelectorAll('.modal-card fieldset').length"), 1);
            await call('Input.dispatchKeyEvent', {type:'keyDown',key:'Escape',code:'Escape'});
            await settle();
            assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
        }
    }
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Resep').click()");
    await settle();
    await evaluate(`(() => {
        const select = document.getElementById('recipe-ingredient-0');
        select.value = 'ingredient-1';
        select.dispatchEvent(new Event('change', {bubbles:true}));
        const quantity = document.getElementById('recipe-quantity-0');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(quantity, '0.25');
        quantity.dispatchEvent(new Event('input', {bubbles:true}));
        const result = document.getElementById('recipe-yield');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(result, '0');
        result.dispatchEvent(new Event('input', {bubbles:true}));
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.modal-card [role=alert]').textContent"), /Jumlah hasil harus lebih dari nol/);
    assert.equal(await evaluate('document.activeElement.id'), 'recipe-yield');
    assert.equal(await evaluate('!!window.__RECIPE_PAYLOAD__'), false);
    await evaluate(`(() => {
        const input = document.getElementById('recipe-yield');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(input, '1');
        input.dispatchEvent(new Event('input', {bubbles:true}));
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.deepEqual(await evaluate('window.__RECIPE_PAYLOAD__'), {recipe_type:'PER_PORTION',yield_quantity:1,yield_unit_id:'unit-portion',items:[{ingredient_id:'ingredient-1',quantity:0.25,unit_id:'unit-kg'}]});
    assert.equal(await evaluate("!!document.querySelector('.modal-card')"), false);
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Aktifkan Resep').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('main').textContent"), /Resep Aktif/);
    await evaluate("location.hash = 'inventory'");
    await settle();
    assert.doesNotMatch(await evaluate("document.querySelector('main').textContent"), /Catat Penerimaan|Catat Rusak/);
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Satuan').click()");
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.modal-card [role=alert]').textContent"), /wajib diisi/);
    await evaluate(`(() => {
        for (const [id, value] of [['new-unit-name','Kilogram'],['new-unit-code','kg']]) {
            const input = document.getElementById(id);
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(input,value);
            input.dispatchEvent(new Event('input',{bubbles:true}));
        }
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.deepEqual(await evaluate('window.__UNIT_PAYLOAD__'), {name:'Kilogram',code:'kg',dimension:'MASS',decimal_places:3,active:true});
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Bahan Baku').click()");
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('.modal-card [role=alert]').textContent"), /wajib diisi/);
    await evaluate(`(() => {
        const input = document.getElementById('new-ingredient-name');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(input,'Ayam Segar Pengujian');
        input.dispatchEvent(new Event('input',{bubbles:true}));
        const select = document.getElementById('new-ingredient-unit');
        select.value = 'unit-new';
        select.dispatchEvent(new Event('change',{bubbles:true}));
        const quantity = document.getElementById('new-ingredient-quantity');
        Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(quantity,'12.5');
        quantity.dispatchEvent(new Event('input',{bubbles:true}));
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.deepEqual(await evaluate('window.__INGREDIENT_PAYLOAD__'), {name:'Ayam Segar Pengujian',base_unit_id:'unit-new',initial_quantity:12.5,active:true});
    assert.match(await evaluate("document.querySelector('main table').textContent"), /Ayam Segar Pengujian/);
    await evaluate("location.hash = 'recipes'");
    await settle();
    await evaluate("[...document.querySelectorAll('main button')].find(button => button.textContent === 'Tambah Resep').click()");
    await settle();
    assert.match(await evaluate("document.querySelector('#recipe-ingredient-0').textContent"), /Ayam Segar Pengujian/);
    await call('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});
    await settle();
    await evaluate("location.hash = 'inventory'");
    await settle();
    await evaluate("document.querySelector('button[aria-label=\"Edit Ayam Segar Pengujian\"]').click()");
    await settle();
    assert.equal(await evaluate("document.getElementById('new-ingredient-name').value"), 'Ayam Segar Pengujian');
    assert.equal(await evaluate("document.getElementById('new-ingredient-quantity').value"), '12.5');
    assert.equal(await evaluate("document.getElementById('new-ingredient-unit').disabled"), true);
    await evaluate(`(() => {
        for (const [id, value] of [['new-ingredient-name','Ayam Edit'],['new-ingredient-quantity','10']]) {
            const input = document.getElementById(id);
            Object.getOwnPropertyDescriptor(HTMLInputElement.prototype,'value').set.call(input,value);
            input.dispatchEvent(new Event('input',{bubbles:true}));
        }
    })()`);
    await settle();
    await evaluate("document.querySelector('.modal-card button[type=submit]').click()");
    await settle();
    assert.deepEqual(await evaluate('window.__EDIT_PAYLOAD__'), {name:'Ayam Edit',physical_quantity:10});
    assert.match(await evaluate("document.querySelector('main table').textContent"), /Ayam Edit/);
    await evaluate("window.confirm = () => false; document.querySelector('button[aria-label=\"Hapus Ayam Edit\"]').click()");
    await settle();
    assert.equal(await evaluate('!!window.__DELETED__'), false);
    await evaluate("window.confirm = () => true; document.querySelector('button[aria-label=\"Hapus Ayam Edit\"]').click()");
    await settle();
    assert.equal(await evaluate('window.__DELETED__'), true);
    assert.doesNotMatch(await evaluate("document.querySelector('main').textContent"), /Ayam Edit/);
    console.log('PASS ingredient edit prefill, save stock/name, delete cancel/confirm, refresh listing; API mocked');
    assert.deepEqual(errors, [], 'Browser runtime errors');
    console.log('PASS owner flow: create unit, validate/create ingredient without manual code, refresh inventory, new ingredient appears in recipe selector; API mocked');
    console.log('PASS recipe modal: empty/error states, validation, add/remove ingredients, submit base-unit quantities, activate, Escape; 1440/390/320px light/dark; API mocked');
    console.log('PASS menu modal: automatic code notice, name autofocus, empty validation, submit without code, cancel, close, Escape; desktop/mobile, light/dark; API mocked');
    console.log('PASS theme toggle, mobile navigation, cart quantity, customer validation, WhatsApp destination, manual order navigation; API responses mocked, no WhatsApp messages sent');
} finally {
    socket?.close();
    if (target) await fetch(`http://localhost:9224/json/close/${target.id}`);
    server.close();
}
