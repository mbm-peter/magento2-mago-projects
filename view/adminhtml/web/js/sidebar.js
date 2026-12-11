/*
 * Copyright © Made by Mouses
 */

/**
 * The right sidebar: switches tabs and fills the Details tab. The tabs come from layout XML (see the
 * Sidebar block), so other modules add their own.
 *
 * Extension point: on every change of the selection the workspace dispatches a bubbling
 * `mago:workspace:selection` event on #mago-ws-sidebar, with
 * detail {project: {id, name, instructions, chat_count} | null, chatId: int | null}.
 * A module's tab script listens for it. Tabs can also be opened with `mago:workspace:open-tab`
 * (detail {tab: <tab id>}) dispatched on the same element.
 *
 *   select(project, chatId)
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

        function showDetails(project) {
            var empty = part('empty');
            var list = part('project');
            if (!empty || !list) return;
            empty.hidden = !!project;
            list.hidden = !project;
            if (!project) return;
            part('name').textContent = project.name;
            part('chats').textContent = String(project.chat_count);
            part('instructions').textContent = project.instructions || t('No instructions yet.');
        }

        return {
            select: function (project, chatId) {
                showDetails(project);
                root.dispatchEvent(new CustomEvent('mago:workspace:selection', {
                    bubbles: true,
                    detail: {project: project, chatId: chatId || null}
                }));
            }
        };
    };
});
