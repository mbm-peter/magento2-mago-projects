/*
 * Copyright © Made by Mouses
 */

/**
 * The projects workspace page: Mago's chat in the middle, the projects and their chats in the rail.
 *
 * Started by the bootstrap partial as its entry module, after window.MAGO_CONFIG and window.MagoUI are
 * set. window.MAGO_PROJECTS comes from the page (endpoint urls, form key, the chat the url asks for).
 *
 * The chat is core's createChat, mounted on #mago-workspace with no host: there is no admin form here to
 * read or write. The workspace follows the chat through its events: a chat that was just started in a
 * project is put in that project when its first turn ends.
 */
define([
    'MagoAssistant_Mago/js/chat/create-chat',
    'MadeByMouses_MagoProjects/js/rail'
], function (createChat, createRail) {
    'use strict';

    var config = window.MAGO_PROJECTS;
    var root = document.getElementById('mago-workspace');

    function t(text) {
        return (config.i18n && config.i18n[text]) || text;
    }

    function query(params) {
        return Object.keys(params).filter(function (k) { return params[k] !== null && params[k] !== undefined; })
            .map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
    }

    function get(name, params) {
        var url = config.urls[name];
        var q = query(params || {});
        return fetch(url + (q ? (url.indexOf('?') === -1 ? '?' : '&') + q : ''), {
            credentials: 'same-origin',
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) { return response.json(); }).then(function (data) {
            if (data.error) throw new Error(data.error);
            return data;
        });
    }

    function post(name, params) {
        var body = new FormData();
        body.append('form_key', config.formKey);
        Object.keys(params).forEach(function (k) {
            if (params[k] !== null && params[k] !== undefined) body.append(k, params[k]);
        });
        return fetch(config.urls[name], {
            method: 'POST', body: body, credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}
        }).then(function (response) { return response.json(); }).then(function (data) {
            if (data.error) throw new Error(data.error);
            return data;
        });
    }

    var chat = createChat({root: root, config: window.MAGO_CONFIG, ui: window.MagoUI});
    if (!chat) {
        return;
    }

    var state = {
        groups: [],
        selectedProjectId: config.selected.project || null,
        selectedChatId: config.selected.chat || null,
        error: null
    };

    var rail = createRail({
        list: document.getElementById('mago-ws-rail-list'),
        t: t,
        hooks: {
            onOpenChat: function (row, projectId) {
                state.selectedProjectId = projectId;
                state.selectedChatId = row.id;
                chat.loadConversation(row.id, row.title);
                sync();
            },
            onNewChat: newChat
        }
    });

    function newChat(projectId) {
        state.selectedProjectId = projectId;
        state.selectedChatId = null;
        chat.newChat();
        sync();
    }

    // The address follows the selection, so a reload (or a link) lands on the same chat
    function sync() {
        var q = query({project: state.selectedProjectId || null, chat: state.selectedChatId || null});
        window.history.replaceState(null, '', window.location.pathname + (q ? '?' + q : ''));
        rail.render(state);
    }

    function knows(conversationId) {
        return state.groups.some(function (group) {
            return group.chats.some(function (row) { return row.id === conversationId; });
        });
    }

    function load() {
        return get('index').then(function (data) {
            var projects = data.projects;
            var requests = [get('conversations')].concat(projects.map(function (project) {
                return get('conversations', {project_id: project.id});
            }));

            return Promise.all(requests).then(function (answers) {
                var groups = projects.map(function (project, i) {
                    return {project: {id: project.id, name: project.name}, chats: answers[i + 1].conversations};
                });
                groups.push({project: null, chats: answers[0].conversations});
                state.groups = groups;
                state.error = null;
            });
        }).catch(function () {
            state.error = t('Could not load your projects. Try again.');
        }).then(sync);
    }

    // A chat started in a project joins it when its first turn is over (that is when it exists)
    chat.on('stream-end', function (event) {
        var id = event.conversationId;
        if (!id) {
            return;
        }
        var isNew = !knows(id);
        state.selectedChatId = id;
        var assigned = isNew && state.selectedProjectId
            ? post('assignChat', {conversation_id: id, project_id: state.selectedProjectId}).catch(function (e) {
                state.error = e.message || t('Moving this chat into the project failed.');
            })
            : Promise.resolve();

        assigned.then(load);
    });

    load().then(function () {
        if (!state.selectedChatId) {
            // The welcome state only shows once the chat is told nothing is on screen
            chat.showGreetingIfEmpty();
            return;
        }
        var found = null;
        state.groups.forEach(function (group) {
            group.chats.forEach(function (row) {
                if (row.id === state.selectedChatId) {
                    found = {row: row, project: group.project};
                }
            });
        });
        if (found) {
            state.selectedProjectId = found.project ? found.project.id : null;
        }
        chat.loadConversation(state.selectedChatId, found ? found.row.title : '');
        sync();
    });

    document.getElementById('mago-ws-new-chat').addEventListener('click', function () {
        newChat(null);
    });
});
