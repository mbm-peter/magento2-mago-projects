// Runs the real workspace.js and rail.js in jsdom with a fake chat and fake endpoints.
// Needs node and jsdom (npm i jsdom somewhere on the module path), then: node Test/Js/workspace.test.cjs
const fs = require('fs');
const {JSDOM} = require('jsdom');
const JS = require('path').resolve(__dirname, '../../view/adminhtml/web/js') + '/';
const results = [];
const check = (n, ok, x) => results.push((ok ? 'PASS ' : 'FAIL ') + n + (ok || !x ? '' : ' ' + x));
const tick = (ms = 15) => new Promise((r) => setTimeout(r, ms));

async function boot({selected = {project: 0, chat: 0, view: 'chat'}, addons = [], projects, chatsByProject, archivedProjects, archivedChats, generateAnswer}) {
    const dom = new JSDOM('<!doctype html><body><div id="mago-workspace"><button id="mago-ws-new-chat"></button><button id="mago-ws-all-projects"></button><button id="mago-ws-new-project"></button><input id="mago-ws-search"><nav id="mago-ws-rail-list"></nav><section id="mago-ws-overview" hidden></section><div id="mago-chat"><div id="mago-welcome"><h2 class="mago-welcome-title">Hi Admin</h2><p class="mago-welcome-text">Core text</p><div class="mago-starters"><button class="mago-starter" data-question="Core question">Core question</button></div></div></div><aside id="mago-ws-sidebar"><button class="mago-ws-tab is-active" data-tab="details"></button><button class="mago-ws-tab" data-tab="b2b" data-addon="b2b_onboarding" hidden></button><div class="mago-ws-tabpanel" data-tab="details"></div><div class="mago-ws-tabpanel" data-tab="b2b" data-addon="b2b_onboarding" hidden></div><p data-details="empty"></p><dl data-details="chat" hidden><dd data-details="chat-title"></dd><dd data-details="chat-updated"></dd></dl><dl data-details="project" hidden><dd data-details="name"></dd><dd data-details="chats"></dd><dd data-details="instructions"></dd></dl></aside></div></body>',
        {url: 'http://magento2.test/admin/mago_projects/workspace/index/key/k/', pretendToBeVisual: true});
    const w = dom.window;
    const calls = [];
    const chatCalls = [];
    const greets = [];
    const createOptions = [];
    const listeners = {};
    const fakeChat = {
        loadConversation: (id, title) => chatCalls.push(['load', id, title]),
        newChat: () => chatCalls.push(['new']), showGreetingIfEmpty: () => { greets.push(1); }, ask: (text) => chatCalls.push(['ask', text]), focusInput: () => {},
        on: (e, fn) => { (listeners[e] = listeners[e] || []).push(fn); }
    };
    w.MAGO_PROJECTS = {
        urls: {rail: '/p/rail/key/k/', assignChat: '/p/assign/key/k/', save: '/p/save/key/k/', archive: '/p/archive/key/k/', archiveChat: '/p/archiveChat/key/k/', renameChat: '/p/renameChat/key/k/', generateWelcome: '/p/generateWelcome/key/k/'},
        formKey: 'FK', selected, addons, i18n: {}
    };
    w.MAGO_CONFIG = {};
    w.MagoUI = {};
    w.fetch = (url, opts = {}) => {
        calls.push({url, method: opts.method || 'GET', body: opts.body && Object.fromEntries(opts.body.entries())});
        let data;
        if (url.startsWith('/p/rail')) {
            data = projects === null ? {error: 'boom'} : {
                groups: projects.map((p) => ({project: p, chats: chatsByProject[p.id] || []})).concat([{project: null, chats: chatsByProject.none}]),
                archived: {projects: archivedProjects || [], chats: archivedChats || []}
            };
        } else if (url.startsWith('/p/generateWelcome')) {
            data = generateAnswer || {value: 'Suggested ' + opts.body.get('part')};
        } else data = {success: true};
        return Promise.resolve({json: () => Promise.resolve(data)});
    };
    w.HTMLDialogElement.prototype.showModal = function () { this.setAttribute('open', ''); };
    w.HTMLDialogElement.prototype.close = function () { this.removeAttribute('open'); };
    global.window = w; global.document = w.document; global.fetch = w.fetch; global.FormData = w.FormData;
    const registry = {};
    const load = (name) => {
        if (name === 'MagoAssistant_Mago/js/chat/create-chat') return (opts) => { createOptions.push(opts); return fakeChat; };
        if (registry[name]) return registry[name];
        const file = JS + name.replace('MadeByMouses_MagoProjects/js/', '') + '.js';
        let r; new Function('define', fs.readFileSync(file, 'utf8')).call(null, (d, f) => { r = f(...d.map(load)); });
        return (registry[name] = r);
    };
    load('MadeByMouses_MagoProjects/js/workspace');
    await tick(40);
    return {w, calls, chatCalls, greets, createOptions, listeners, text: () => w.document.getElementById('mago-ws-rail-list').textContent};
}

(async () => {
    const projects = [{id: 3, name: 'Spring <b>sale</b>'}];
    const chats = {none: [{id: 11, title: 'Loose chat', project_id: null}], 3: [{id: 12, title: 'In project', project_id: 3}]};

    let s = await boot({projects, chatsByProject: chats});
    check('the whole rail is one request, because each request waits on the session lock', s.calls.length === 1 && s.calls[0].url === '/p/rail/key/k/', JSON.stringify(s.calls.map((c) => c.url)));
    check('the rail starts as the list of projects, then No project', /Spring.*No project/.test(s.text()) && !s.text().includes('In project') && !s.text().includes('Loose chat'), s.text());
    check('a project name is text, never markup', s.w.document.querySelectorAll('#mago-ws-rail-list b').length === 0 && s.text().includes('Spring <b>sale</b>'));

    check('with no chat selected the welcome state is asked for', s.greets.length === 1);
    s.w.document.querySelector('.mago-ws-group-title').click();
    check('selecting a project shows its chats and a way back', /In project/.test(s.text()) && !!s.w.document.querySelector('.mago-ws-back-link') && !s.text().includes('Loose chat'), s.text());
    s.w.document.querySelector('[data-chat="12"]').click();
    check('opening a chat loads it into the chat', JSON.stringify(s.chatCalls) === '[["load",12,"In project"]]', JSON.stringify(s.chatCalls));
    check('the address follows the selection', s.w.location.search === '?project=3&chat=12', s.w.location.search);
    check('the open chat is marked', s.w.document.querySelector('[data-chat="12"]').classList.contains('is-selected'));

    s.w.document.querySelector('.mago-ws-group-add').click();
    check('+ starts a new chat in that project', s.chatCalls[1][0] === 'new' && s.w.location.search === '?project=3', s.w.location.search);

    // a chat started in the project joins it when its first turn ends
    s.calls.length = 0;
    s.listeners['stream-end'].forEach((fn) => fn({conversationId: 99}));
    await tick(40);
    const post = s.calls.find((c) => c.method === 'POST');
    check('a new chat is assigned to the selected project', post && post.url === '/p/assign/key/k/' && post.body.conversation_id === '99' && post.body.project_id === '3' && post.body.form_key === 'FK', JSON.stringify(post));
    check('the rail is reloaded afterwards', s.calls.some((c) => c.url.startsWith('/p/rail')));

    // a chat the rail already knows is not moved again
    s.calls.length = 0;
    s.listeners['stream-end'].forEach((fn) => fn({conversationId: 12}));
    await tick(40);
    check('a known chat is not assigned again', !s.calls.some((c) => c.method === 'POST'));

    // new chat with no project: not assigned
    s.w.document.getElementById('mago-ws-new-chat').click();
    s.calls.length = 0;
    s.listeners['stream-end'].forEach((fn) => fn({conversationId: 100}));
    await tick(40);
    check('a chat started in no project is not assigned', !s.calls.some((c) => c.method === 'POST'));

    // drill down and back
    s.w.document.querySelector('.mago-ws-back-link').click();
    check('back returns to the list of projects', !s.w.document.querySelector('.mago-ws-back-link') && /Spring.*No project/.test(s.text()) && !s.text().includes('In project'), s.text());
    const none = [...s.w.document.querySelectorAll('.mago-ws-group-title')].find((b) => b.textContent.startsWith('No project'));
    none.click();
    check('No project shows the chats that are in no project', /Loose chat/.test(s.text()) && !s.text().includes('In project'), s.text());

    // landing on ?chat=12 loads it with its project
    s = await boot({selected: {project: 0, chat: 12}, projects, chatsByProject: chats});
    check('a link with ?chat= does not ask for the welcome state', s.greets.length === 0);
    check('a link with ?chat= opens that chat', JSON.stringify(s.chatCalls) === '[["load",12,"In project"]]', JSON.stringify(s.chatCalls));
    check('and selects its project', s.w.location.search === '?project=3&chat=12', s.w.location.search);

    // an endpoint failure shows an error and keeps the page alive
    const bad = await boot({projects: null, chatsByProject: chats});
    check('a failing load shows the error line', bad.text().includes('Could not load your projects'), bad.text());


    // management
    const a = await boot({projects: [{id: 3, name: 'Spring', instructions: 'Be brief'}], chatsByProject: chats,
        archivedProjects: [{id: 8, name: 'Old project', instructions: ''}], archivedChats: [{id: 40, title: 'Old chat'}]});
    const fill = (name, value) => { a.w.document.querySelector('.mago-ws-dialog [name="' + name + '"]').value = value; };
    const btn = (label) => [...a.w.document.querySelectorAll('.mago-ws-dialog .mago-ws-btn')].find((b) => b.textContent === label);
    const posts = () => a.calls.filter((c) => c.method === 'POST');
    const goList = () => { const back = a.w.document.querySelector('.mago-ws-back-link'); if (back) back.click(); };
    const goTo = (name) => { goList(); [...a.w.document.querySelectorAll('.mago-ws-group-title')].find((x) => x.textContent.startsWith(name)).click(); };
    check('an archived section lists archived projects and chats', /Archived.*Old project.*Old chat/.test(a.text()), a.text());

    a.w.document.getElementById('mago-ws-new-project').click();
    check('New project opens a dialog', !!a.w.document.querySelector('.mago-ws-dialog[open]'));
    fill('name', 'Launch');
    fill('instructions', 'Answer in Dutch');
    btn('Save').click();
    await tick(40);
    const saved = posts().find((c) => c.url === '/p/save/key/k/');
    check('Save posts a new project (no id) with its instructions', saved && saved.body.name === 'Launch' && saved.body.instructions === 'Answer in Dutch' && saved.body.form_key === 'FK' && !('project_id' in saved.body), JSON.stringify(saved));
    check('the dialog closes after saving', !a.w.document.querySelector('.mago-ws-dialog'));

    a.calls.length = 0;
    a.w.document.querySelector('.mago-ws-group-edit').click();
    check('editing fills the dialog from the project', a.w.document.querySelector('.mago-ws-dialog [name="name"]').value === 'Spring' && a.w.document.querySelector('.mago-ws-dialog [name="instructions"]').value === 'Be brief');
    btn('Archive project').click();
    await tick(40);
    const arch = posts().find((c) => c.url === '/p/archive/key/k/');
    check('Archive project posts the id', arch && arch.body.project_id === '3' && !('archived' in arch.body), JSON.stringify(arch));

    a.calls.length = 0;
    goTo('No project');
    a.w.document.querySelector('[data-chat="11"]').parentElement.querySelector('.mago-ws-row-menu').click();
    fill('project', '3');
    btn('Save').click();
    await tick(40);
    const moved = posts().find((c) => c.url === '/p/assign/key/k/');
    check('Save posts the chat and the project', moved && moved.body.conversation_id === '11' && moved.body.project_id === '3', JSON.stringify(moved));

    a.calls.length = 0;
    goTo('Spring');
    a.w.document.querySelector('[data-chat="12"]').parentElement.querySelector('.mago-ws-row-menu').click();
    fill('project', '');
    btn('Save').click();
    await tick(40);
    const out = posts().find((c) => c.url === '/p/assign/key/k/');
    check('Save to "No project" posts project 0', out && out.body.conversation_id === '12' && out.body.project_id === '0', JSON.stringify(out));


    a.calls.length = 0;
    goTo('No project');
    a.w.document.querySelector('[data-chat="11"]').parentElement.querySelector('.mago-ws-row-menu').click();
    check('the chat dialog has the current title', a.w.document.querySelector('.mago-ws-dialog [name="title"]').value !== '');
    fill('title', '  Spring VAT question ');
    btn('Save').click();
    await tick(40);
    const renamed = posts().find((c) => c.url === '/p/renameChat/key/k/');
    check('Save posts a changed title', renamed && renamed.body.conversation_id === '11' && renamed.body.title === 'Spring VAT question', JSON.stringify(renamed));
    check('a title change alone does not move the chat', !posts().some((c) => c.url === '/p/assign/key/k/'));

    a.calls.length = 0;
    goTo('No project');
    a.w.document.querySelector('[data-chat="11"]').parentElement.querySelector('.mago-ws-row-menu').click();
    btn('Save').click();
    await tick(40);
    check('Save with nothing changed posts nothing', posts().length === 0, JSON.stringify(posts()));

    a.calls.length = 0;
    goList();
    a.w.document.querySelector('[data-chat="40"]').parentElement.querySelector('.mago-ws-row-menu').click();
    btn('Restore').click();
    await tick(40);
    const rest = posts().find((c) => c.url === '/p/archiveChat/key/k/');
    check('Restore posts archived=0', rest && rest.body.conversation_id === '40' && rest.body.archived === '0', JSON.stringify(rest));
    a.w.document.querySelector('.mago-ws-dialog') && btn('Cancel').click();

    // the dialog shows a failure and stays open
    a.w.fetch = () => Promise.resolve({json: () => Promise.resolve({error: 'Name is required.'})});
    global.fetch = a.w.fetch;
    a.w.document.getElementById('mago-ws-new-project').click();
    fill('name', 'x');
    btn('Save').click();
    await tick(40);
    check('a failed save shows the error and keeps the dialog', a.w.document.querySelector('.mago-ws-dialog-error').textContent === 'Name is required.');


    // overview
    const o = await boot({projects: [{id: 3, name: 'Spring <i>x</i>', instructions: 'Be brief\nAnswer in Dutch'}], chatsByProject: {none: [], 3: [{id: 12, title: 'In project', updated_at: '2026-12-04 21:56:07'}]}});
    const ov = () => o.w.document.getElementById('mago-ws-overview');
    check('the overview is hidden until a project is clicked', ov().hidden === true && o.w.document.getElementById('mago-chat').hidden !== true);
    o.w.document.querySelector('.mago-ws-group-title').click();
    check('clicking a project opens its overview and hides the chat', ov().hidden === false && o.w.document.getElementById('mago-chat').hidden === true);
    check('the overview shows name, instructions and chats as text', ov().querySelector('.mago-ov-title').textContent === 'Spring <i>x</i>' && ov().querySelectorAll('i').length === 0 && ov().querySelector('.mago-ov-instructions').textContent === 'Be brief\nAnswer in Dutch' && !!ov().querySelector('[data-chat="12"]'));
    check('the address says overview', o.w.location.search === '?project=3&view=overview', o.w.location.search);
    check('the project is marked in the rail', o.w.document.querySelector('.mago-ws-group-title').classList.contains('is-selected'));
    ov().querySelector('[data-chat="12"]').click();
    check('opening a chat from the overview shows the chat again', ov().hidden === true && o.w.document.getElementById('mago-chat').hidden === false && JSON.stringify(o.chatCalls.slice(-1)) === '[["load",12,"In project"]]', JSON.stringify(o.chatCalls));
    o.w.document.querySelector('.mago-ws-group-title').click();
    [...ov().querySelectorAll('.mago-ws-btn')].find((b) => b.textContent === 'New chat in this project').click();
    check('New chat from the overview starts a chat in that project', ov().hidden === true && o.chatCalls.slice(-1)[0][0] === 'new' && o.w.location.search === '?project=3', o.w.location.search);
    o.w.document.querySelector('.mago-ws-group-title').click();
    [...ov().querySelectorAll('.mago-ws-btn')].find((b) => b.textContent === 'Edit project').click();
    check('Edit from the overview opens the project dialog', o.w.document.querySelector('.mago-ws-dialog [name="name"]').value === 'Spring <i>x</i>');

    // start a chat from the overview
    o.w.document.querySelector('.mago-ws-group-title').click();
    const box = ov().querySelector('.mago-ov-input');
    box.value = '   ';
    ov().querySelector('.mago-ov-composer').requestSubmit();
    check('an empty message is not sent', !o.chatCalls.some((c) => c[0] === 'ask'));
    box.value = 'List the open orders';
    box.dispatchEvent(new o.w.KeyboardEvent('keydown', {key: 'Enter', bubbles: true, cancelable: true}));
    const last2 = o.chatCalls.slice(-2);
    check('Enter starts a new chat in the project and sends the text', last2[0][0] === 'new' && JSON.stringify(last2[1]) === '["ask","List the open orders"]' && ov().hidden === true && o.w.location.search === '?project=3', JSON.stringify(last2) + o.w.location.search);
    o.w.document.querySelector('.mago-ws-group-title').click();
    const box2 = ov().querySelector('.mago-ov-input');
    box2.value = 'second line';
    const shiftEnter = new o.w.KeyboardEvent('keydown', {key: 'Enter', shiftKey: true, bubbles: true, cancelable: true});
    box2.dispatchEvent(shiftEnter);
    check('Shift+Enter does not send', shiftEnter.defaultPrevented === false && JSON.stringify(o.chatCalls.slice(-1)).includes('new') === false || o.chatCalls.filter((c) => c[0] === 'ask').length === 1);

    // request context: the first message learns its project from the workspace
    const rc = await boot({projects, chatsByProject: chats});
    const ctx = () => rc.createOptions[0].requestContext();
    check('no project selected: the request context is empty', JSON.stringify(ctx()) === '{}', JSON.stringify(ctx()));
    rc.w.document.querySelector('.mago-ws-group-add').click();
    check('a chat started in a project sends its id under "projects"', JSON.stringify(ctx()) === '{"projects":{"project_id":3}}', JSON.stringify(ctx()));
    rc.w.document.getElementById('mago-ws-new-chat').click();
    check('a chat started in no project sends nothing', JSON.stringify(ctx()) === '{}', JSON.stringify(ctx()));

    // search
    const sr = await boot({
        projects: [{id: 3, name: 'Spring sale'}, {id: 4, name: 'Catalog cleanup'}],
        chatsByProject: {none: [{id: 11, title: 'Low stock report'}, {id: 13, title: 'VAT question'}],
            3: [{id: 12, title: 'Price rule for 10%'}], 4: [{id: 14, title: 'Missing images'}]},
        archivedChats: [{id: 40, title: 'Old VAT chat'}]
    });
    const doc = sr.w.document;
    const search = doc.getElementById('mago-ws-search');
    const type = (value) => { search.value = value; search.dispatchEvent(new sr.w.Event('input', {bubbles: true})); };
    const visibleChats = () => [...doc.querySelectorAll('.mago-ws-chat[data-chat]')].map((b) => b.dataset.chat).sort().join(',');
    check('without a search the rail lists projects, with only the archived chat in the DOM (folded)', visibleChats() === '40', visibleChats());
    type('vat');
    check('a search matches titles, case-insensitively, and hides the rest', visibleChats() === '13,40', visibleChats());
    check('a group with no match is not drawn', !sr.text().includes('Catalog cleanup') && !sr.text().includes('Spring sale'));
    check('the count in a group shows only its matches', doc.querySelector('.mago-ws-group-count').textContent === '1', doc.querySelector('.mago-ws-group-count').textContent);
    type('spring');
    check('a matching project name shows all its chats', visibleChats() === '12' && sr.text().includes('Spring sale'));
    type('zzz');
    check('no match says so', sr.text().includes('Nothing matches your search') && visibleChats() === '');
    type('  ');
    check('a blank search goes back to the list of projects', visibleChats() === '40');
    // folded group opens while searching
    doc.querySelectorAll('.mago-ws-group-title')[0].click();
    sr.w.document.querySelectorAll('.mago-ws-group-title').forEach((b) => { if (b.getAttribute('aria-expanded') === 'true') b.click(); });
    type('missing');
    check('a folded group is unfolded while searching', doc.querySelector('.mago-ws-chats').hidden === false && visibleChats() === '14', visibleChats());
    search.dispatchEvent(new sr.w.KeyboardEvent('keydown', {key: 'Escape', bubbles: true, cancelable: true}));
    check('Escape clears the search', search.value === '' && visibleChats() !== '14');
    type('%<b>');
    check('search text is never run as markup or a pattern', sr.text().includes('Nothing matches') && doc.querySelectorAll('#mago-ws-rail-list b').length === 0);
    type('10%');
    check('a percent sign matches literally', visibleChats() === '12', visibleChats());
    const o2 = await boot({selected: {project: 3, chat: 0, view: 'overview'}, projects: [{id: 3, name: 'Spring', instructions: ''}], chatsByProject: {none: [], 3: []}});
    check('a link with view=overview lands on the overview', o2.w.document.getElementById('mago-ws-overview').hidden === false && o2.w.document.querySelector('.mago-ov-none') !== null);
    const o3 = await boot({selected: {project: 99, chat: 0, view: 'overview'}, projects: [{id: 3, name: 'Spring', instructions: ''}], chatsByProject: {none: [], 3: []}});
    check('an overview link to an unknown project falls back to the chat', o3.w.document.getElementById('mago-ws-overview').hidden === true && o3.w.document.getElementById('mago-chat').hidden !== true);

    // sidebar details
    const sidebarState = async (selected) => {
        const b = await boot({selected, projects: [{id: 3, name: 'Spring <i>x</i>', instructions: 'Be brief'}], chatsByProject: {none: [{id: 11, title: 'Loose chat', project_id: null, updated_at: '2026-12-04 21:56:07'}], 3: [{id: 12, title: 'In project', project_id: 3, updated_at: '2026-12-04 21:56:07'}, {id: 13, title: 'Another', project_id: 3}]}});
        const d = b.w.document;
        const shown = (name) => !d.querySelector('[data-details="' + name + '"]').hidden;
        const part = (name) => d.querySelector('[data-details="' + name + '"]').textContent;
        return {b, shown, part};
    };
    const nothing = await sidebarState({project: 0, chat: 0, view: ''});
    check('details ask for a selection when there is none', nothing.shown('empty') && !nothing.shown('project') && !nothing.shown('chat'));
    const proj = await sidebarState({project: 3, chat: 0, view: 'overview'});
    check('a project without a chat shows the project only', proj.shown('project') && !proj.shown('chat') && !proj.shown('empty') && proj.part('name') === 'Spring <i>x</i>' && proj.part('chats') === '2' && proj.part('instructions') === 'Be brief');
    const inProj = await sidebarState({project: 3, chat: 12, view: ''});
    check('a chat in a project shows the chat and the project', inProj.shown('chat') && inProj.shown('project') && inProj.part('chat-title') === 'In project' && inProj.part('chat-updated') !== '' && inProj.part('name') === 'Spring <i>x</i>');
    const loose = await sidebarState({project: 0, chat: 11, view: ''});
    check('a chat outside any project shows the chat only', loose.shown('chat') && !loose.shown('project') && loose.part('chat-title') === 'Loose chat');
    let seen = null;
    inProj.b.w.document.getElementById('mago-ws-sidebar').addEventListener('mago:workspace:selection', (e) => { seen = e.detail; });
    inProj.b.w.document.querySelector('[data-chat="13"]').click();
    check('details follow the chat opened from the rail', inProj.part('chat-title') === 'Another', inProj.part('chat-title'));
    check('a selection event carries project and chat', seen && seen.chatId === 13 && seen.project.id === 3 && seen.chat.title === 'Another', JSON.stringify(seen));

    // tabs talk to the chat through the sidebar's events
    const side = inProj.b.w.document.getElementById('mago-ws-sidebar');
    const before = inProj.b.chatCalls.length;
    side.dispatchEvent(new inProj.b.w.CustomEvent('mago:workspace:ask', {bubbles: true, detail: {text: '   '}}));
    check('an ask event with no text does nothing', inProj.b.chatCalls.length === before);
    side.dispatchEvent(new inProj.b.w.CustomEvent('mago:workspace:ask', {bubbles: true, detail: {text: 'Review registration #7'}}));
    const asked = inProj.b.chatCalls.slice(-2);
    check('an ask event starts a chat in the selected project and sends the text', asked[0][0] === 'new' && JSON.stringify(asked[1]) === '["ask","Review registration #7"]', JSON.stringify(asked));
    let turnEnd = null;
    side.addEventListener('mago:workspace:turn-end', (e) => { turnEnd = e.detail; });
    inProj.b.listeners['stream-end'][0]({conversationId: 12});
    await tick(40);
    check('the sidebar hears when the chat has finished an answer', turnEnd !== null && turnEnd.conversationId === 12, JSON.stringify(turnEnd));

    // add-on tabs only show in the projects that have the add-on on
    const addonBoot = async (selected, projectAddons) => {
        const b = await boot({selected, addons: [{code: 'b2b_onboarding', label: 'B2B onboarding'}], projects: [{id: 3, name: 'Spring', instructions: '', addons: projectAddons}, {id: 4, name: 'Other', instructions: '', addons: []}], chatsByProject: {none: [], 3: [], 4: []}});
        const tab = b.w.document.querySelector('.mago-ws-tab[data-addon]');
        const panel = b.w.document.querySelector('.mago-ws-tabpanel[data-addon]');
        return {b, tab, panel};
    };
    const withAddon = await addonBoot({project: 3, chat: 0, view: 'overview'}, ['b2b_onboarding']);
    check('an add-on tab shows in a project that has the add-on', !withAddon.tab.hidden);
    const without = await addonBoot({project: 4, chat: 0, view: 'overview'}, []);
    check('an add-on tab stays hidden in a project without it', without.tab.hidden && without.panel.hidden);
    const noProject = await addonBoot({project: 0, chat: 0, view: ''}, ['b2b_onboarding']);
    check('an add-on tab stays hidden outside any project', noProject.tab.hidden);
    withAddon.tab.click();
    check('the add-on tab opens when shown', !withAddon.panel.hidden && withAddon.tab.classList.contains('is-active'));
    // back to the list of projects, then select the other one
    withAddon.b.w.document.querySelector('.mago-ws-back-link').click();
    [...withAddon.b.w.document.querySelectorAll('.mago-ws-group-title')].find((x) => x.textContent.startsWith('Other')).click();
    check('moving to a project without the add-on hides its tab and falls back to the first tab', withAddon.tab.hidden && withAddon.panel.hidden && withAddon.b.w.document.querySelector('.mago-ws-tab[data-tab="details"]').classList.contains('is-active'));

    // the project dialog offers the add-ons and saves the ticked ones
    const dlg = await addonBoot({project: 0, chat: 0, view: ''}, []);
    dlg.b.w.document.getElementById('mago-ws-new-project').click();
    const boxes = [...dlg.b.w.document.querySelectorAll('.mago-ws-dialog input[type=checkbox]')];
    check('the project dialog lists the add-ons, unticked for a new project', boxes.length === 1 && boxes[0].value === 'b2b_onboarding' && !boxes[0].checked);
    dlg.b.w.document.querySelector('.mago-ws-dialog [name="name"]').value = 'Shop';
    boxes[0].checked = true;
    [...dlg.b.w.document.querySelectorAll('.mago-ws-dialog .mago-ws-btn')].find((x) => x.textContent === 'Save').click();
    await tick(40);
    const addonSave = dlg.b.calls.find((c) => c.method === 'POST' && c.url.startsWith('/p/save'));
    check("saving sends the ticked add-ons", addonSave && addonSave.body.addons === "b2b_onboarding", JSON.stringify(addonSave));

    // the overview of all projects
    const allProjects = [
        {id: 3, name: 'Spring <i>x</i>', instructions: 'Be brief', updated_at: '2026-12-01 10:00:00'},
        {id: 4, name: 'Autumn', instructions: '', updated_at: '2026-11-01 10:00:00'}
    ];
    const allChats = {none: [], 3: [{id: 12, title: 'Old chat', updated_at: '2026-12-01 10:00:00'}], 4: [{id: 13, title: 'New chat', updated_at: '2026-12-09 10:00:00'}, {id: 14, title: 'Other', updated_at: '2026-12-02 10:00:00'}]};
    const home = await boot({selected: {project: 0, chat: 0, view: ''}, projects: allProjects, chatsByProject: allChats});
    const homeOv = () => home.w.document.getElementById('mago-ws-overview');
    const cards = () => [...homeOv().querySelectorAll('.mago-ov-project')];
    check('opening the workspace with no selection shows the overview of all projects', homeOv().hidden === false && homeOv().classList.contains('is-all') && home.w.document.getElementById('mago-chat').hidden === true);
    check('every project is a card, the most recently active first (a chat counts as activity)', cards().map((c) => c.dataset.project).join() === '4,3', cards().map((c) => c.dataset.project).join());
    check('a card shows name as text, instructions, chat count', cards()[1].querySelector('.mago-ov-project-name').textContent === 'Spring <i>x</i>' && homeOv().querySelectorAll('i').length === 0 && cards()[1].querySelector('.mago-ov-project-text').textContent === 'Be brief' && cards()[1].querySelector('.mago-ov-project-meta span').textContent === '1 chat' && cards()[0].querySelector('.mago-ov-project-meta span').textContent === '2 chats', cards().map((c) => c.textContent).join('|'));
    check('the address says projects', home.w.location.search === '?view=projects', home.w.location.search);
    check('the welcome state is prepared behind it', home.greets.length === 1);
    cards()[1].click();
    check('a card opens the overview of that project', homeOv().querySelector('.mago-ov-title').textContent === 'Spring <i>x</i>' && !homeOv().classList.contains('is-all') && home.w.location.search === '?project=3&view=overview', home.w.location.search);
    home.w.document.getElementById('mago-ws-all-projects').click();
    check('the Projects heading in the rail goes back to the overview of all projects', homeOv().classList.contains('is-all') && home.w.location.search === '?view=projects' && home.w.document.getElementById('mago-ws-all-projects').classList.contains('is-selected'), home.w.location.search);
    check('it also puts the rail back on the project list', !home.w.document.querySelector('.mago-ws-back-link'));
    home.w.document.getElementById('mago-ws-new-chat').click();
    check('New chat leaves the overview for the chat', homeOv().hidden === true && home.w.document.getElementById('mago-chat').hidden === false && home.w.location.search === '');
    home.w.document.getElementById('mago-ws-all-projects').click();
    [...homeOv().querySelectorAll('.mago-ws-btn')].find((b) => b.textContent === 'New project').click();
    check('New project from the overview opens the project dialog', !!home.w.document.querySelector('.mago-ws-dialog [name="name"]'));
    const linked = await boot({selected: {project: 0, chat: 12, view: ''}, projects: allProjects, chatsByProject: allChats});
    check('a link to a chat still opens the chat', linked.w.document.getElementById('mago-ws-overview').hidden === true && JSON.stringify(linked.chatCalls) === '[["load",12,"Old chat"]]', JSON.stringify(linked.chatCalls));
    const empty = await boot({selected: {project: 0, chat: 0, view: ''}, projects: [], chatsByProject: {none: []}});
    check('with no projects the overview says so', empty.w.document.querySelector('#mago-ws-overview .mago-ov-none') !== null && empty.w.document.querySelectorAll('.mago-ov-project').length === 0);

    // the welcome state of a project
    const welcomeProjects = [
        {id: 3, name: 'Spring', instructions: '', welcome: {title: 'Spring <b>sale</b>', text: 'Prices in this project', starters: ['Set the price of GRD-001', 'List the red gears']}},
        {id: 4, name: 'Plain', instructions: '', welcome: {title: '', text: '', starters: []}}
    ];
    const wb = await boot({selected: {project: 3, chat: 0, view: 'chat'}, projects: welcomeProjects, chatsByProject: {none: [], 3: [], 4: []}});
    const wdoc = wb.w.document;
    const wtitle = () => wdoc.querySelector('.mago-welcome-title').textContent;
    const starterTexts = () => [...wdoc.querySelectorAll('.mago-starter')].map((b) => b.textContent);
    check('a project with a welcome shows its title as text and its text', wtitle() === 'Spring <b>sale</b>' && wdoc.querySelectorAll('#mago-welcome b').length === 0 && wdoc.querySelector('.mago-welcome-text').textContent === 'Prices in this project', wtitle());
    check('and its own starter questions instead of the core ones', starterTexts().join('|') === 'Set the price of GRD-001|List the red gears', starterTexts().join('|'));
    wdoc.querySelectorAll('.mago-starter')[1].click();
    check('a starter sends its question as a message', JSON.stringify(wb.chatCalls.slice(-1)) === '[["ask","List the red gears"]]', JSON.stringify(wb.chatCalls));
    wdoc.getElementById('mago-ws-all-projects').click();
    wdoc.querySelector('.mago-ov-project[data-project="4"]').click();
    [...wdoc.querySelectorAll('.mago-ws-btn')].find((b) => b.textContent === 'New chat in this project').click();
    check('a project with an empty welcome gets core\'s back', wtitle() === 'Hi Admin' && wdoc.querySelector('.mago-welcome-text').textContent === 'Core text' && starterTexts().join('|') === 'Core question', wtitle() + ' / ' + starterTexts().join('|'));
    wdoc.getElementById('mago-ws-new-chat').click();
    check('a chat in no project has core\'s welcome', wtitle() === 'Hi Admin' && starterTexts().join('|') === 'Core question');
    wdoc.getElementById('mago-ws-all-projects').click();
    wdoc.querySelector('.mago-ws-group-title').click();
    wdoc.querySelector('.mago-ws-group-add').click();
    check('a new chat in the project with a welcome shows it again', wtitle() === 'Spring <b>sale</b>' && starterTexts().length === 2);
    // the edit dialog carries the welcome and saves it
    wdoc.querySelector('.mago-ws-group-edit').click();
    const dlgf = (n) => wdoc.querySelector('.mago-ws-dialog [name="' + n + '"]');
    check('the edit dialog holds the welcome', dlgf('welcome_title').value === 'Spring <b>sale</b>' && dlgf('welcome_starters').value === 'Set the price of GRD-001\nList the red gears');
    dlgf('welcome_starters').value = 'Only one';
    [...wdoc.querySelectorAll('.mago-ws-dialog .mago-ws-btn')].find((b) => b.textContent === 'Save').click();
    await tick(40);
    const welcomeSave = wb.calls.find((c) => c.method === 'POST' && c.url.startsWith('/p/save'));
    check('saving sends the welcome', welcomeSave && welcomeSave.body.welcome_title === 'Spring <b>sale</b>' && welcomeSave.body.welcome_starters === 'Only one' && welcomeSave.body.welcome_text === 'Prices in this project', JSON.stringify(welcomeSave));

    // the Generate buttons of the welcome fields
    const gen = await boot({selected: {project: 3, chat: 0, view: 'chat'}, projects: welcomeProjects, chatsByProject: {none: [], 3: [], 4: []}});
    const gdoc = gen.w.document;
    gdoc.querySelector('.mago-ws-group-title').click();
    gdoc.querySelector('.mago-ws-group-edit').click();
    const gbtn = (field) => gdoc.querySelector('.mago-ws-dialog [name="' + field + '"]').closest('.mago-ws-field').querySelector('.mago-ws-generate');
    check('each welcome field has a small Generate button, the other fields have none', !!gbtn('welcome_title') && !!gbtn('welcome_text') && !!gbtn('welcome_starters') && gdoc.querySelectorAll('.mago-ws-generate').length === 3);
    gdoc.querySelector('.mago-ws-dialog [name="name"]').value = 'Spring sale';
    gbtn('welcome_text').click();
    check('the button is disabled while the AI works', gbtn('welcome_text').disabled === true);
    await tick(40);
    const genCall = gen.calls.find((c) => c.url.startsWith('/p/generateWelcome'));
    check('Generate asks for that part, with the form as it is now', genCall && genCall.method === 'POST' && genCall.body.part === 'text' && genCall.body.name === 'Spring sale' && genCall.body.welcome_title === 'Spring <b>sale</b>' && genCall.body.form_key === 'FK', JSON.stringify(genCall));
    check('the suggestion lands in that field only, and the button is back', gdoc.querySelector('.mago-ws-dialog [name="welcome_text"]').value === 'Suggested text' && gdoc.querySelector('.mago-ws-dialog [name="welcome_title"]').value === 'Spring <b>sale</b>' && gbtn('welcome_text').disabled === false);
    check('nothing is saved by generating', !gen.calls.some((c) => c.url.startsWith('/p/save')));
    const failing = await boot({selected: {project: 3, chat: 0, view: 'chat'}, projects: welcomeProjects, chatsByProject: {none: [], 3: [], 4: []}, generateAnswer: {error: 'Mago did not come up with a suggestion. Try again.'}});
    const fdoc = failing.w.document;
    fdoc.querySelector('.mago-ws-group-title').click();
    fdoc.querySelector('.mago-ws-group-edit').click();
    fdoc.querySelector('.mago-ws-dialog [name="welcome_title"]').closest('.mago-ws-field').querySelector('.mago-ws-generate').click();
    await tick(40);
    check('a failed suggestion shows the error and leaves the field alone', fdoc.querySelector('.mago-ws-dialog-error').textContent === 'Mago did not come up with a suggestion. Try again.' && fdoc.querySelector('.mago-ws-dialog [name="welcome_title"]').value === 'Spring <b>sale</b>');

    console.log(results.join('\n'));
    process.exit(results.some((r) => r.startsWith('FAIL')) ? 1 : 0);
})();
