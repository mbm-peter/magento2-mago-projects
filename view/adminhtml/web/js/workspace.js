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
    'MadeByMouses_MagoProjects/js/rail',
    'MadeByMouses_MagoProjects/js/dialog',
    'MadeByMouses_MagoProjects/js/overview',
    'MadeByMouses_MagoProjects/js/sidebar',
    'MadeByMouses_MagoProjects/js/welcome'
], function (createChat, createRail, dialog, createOverview, createSidebar, createWelcome) {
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

    var chat = createChat({
        root: root,
        config: window.MAGO_CONFIG,
        ui: window.MagoUI,
        // The first message of a chat goes out before the chat exists, so the server learns its project
        // from here (it only uses it for a chat that is not stored yet, and checks that it is yours)
        requestContext: function () {
            return state.selectedProjectId ? {projects: {project_id: state.selectedProjectId}} : {};
        }
    });
    if (!chat) {
        return;
    }

    var state = {
        groups: [],
        archived: {projects: [], chats: []},
        selectedProjectId: config.selected.project || null,
        selectedChatId: config.selected.chat || null,
        overviewProjectId: config.selected.view === 'overview' ? (config.selected.project || null) : null,
        // The overview of all projects is where the workspace opens, unless the address names a chat,
        // a project or its overview
        overviewAll: config.selected.view === 'projects'
            || (!config.selected.view && !config.selected.project && !config.selected.chat),
        error: null
    };

    var chatElement = document.getElementById('mago-chat');
    var allProjectsLink = document.getElementById('mago-ws-all-projects');
    var sidebarElement = document.getElementById('mago-ws-sidebar');
    var sidebar = sidebarElement ? createSidebar({root: sidebarElement, t: t}) : null;
    // The welcome of an empty chat is the selected project's own when it has one
    var welcome = createWelcome({
        root: chatElement,
        onAsk: function (question) {
            chat.ask(question);
        }
    });
    var overview = createOverview({
        root: document.getElementById('mago-ws-overview'),
        t: t,
        hooks: {
            onOpenChat: function (row) {
                openChat(row, state.overviewProjectId);
            },
            onNewChat: function (project) {
                newChat(project.id);
            },
            onEdit: function (project) {
                editProject(project, false);
            },
            onAsk: function (project, text) {
                // The chat joins the project when its first answer is done (see stream-end below)
                newChat(project.id);
                chat.ask(text);
            },
            onOpenProject: openProject,
            onNewProject: function () {
                editProject(null, false);
            }
        }
    });

    function openProject(project) {
        state.overviewAll = false;
        state.overviewProjectId = project.id;
        state.selectedProjectId = project.id;
        state.selectedChatId = null;
        sync();
    }

    function openAllProjects() {
        state.overviewAll = true;
        state.overviewProjectId = null;
        state.selectedProjectId = null;
        state.selectedChatId = null;
        sync();
    }

    function openChat(row, projectId) {
        state.overviewAll = false;
        state.overviewProjectId = null;
        state.selectedProjectId = projectId;
        state.selectedChatId = row.id;
        chat.loadConversation(row.id, row.title);
        sync();
        // The overview hid the chat until sync(); focus once it is visible again
        chat.focusInput();
    }

    var rail = createRail({
        list: document.getElementById('mago-ws-rail-list'),
        search: document.getElementById('mago-ws-search'),
        t: t,
        hooks: {
            onOpenChat: openChat,
            onOpenProject: openProject,
            onNewChat: newChat,
            onEditProject: editProject,
            onChatMenu: chatMenu
        }
    });

    function projectOptions() {
        return [{value: '', label: t('No project')}].concat(state.groups.filter(function (g) { return g.project; })
            .map(function (g) { return {value: g.project.id, label: g.project.name}; }));
    }

    // A project: create (project null) or edit. An archived project can be restored or deleted.
    function editProject(project, archived) {
        var fields = [
            {name: 'name', label: t('Name'), value: project ? project.name : '', required: true},
            {name: 'instructions', label: t('Instructions for Mago in this project'), type: 'textarea',
                value: project ? project.instructions : ''}
        ];
        // What a new chat in this project greets with; a part left empty keeps Mago's own
        var own = (project && project.welcome) || {title: '', text: '', starters: []};
        // The small Generate button next to a field asks the AI for that part, from what is in the form now
        function suggest(part) {
            return {
                label: t('Generate'), busyLabel: t('Generating…'), title: t('Suggest with AI'),
                run: function (values) {
                    return post('generateWelcome', {
                        part: part, name: values.name, instructions: values.instructions,
                        welcome_title: values.welcome_title, welcome_text: values.welcome_text,
                        welcome_starters: values.welcome_starters
                    }).then(function (data) { return data.value; });
                }
            };
        }
        fields.push({name: 'welcome_title', label: t('Welcome title'), value: own.title, generate: suggest('title')});
        fields.push({name: 'welcome_text', label: t('Welcome text'), type: 'textarea', rows: 3, value: own.text,
            generate: suggest('text')});
        fields.push({name: 'welcome_starters', label: t('Starter questions, one per line'), type: 'textarea',
            rows: 4, value: (own.starters || []).join('\n'), generate: suggest('starters')});
        // Only when a module has registered add-ons: which of them this project uses
        if (!archived && (config.addons || []).length) {
            fields.push({name: 'addons', label: t('Add-ons'), type: 'checkboxes',
                options: config.addons.map(function (a) { return {value: a.code, label: a.label}; }),
                value: project ? (project.addons || []) : []});
        }
        var actions = [{
            label: t('Save'), kind: 'primary',
            run: function (values) {
                var params = {project_id: project ? project.id : null, name: values.name,
                    instructions: values.instructions, welcome_title: values.welcome_title,
                    welcome_text: values.welcome_text, welcome_starters: values.welcome_starters};
                // Left out when the dialog had no add-ons, so a save never switches them off by accident
                if (values.addons !== undefined) params.addons = values.addons.join(',');
                return post('save', params).then(load);
            }
        }];
        if (project && !archived) {
            actions.push({label: t('Archive project'), kind: 'plain', run: function () {
                return post('archive', {project_id: project.id}).then(function () {
                    if (state.selectedProjectId === project.id) state.selectedProjectId = null;
                    return load();
                });
            }});
        }
        if (project && archived) {
            actions.push({label: t('Restore'), kind: 'plain', run: function () {
                return post('archive', {project_id: project.id, archived: 0}).then(load);
            }});
            actions.push({label: t('Delete permanently'), kind: 'danger', run: function () {
                if (!window.confirm(t('Delete this project and all its chats? This cannot be undone.'))) {
                    return null;
                }
                return post('delete', {project_id: project.id}).then(load);
            }});
        }
        dialog.open({title: project ? t('Edit project') : t('New project'), fields: fields, actions: actions,
            cancelLabel: t('Cancel')});
    }

    // A chat: move it into a project (or out of all), archive it, or restore it
    function chatMenu(row, archived) {
        var inProject = null;
        state.groups.forEach(function (g) {
            if (g.chats.some(function (c) { return c.id === row.id; })) inProject = g.project ? g.project.id : '';
        });
        var actions = [];
        if (archived) {
            actions.push({label: t('Restore'), kind: 'primary', run: function () {
                return post('archiveChat', {conversation_id: row.id, archived: 0}).then(load);
            }});
        } else {
            actions.push({label: t('Save'), kind: 'primary', run: function (values) {
                var title = (values.title || '').trim();
                var renamed = title !== '' && title !== (row.title || '');
                var moved = String(values.project || '') !== String(inProject === null ? '' : inProject);
                var steps = Promise.resolve();
                if (renamed) {
                    steps = steps.then(function () {
                        return post('renameChat', {conversation_id: row.id, title: title});
                    });
                }
                if (moved) {
                    steps = steps.then(function () {
                        return post('assignChat', {conversation_id: row.id, project_id: values.project || 0});
                    }).then(function () {
                        state.selectedProjectId = values.project ? parseInt(values.project, 10) : null;
                    });
                }
                return steps.then(load);
            }});
            actions.push({label: t('Archive chat'), kind: 'plain', run: function () {
                return post('archiveChat', {conversation_id: row.id}).then(function () {
                    if (state.selectedChatId === row.id) {
                        state.selectedChatId = null;
                        chat.newChat();
                    }
                    return load();
                });
            }});
        }
        dialog.open({
            title: row.title || t('Untitled chat'),
            fields: archived ? [] : [
                {name: 'title', label: t('Title'), type: 'text', value: row.title || '', required: true},
                {name: 'project', label: t('Project'), type: 'select',
                    options: projectOptions(), value: inProject === null ? '' : inProject}
            ],
            actions: actions,
            cancelLabel: t('Cancel')
        });
    }

    function newChat(projectId) {
        state.overviewAll = false;
        state.overviewProjectId = null;
        state.selectedProjectId = projectId;
        state.selectedChatId = null;
        chat.newChat();
        sync();
        chat.focusInput();
    }

    // The address follows the selection, so a reload (or a link) lands on the same chat
    function sync() {
        var overviewGroup = null;
        state.groups.forEach(function (g) {
            if (g.project && g.project.id === state.overviewProjectId) overviewGroup = g;
        });
        // An archived or deleted project has no overview any more
        if (!overviewGroup) state.overviewProjectId = null;

        var q = query({
            project: state.selectedProjectId || null,
            chat: state.selectedChatId || null,
            view: state.overviewProjectId ? 'overview' : (state.overviewAll ? 'projects' : null)
        });
        window.history.replaceState(null, '', window.location.pathname + (q ? '?' + q : ''));
        var showAll = state.overviewAll && !overviewGroup;
        if (overviewGroup) {
            overview.show(overviewGroup.project, overviewGroup.chats);
        } else if (showAll) {
            overview.showAll(state.groups);
        } else {
            overview.hide();
        }
        chatElement.hidden = !!overviewGroup || showAll;
        if (allProjectsLink) allProjectsLink.classList.toggle('is-selected', showAll);
        rail.render(state);
        var welcomeOf = null;
        state.groups.forEach(function (g) {
            if (g.project && g.project.id === state.selectedProjectId) welcomeOf = g.project.welcome || null;
        });
        welcome.apply(welcomeOf);
        if (sidebar) {
            var selected = null;
            var selectedChat = null;
            state.groups.forEach(function (g) {
                if (g.project && g.project.id === state.selectedProjectId) {
                    selected = {
                        id: g.project.id, name: g.project.name, instructions: g.project.instructions,
                        addons: g.project.addons || [], chat_count: g.chats.length
                    };
                }
                g.chats.forEach(function (row) {
                    if (state.selectedChatId && row.id === state.selectedChatId) selectedChat = row;
                });
            });
            // A chat that is open decides the project (a chat outside any project shows no project)
            sidebar.select(selectedChat && !selectedChat.project_id ? null : selected, selectedChat);
        }
    }

    function knows(conversationId) {
        return state.groups.some(function (group) {
            return group.chats.some(function (row) { return row.id === conversationId; });
        });
    }

    function load() {
        // One request for the whole rail: every admin request takes the session lock, and requests
        // sent together would wait on it half a second apart
        return get('rail').then(function (data) {
            state.groups = data.groups;
            state.archived = data.archived;
            state.error = null;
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

        assigned.then(load).then(function () {
            if (sidebar) sidebar.turnEnd(id);
        });
    });

    // A sidebar tab can start a chat: in the selected project, with its text as the first message
    if (sidebarElement) {
        sidebarElement.addEventListener('mago:workspace:ask', function (event) {
            var text = event.detail && typeof event.detail.text === 'string' ? event.detail.text.trim() : '';
            if (text === '') return;
            newChat(state.selectedProjectId);
            chat.ask(text);
        });
    }

    load().then(function () {
        if (state.overviewProjectId || state.overviewAll) {
            // An overview is showing; the chat behind it starts blank for when the admin opens one
            chat.showGreetingIfEmpty();
            return;
        }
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
        chat.focusInput();
    });

    document.getElementById('mago-ws-new-chat').addEventListener('click', function () {
        newChat(null);
    });
    allProjectsLink.addEventListener('click', openAllProjects);
    document.getElementById('mago-ws-new-project').addEventListener('click', function () {
        editProject(null, false);
    });
    // The hint on the New chat button: Cmd+K (Ctrl+K elsewhere) starts a chat in no project
    document.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            newChat(null);
        }
    });
});
