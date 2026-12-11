/*
 * Copyright © Made by Mouses
 */

/**
 * The right sidebar: switches tabs and fills the Details tab. The tabs come from layout XML (see the
 * Sidebar block), so other modules add their own.
 *
 * Extension point: on every change of the selection the workspace dispatches a bubbling
 * `mago:workspace:selection` event on #mago-ws-sidebar, with
 * detail {project: {id, name, instructions, chat_count} | null, chat: {id, title, updated_at} | null, chatId: int | null}.
 * A chat in a project has both; a project on its own (its overview) has no chat; a chat outside any project
 * has no project.
 * A module's tab script listens for it. Tabs can also be opened with `mago:workspace:open-tab`
 * (detail {tab: <tab id>}) dispatched on the same element.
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

        return {
            select: function (project, chat) {
                showDetails(project, chat);
                root.dispatchEvent(new root.ownerDocument.defaultView.CustomEvent('mago:workspace:selection', {
                    bubbles: true,
                    detail: {project: project, chat: chat || null, chatId: chat ? chat.id : null}
                }));
            }
        };
    };
});
