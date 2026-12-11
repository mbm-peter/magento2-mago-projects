/*
 * Copyright © Made by Mouses
 */

/**
 * The rail: the projects and their chats, drawn from a model the workspace hands it. It draws and
 * reports clicks; it does not fetch or decide anything.
 *
 * Everything the admin typed (a project name, a chat title) goes in with textContent, never as markup.
 *
 *   model = {
 *       groups: [{project: {id, name, ...} | null, chats: [{id, title}]}],   // project null: chats in no project
 *       archived: {projects: [{id, name, ...}], chats: [{id, title}]},
 *       selectedProjectId, selectedChatId: number | null,
 *       overviewProjectId: number | null, overviewAll: boolean   // which overview the main area shows
 *       error: string | null
 *   }
 *
 *   hooks.onOpenChat(chat, projectId)      a chat was clicked
 *   hooks.onOpenProject(project)           a project's title was clicked (it also folds or unfolds the group)
 *   hooks.onNewChat(projectId | null)      a new chat in that project (null: in none)
 *   hooks.onEditProject(project, archived) the edit button of a project (archived: it is in the archive)
 *   hooks.onChatMenu(chat, archived)       the "..." button of a chat
 *
 * options.search is an optional <input>: what is typed in it narrows the rail to the chats whose title
 * contains the text, and to the projects whose name does (all their chats then show). Groups are shown
 * unfolded while a search is on. Escape clears it.
 */
define([], function () {
    'use strict';

    return function createRail(options) {
        var list = options.list;
        var t = options.t;
        var hooks = options.hooks;
        var searchInput = options.search || null;
        var lastModel = null;
        var collapsed = {archive: true};

        function query() {
            return searchInput ? searchInput.value.trim().toLowerCase() : '';
        }

        // A group stays unfolded while a search is on, so a match is never hidden in a folded group
        function isFolded(key) {
            return !query() && !!collapsed[key];
        }

        function matches(text, q) {
            return String(text || '').toLowerCase().indexOf(q) !== -1;
        }

        // The model narrowed to the search. A project whose name matches keeps all its chats.
        function narrow(model, q) {
            var groups = [];
            model.groups.forEach(function (g) {
                var projectMatches = !!g.project && matches(g.project.name, q);
                var chats = projectMatches ? g.chats : g.chats.filter(function (c) { return matches(c.title, q); });
                if (projectMatches || chats.length > 0) groups.push({project: g.project, chats: chats});
            });
            var archived = model.archived || {projects: [], chats: []};
            var narrowed = Object.assign({}, model, {
                groups: groups,
                archived: {
                    projects: archived.projects.filter(function (p) { return matches(p.name, q); }),
                    chats: archived.chats.filter(function (c) { return matches(c.title, q); })
                }
            });
            return narrowed;
        }

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        // Line icons on a 16px grid, drawn in the text colour
        var ICONS = {
            plus: '<path d="M8 3.5v9M3.5 8h9"/>',
            back: '<path d="M10 3.5L5.5 8l4.5 4.5"/>',
            edit: '<path d="M10.5 3.5l2 2M3 13l.5-2.5 7-7 2 2-7 7L3 13z"/>',
            more: '<circle cx="3.5" cy="8" r="1" fill="currentColor"/><circle cx="8" cy="8" r="1" fill="currentColor"/><circle cx="12.5" cy="8" r="1" fill="currentColor"/>'
        };

        function icon(name) {
            var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 16 16');
            svg.setAttribute('width', '16');
            svg.setAttribute('height', '16');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '1.5');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            svg.setAttribute('aria-hidden', 'true');
            // Fixed markup from the table above, never admin input
            svg.innerHTML = ICONS[name];
            return svg;
        }

        function iconButton(className, iconName, label, onClick) {
            var button = el('button', className);
            button.appendChild(icon(iconName));
            button.type = 'button';
            button.title = label;
            button.setAttribute('aria-label', label);
            button.addEventListener('click', function (e) {
                e.stopPropagation();
                onClick();
            });
            return button;
        }

        // "now", "5m", "2h", a weekday within the last week, else the date. The server stamps are UTC.
        function shortTime(stamp) {
            var then = Date.parse(String(stamp || '').replace(' ', 'T') + 'Z');
            if (isNaN(then)) return '';
            var minutes = Math.floor((Date.now() - then) / 60000);
            if (minutes < 1) return t('now');
            if (minutes < 60) return minutes + 'm';
            if (minutes < 1440) return Math.floor(minutes / 60) + 'h';
            var date = new Date(then);
            if (minutes < 7 * 1440) return date.toLocaleDateString(undefined, {weekday: 'short'});
            return date.toLocaleDateString(undefined, {day: 'numeric', month: 'short'});
        }

        function heading(key, name, count) {
            var title = el('button', 'mago-ws-group-title');
            title.type = 'button';
            title.setAttribute('aria-expanded', isFolded(key) ? 'false' : 'true');
            title.appendChild(el('span', 'mago-ws-group-name', name));
            title.appendChild(el('span', 'mago-ws-group-count', String(count)));
            return title;
        }

        function chatRow(chat, model, projectId, archived) {
            var item = el('li', 'mago-ws-chat-row');
            var button = el('button', 'mago-ws-chat', chat.title || t('Untitled chat'));
            button.type = 'button';
            button.title = chat.title || '';
            button.dataset.chat = String(chat.id);
            if (chat.id === model.selectedChatId) {
                button.classList.add('is-selected');
                button.setAttribute('aria-current', 'true');
            }
            button.addEventListener('click', function () {
                hooks.onOpenChat(chat, projectId);
            });
            item.appendChild(button);
            var when = shortTime(chat.updated_at);
            if (when) {
                var stamp = el('time', 'mago-ws-chat-time', when);
                stamp.title = chat.updated_at;
                item.appendChild(stamp);
            }
            item.appendChild(iconButton('mago-ws-row-menu', 'more', t('Chat options'), function () {
                hooks.onChatMenu(chat, archived);
            }));

            return item;
        }

        function section(key, titleButton, extra, rows, emptyText, onTitle, selected) {
            var wrap = el('section', 'mago-ws-group' + (onTitle ? ' is-project' : ''));
            var head = el('div', 'mago-ws-group-head');
            var items = el('ul', 'mago-ws-chats');
            items.hidden = isFolded(key);
            titleButton.addEventListener('click', function () {
                // A project that is not open yet opens (unfolded); clicking the open one folds it
                collapsed[key] = onTitle && !selected ? false : !collapsed[key];
                items.hidden = isFolded(key);
                titleButton.setAttribute('aria-expanded', isFolded(key) ? 'false' : 'true');
                if (onTitle) onTitle();
            });
            head.appendChild(titleButton);
            extra.forEach(function (node) { head.appendChild(node); });
            wrap.appendChild(head);
            if (rows.length === 0) {
                items.appendChild(el('li', 'mago-ws-empty', emptyText));
            }
            rows.forEach(function (row) { items.appendChild(row); });
            wrap.appendChild(items);

            return wrap;
        }

        function renderGroup(group, model) {
            var project = group.project;
            var projectId = project ? project.id : null;
            var extra = [];
            if (project) {
                extra.push(iconButton('mago-ws-group-add', 'plus', t('New chat in this project'), function () {
                    hooks.onNewChat(projectId);
                }));
                extra.push(iconButton('mago-ws-group-edit', 'edit', t('Edit project'), function () {
                    hooks.onEditProject(project, false);
                }));
            }
            var key = project ? String(project.id) : 'none';
            var rows = group.chats.map(function (chat) { return chatRow(chat, model, projectId, false); });

            var title = heading(key, project ? project.name : t('No project'), group.chats.length);
            if (project && project.id === model.overviewProjectId) {
                title.classList.add('is-selected');
            }

            return section(key, title, extra, rows, t('No chats yet'), project ? function () {
                hooks.onOpenProject(project);
            } : null, !!project && project.id === model.overviewProjectId);
        }

        function renderArchive(model) {
            var archived = model.archived || {projects: [], chats: []};
            var total = archived.projects.length + archived.chats.length;
            if (total === 0) {
                return null;
            }
            var rows = archived.projects.map(function (project) {
                var item = el('li', 'mago-ws-chat-row');
                var button = el('button', 'mago-ws-chat is-project', project.name);
                button.type = 'button';
                button.title = project.name;
                button.addEventListener('click', function () {
                    hooks.onEditProject(project, true);
                });
                item.appendChild(button);
                return item;
            }).concat(archived.chats.map(function (chat) {
                return chatRow(chat, model, null, true);
            }));

            return section('archive', heading('archive', t('Archived'), total), [], rows, '');
        }

        function drawGroups(model) {
            // Projects first, the chats that are in no project last, the archive at the bottom
            var withProject = model.groups.filter(function (g) { return g.project; });
            var without = model.groups.filter(function (g) { return !g.project; });
            withProject.concat(without).forEach(function (group) {
                list.appendChild(renderGroup(group, model));
            });
            var archive = renderArchive(model);
            if (archive) {
                archive.classList.add('is-archive');
                list.appendChild(archive);
            }
        }

        /*
         * Browsing: the rail shows either the list of projects, or the chats of one project (or of no
         * project). `view` is null (the list), a project id, or 'none'. It follows the workspace when it
         * selects another project (a chat opened, a chat started in a project), and the back link
         * returns to the list.
         */
        var view = null;
        var seenProject;
        var firstDraw = true;

        function resolveView(model) {
            if (model.selectedProjectId !== seenProject) {
                seenProject = model.selectedProjectId;
                if (seenProject) view = seenProject;
            }
            // The overview of all projects goes with the list of projects
            if (model.overviewAll) view = null;
            if (firstDraw) {
                firstDraw = false;
                if (view === null && model.selectedChatId && !model.selectedProjectId) {
                    var inNone = model.groups.some(function (g) {
                        return !g.project && g.chats.some(function (c) { return c.id === model.selectedChatId; });
                    });
                    if (inNone) view = 'none';
                }
            }
            // A project that is gone (archived, deleted) has no view any more
            if (typeof view === 'number' && !model.groups.some(function (g) { return g.project && g.project.id === view; })) {
                view = null;
            }
        }

        function show(next, model) {
            view = next;
            draw(model);
        }

        // The list of projects: one row each, then the chats that are in no project, then the archive
        function drawProjectList(model) {
            model.groups.filter(function (g) { return g.project; }).forEach(function (group) {
                var project = group.project;
                var wrap = el('section', 'mago-ws-group is-project');
                var head = el('div', 'mago-ws-group-head');
                var title = el('button', 'mago-ws-group-title');
                title.type = 'button';
                title.appendChild(el('span', 'mago-ws-group-name', project.name));
                title.appendChild(el('span', 'mago-ws-group-count', String(group.chats.length)));
                title.addEventListener('click', function () {
                    show(project.id, model);
                    hooks.onOpenProject(project);
                });
                head.appendChild(title);
                head.appendChild(iconButton('mago-ws-group-add', 'plus', t('New chat in this project'), function () {
                    show(project.id, model);
                    hooks.onNewChat(project.id);
                }));
                head.appendChild(iconButton('mago-ws-group-edit', 'edit', t('Edit project'), function () {
                    hooks.onEditProject(project, false);
                }));
                wrap.appendChild(head);
                list.appendChild(wrap);
            });

            var none = model.groups.filter(function (g) { return !g.project; })[0];
            if (none) {
                var noneWrap = el('section', 'mago-ws-group is-none');
                var noneTitle = el('button', 'mago-ws-group-title');
                noneTitle.type = 'button';
                noneTitle.appendChild(el('span', 'mago-ws-group-name', t('No project')));
                noneTitle.appendChild(el('span', 'mago-ws-group-count', String(none.chats.length)));
                noneTitle.addEventListener('click', function () { show('none', model); });
                var noneHead = el('div', 'mago-ws-group-head');
                noneHead.appendChild(noneTitle);
                noneWrap.appendChild(noneHead);
                list.appendChild(noneWrap);
            }

            var archive = renderArchive(model);
            if (archive) {
                archive.classList.add('is-archive');
                list.appendChild(archive);
            }
        }

        // One project (or no project) with its chats, under a back link to the list
        function drawChatsOf(group, model) {
            var project = group.project;
            var projectId = project ? project.id : null;

            var back = el('button', 'mago-ws-back-link');
            back.type = 'button';
            back.appendChild(icon('back'));
            back.appendChild(el('span', '', t('Projects')));
            back.addEventListener('click', function () { show(null, model); });
            list.appendChild(back);

            var wrap = el('section', 'mago-ws-group is-open-project');
            var head = el('div', 'mago-ws-group-head');
            var title = el('button', 'mago-ws-group-title');
            title.type = 'button';
            title.appendChild(el('span', 'mago-ws-group-name', project ? project.name : t('No project')));
            title.appendChild(el('span', 'mago-ws-group-count', String(group.chats.length)));
            if (project && project.id === model.overviewProjectId) title.classList.add('is-selected');
            title.addEventListener('click', function () {
                if (project) hooks.onOpenProject(project);
            });
            head.appendChild(title);
            head.appendChild(iconButton('mago-ws-group-add', 'plus', t('New chat in this project'), function () {
                hooks.onNewChat(projectId);
            }));
            if (project) {
                head.appendChild(iconButton('mago-ws-group-edit', 'edit', t('Edit project'), function () {
                    hooks.onEditProject(project, false);
                }));
            }
            wrap.appendChild(head);

            var items = el('ul', 'mago-ws-chats');
            if (group.chats.length === 0) items.appendChild(el('li', 'mago-ws-empty', t('No chats yet')));
            group.chats.forEach(function (chat) { items.appendChild(chatRow(chat, model, projectId, false)); });
            wrap.appendChild(items);
            list.appendChild(wrap);
        }

        function draw(model) {
            list.textContent = '';
            if (model.error) {
                list.appendChild(el('div', 'mago-ws-error', model.error));
            }
            var q = query();
            var rail = list.parentNode;
            if (q) {
                // A search looks across everything: projects with their matching chats, all unfolded
                rail.classList.remove('is-project-view');
                model = narrow(model, q);
                var found = model.groups.length + model.archived.projects.length + model.archived.chats.length;
                if (found === 0) {
                    list.appendChild(el('div', 'mago-ws-empty', t('Nothing matches your search')));
                    return;
                }
                drawGroups(model);
                return;
            }
            resolveView(model);
            var current = null;
            model.groups.forEach(function (g) {
                if (view === 'none' ? !g.project : (g.project && g.project.id === view)) current = g;
            });
            rail.classList.toggle('is-project-view', !!current);
            if (current) {
                drawChatsOf(current, model);
            } else {
                drawProjectList(model);
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                if (lastModel) draw(lastModel);
            });
            searchInput.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && searchInput.value !== '') {
                    e.preventDefault();
                    searchInput.value = '';
                    if (lastModel) draw(lastModel);
                }
            });
        }

        return {
            render: function (model) {
                lastModel = model;
                draw(model);
            }
        };
    };
});
