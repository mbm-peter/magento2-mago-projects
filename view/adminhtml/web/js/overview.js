/*
 * Copyright © Made by Mouses
 */

/**
 * The project overview in the main area: the project's name, the instructions Mago follows in it, and its
 * chats. It draws and reports clicks; the workspace decides what they do. Text goes in with textContent.
 *
 *   show(project, chats)  project: {id, name, instructions}; chats: [{id, title, updated_at}]
 *   hide()
 *
 *   hooks.onOpenChat(chat)  hooks.onNewChat(project)  hooks.onEdit(project)
 */
define([], function () {
    'use strict';

    return function createOverview(options) {
        var root = options.root;
        var t = options.t;
        var hooks = options.hooks;

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function button(className, label, onClick) {
            var node = el('button', className, label);
            node.type = 'button';
            node.addEventListener('click', onClick);
            return node;
        }

        // "2026-12-04 21:56:07" (UTC, as stored) -> the admin's local date
        function when(value) {
            var date = new Date(String(value || '').replace(' ', 'T') + 'Z');
            return isNaN(date.getTime()) ? '' : date.toLocaleDateString();
        }

        return {
            show: function (project, chats) {
                root.textContent = '';
                var head = el('div', 'mago-ov-head');
                head.appendChild(el('h2', 'mago-ov-title', project.name));
                var actions = el('div', 'mago-ov-actions');
                actions.appendChild(button('mago-ws-btn is-primary', t('New chat in this project'), function () {
                    hooks.onNewChat(project);
                }));
                actions.appendChild(button('mago-ws-btn', t('Edit project'), function () {
                    hooks.onEdit(project);
                }));
                head.appendChild(actions);
                root.appendChild(head);

                root.appendChild(el('h3', 'mago-ov-heading', t('Instructions')));
                if (project.instructions) {
                    root.appendChild(el('p', 'mago-ov-instructions', project.instructions));
                } else {
                    root.appendChild(el('p', 'mago-ov-none', t('No instructions yet. Add some to tell Mago how to work in this project.')));
                }

                root.appendChild(el('h3', 'mago-ov-heading', t('Chats') + ' (' + chats.length + ')'));
                if (chats.length === 0) {
                    root.appendChild(el('p', 'mago-ov-none', t('No chats yet')));
                }
                var list = el('ul', 'mago-ov-chats');
                chats.forEach(function (chat) {
                    var item = el('li');
                    var open = button('mago-ov-chat', '', function () {
                        hooks.onOpenChat(chat);
                    });
                    open.dataset.chat = String(chat.id);
                    open.appendChild(el('span', 'mago-ov-chat-title', chat.title || t('Untitled chat')));
                    open.appendChild(el('span', 'mago-ov-chat-date', when(chat.updated_at)));
                    item.appendChild(open);
                    list.appendChild(item);
                });
                root.appendChild(list);
                root.hidden = false;
            },
            hide: function () {
                root.hidden = true;
                root.textContent = '';
            }
        };
    };
});
