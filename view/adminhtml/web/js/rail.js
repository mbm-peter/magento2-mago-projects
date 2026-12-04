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
 *       groups: [{project: {id, name} | null, chats: [{id, title}]}],   // project null: chats in no project
 *       selectedProjectId: number | null,
 *       selectedChatId: number | null,
 *       error: string | null
 *   }
 *
 *   hooks.onOpenChat(chat, projectId)   a chat was clicked
 *   hooks.onNewChat(projectId | null)   a new chat in that project (null: in none) was asked for
 */
define([], function () {
    'use strict';

    return function createRail(options) {
        var list = options.list;
        var t = options.t;
        var hooks = options.hooks;
        var collapsed = {};

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function groupKey(group) {
            return group.project ? String(group.project.id) : 'none';
        }

        function renderGroup(group, model) {
            var key = groupKey(group);
            var projectId = group.project ? group.project.id : null;
            var section = el('section', 'mago-ws-group');
            var head = el('div', 'mago-ws-group-head');

            var title = el('button', 'mago-ws-group-title');
            title.type = 'button';
            title.setAttribute('aria-expanded', collapsed[key] ? 'false' : 'true');
            title.appendChild(el('span', 'mago-ws-group-name', group.project ? group.project.name : t('No project')));
            title.appendChild(el('span', 'mago-ws-group-count', String(group.chats.length)));

            var items = el('ul', 'mago-ws-chats');
            items.hidden = !!collapsed[key];
            title.addEventListener('click', function () {
                collapsed[key] = !collapsed[key];
                items.hidden = collapsed[key];
                title.setAttribute('aria-expanded', collapsed[key] ? 'false' : 'true');
            });
            head.appendChild(title);

            if (group.project) {
                var add = el('button', 'mago-ws-group-add', '+');
                add.type = 'button';
                add.title = t('New chat in this project');
                add.setAttribute('aria-label', t('New chat in this project'));
                add.addEventListener('click', function () {
                    hooks.onNewChat(projectId);
                });
                head.appendChild(add);
            }
            section.appendChild(head);

            if (group.chats.length === 0) {
                var empty = el('li', 'mago-ws-empty', t('No chats yet'));
                items.appendChild(empty);
            }
            group.chats.forEach(function (chat) {
                var item = el('li');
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
                items.appendChild(item);
            });
            section.appendChild(items);

            return section;
        }

        return {
            render: function (model) {
                list.textContent = '';
                if (model.error) {
                    list.appendChild(el('div', 'mago-ws-error', model.error));
                }
                // Projects first, the chats that are in no project last
                var withProject = model.groups.filter(function (g) { return g.project; });
                var without = model.groups.filter(function (g) { return !g.project; });
                withProject.concat(without).forEach(function (group) {
                    list.appendChild(renderGroup(group, model));
                });
            }
        };
    };
});
