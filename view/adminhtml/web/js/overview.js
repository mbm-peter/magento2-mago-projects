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
 *   hooks.onAsk(project, text)  the first message typed into the box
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

                // A first message: starts a chat in this project and sends it
                var composer = el('form', 'mago-ov-composer');
                var box = el('textarea', 'mago-ov-input');
                box.rows = 2;
                box.placeholder = t('Start a chat in this project…');
                box.setAttribute('aria-label', t('Start a chat in this project…'));
                var send = el('button', 'mago-ws-btn is-primary', t('Send'));
                send.type = 'submit';
                composer.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var text = box.value.trim();
                    if (text) hooks.onAsk(project, text);
                });
                box.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                        e.preventDefault();
                        composer.requestSubmit();
                    }
                });
                composer.appendChild(box);
                composer.appendChild(send);
                root.appendChild(composer);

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
