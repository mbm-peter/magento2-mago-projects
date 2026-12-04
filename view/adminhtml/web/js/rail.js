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
 *       error: string | null
 *   }
 *
 *   hooks.onOpenChat(chat, projectId)      a chat was clicked
 *   hooks.onOpenProject(project)           a project's title was clicked (it also folds or unfolds the group)
 *   hooks.onNewChat(projectId | null)      a new chat in that project (null: in none)
 *   hooks.onEditProject(project, archived) the edit button of a project (archived: it is in the archive)
 *   hooks.onChatMenu(chat, archived)       the "..." button of a chat
 */
define([], function () {
    'use strict';

    return function createRail(options) {
        var list = options.list;
        var t = options.t;
        var hooks = options.hooks;
        var collapsed = {archive: true};

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function iconButton(className, glyph, label, onClick) {
            var button = el('button', className, glyph);
            button.type = 'button';
            button.title = label;
            button.setAttribute('aria-label', label);
            button.addEventListener('click', function (e) {
                e.stopPropagation();
                onClick();
            });
            return button;
        }

        function heading(key, name, count) {
            var title = el('button', 'mago-ws-group-title');
            title.type = 'button';
            title.setAttribute('aria-expanded', collapsed[key] ? 'false' : 'true');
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
            item.appendChild(iconButton('mago-ws-row-menu', '\u22EF', t('Chat options'), function () {
                hooks.onChatMenu(chat, archived);
            }));

            return item;
        }

        function section(key, titleButton, extra, rows, emptyText, onTitle, selected) {
            var wrap = el('section', 'mago-ws-group');
            var head = el('div', 'mago-ws-group-head');
            var items = el('ul', 'mago-ws-chats');
            items.hidden = !!collapsed[key];
            titleButton.addEventListener('click', function () {
                // A project that is not open yet opens (unfolded); clicking the open one folds it
                collapsed[key] = onTitle && !selected ? false : !collapsed[key];
                items.hidden = collapsed[key];
                titleButton.setAttribute('aria-expanded', collapsed[key] ? 'false' : 'true');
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
                extra.push(iconButton('mago-ws-group-add', '+', t('New chat in this project'), function () {
                    hooks.onNewChat(projectId);
                }));
                extra.push(iconButton('mago-ws-group-edit', '\u270E', t('Edit project'), function () {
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

        return {
            render: function (model) {
                list.textContent = '';
                if (model.error) {
                    list.appendChild(el('div', 'mago-ws-error', model.error));
                }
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
        };
    };
});
