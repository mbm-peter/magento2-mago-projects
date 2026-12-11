/*
 * Copyright © Made by Mouses
 */

/**
 * The right sidebar: switches tabs and fills the Details tab. The tabs come from layout XML (see the
 * Sidebar block), so other modules add their own.
 *
 * Extension point: on every change of the selection the workspace dispatches a bubbling
 * `mago:workspace:selection` event on #mago-ws-sidebar, with
 * detail {project: {id, name, instructions, addons: [code], chat_count} | null, chat: {id, title, updated_at} | null, chatId: int | null}.
 * A chat in a project has both; a project on its own (its overview) has no chat; a chat outside any project
 * has no project.
 * A module's tab script listens for it; the id of the selected project is also kept in the element's
 * `data-selected-project` attribute for a script that loads after the first selection. Tabs can also be opened with `mago:workspace:open-tab`
 * (detail {tab: <tab id>}) dispatched on the same element.
 *
 * Also on that element: `mago:workspace:turn-end` (detail {conversationId}) when the chat has finished
 * an answer, and `mago:workspace:ask` (dispatched BY a tab, detail {text}) which starts a new chat in the
 * selected project and sends text as its first message.
 *
 *   select(project, chat)
 */
define([], function () {
    'use strict';

    return function createSidebar(options) {
        var root = options.root;
        var t = options.t || function (text) { return text; };

        function open(id) {
            [].forEach.call(root.querySelectorAll('.mago-ws-tab'), function (tab) {
                var on = tab.getAttribute('data-tab') === id;
                tab.classList.toggle('is-active', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            [].forEach.call(root.querySelectorAll('.mago-ws-tabpanel'), function (panel) {
                panel.hidden = panel.getAttribute('data-tab') !== id;
            });
        }

        root.addEventListener('click', function (event) {
            var tab = event.target.closest && event.target.closest('.mago-ws-tab');
            if (tab && root.contains(tab)) open(tab.getAttribute('data-tab'));
        });
        root.addEventListener('mago:workspace:open-tab', function (event) {
            if (event.detail && event.detail.tab) open(event.detail.tab);
        });

        // A tab with a data-addon only shows in a project that has that add-on on (and never outside a project).
        // When the open tab goes away the first tab that is left opens.
        function showAddonTabs(project) {
            var on = (project && project.addons) || [];
            var openGone = false;
            [].forEach.call(root.querySelectorAll('[data-addon]'), function (node) {
                var visible = on.indexOf(node.getAttribute('data-addon')) !== -1;
                if (node.classList.contains('mago-ws-tab')) {
                    node.hidden = !visible;
                    if (!visible && node.classList.contains('is-active')) openGone = true;
                } else if (!visible) {
                    node.hidden = true;
                }
            });
            if (openGone) {
                var first = root.querySelector('.mago-ws-tab:not([hidden])');
                if (first) open(first.getAttribute('data-tab'));
            }
        }

        function part(name) {
            return root.querySelector('[data-details="' + name + '"]');
        }

        // "2026-12-04 21:56:07" (UTC, as stored) -> the admin's local date and time
        function when(value) {
            var date = new Date(String(value || '').replace(' ', 'T') + 'Z');
            return isNaN(date.getTime()) ? '' : date.toLocaleString();
        }

        function showDetails(project, chat) {
            var empty = part('empty');
            var projectList = part('project');
            var chatList = part('chat');
            if (!empty || !projectList || !chatList) return;
            empty.hidden = !!(project || chat);
            projectList.hidden = !project;
            chatList.hidden = !chat;
            if (chat) {
                part('chat-title').textContent = chat.title || t('Untitled chat');
                part('chat-updated').textContent = when(chat.updated_at);
            }
            if (project) {
                part('name').textContent = project.name;
                part('chats').textContent = String(project.chat_count);
                part('instructions').textContent = project.instructions || t('No instructions yet.');
            }
        }

        function emit(name, detail) {
            root.dispatchEvent(new root.ownerDocument.defaultView.CustomEvent(name, {bubbles: true, detail: detail}));
        }

        return {
            select: function (project, chat) {
                // A tab script that loads after the first selection reads it from here (data-selected-project)
                root.setAttribute('data-selected-project', project ? String(project.id) : '');
                showDetails(project, chat);
                showAddonTabs(project);
                emit('mago:workspace:selection', {project: project, chat: chat || null, chatId: chat ? chat.id : null});
            },
            // The chat finished a turn: a tab that shows store data may have to read it again
            turnEnd: function (conversationId) {
                emit('mago:workspace:turn-end', {conversationId: conversationId || null});
            }
        };
    };
});
