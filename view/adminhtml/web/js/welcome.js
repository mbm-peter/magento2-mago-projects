/*
 * Copyright © Made by Mouses
 */

/**
 * The welcome state of the chat (the greeting, its text and the starter questions), made special for a
 * project. It works on the markup core renders in #mago-welcome and puts core's own back when no project
 * (or a project with nothing of its own) is selected. Text goes in with textContent.
 *
 *   apply(welcome | null)  welcome: {title, text, starters: [string]}; an empty part keeps core's
 *
 *   options.root     the element around the chat (the welcome is looked up inside it)
 *   options.onAsk    called with the question of a starter that was clicked
 */
define([], function () {
    'use strict';

    // The icon core gives a starter that names none: fixed markup, never admin input
    var SPARKLE = '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/>'
        + '<path d="M19 17l.7 1.8L21.5 19.5l-1.8.7L19 22l-.7-1.8-1.8-.7 1.8-.7z"/>';
    var CHEVRON = '<polyline points="9 6 15 12 9 18"/>';

    function svg(size, paths, className) {
        var node = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        node.setAttribute('viewBox', '0 0 24 24');
        node.setAttribute('width', String(size));
        node.setAttribute('height', String(size));
        node.setAttribute('fill', 'none');
        node.setAttribute('stroke', 'currentColor');
        node.setAttribute('stroke-width', '1.75');
        node.setAttribute('stroke-linecap', 'round');
        node.setAttribute('stroke-linejoin', 'round');
        node.setAttribute('aria-hidden', 'true');
        if (className) node.setAttribute('class', className);
        node.innerHTML = paths;
        return node;
    }

    return function createWelcome(options) {
        var root = options.root;
        var onAsk = options.onAsk;
        var original = null;

        function parts() {
            return {
                title: root.querySelector('.mago-welcome-title'),
                text: root.querySelector('.mago-welcome-text'),
                starters: root.querySelector('.mago-starters')
            };
        }

        // What core rendered, kept the first time the welcome is touched
        function remember(found) {
            if (original || !found.title) return;
            original = {
                title: found.title.textContent,
                text: found.text ? found.text.textContent : '',
                starters: found.starters ? Array.prototype.slice.call(found.starters.childNodes) : []
            };
        }

        function starter(question) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'mago-starter';
            button.dataset.question = question;
            var icon = document.createElement('span');
            icon.className = 'mago-starter-icon';
            icon.appendChild(svg(16, SPARKLE));
            var label = document.createElement('span');
            label.className = 'mago-starter-text';
            label.textContent = question;
            button.appendChild(icon);
            button.appendChild(label);
            button.appendChild(svg(14, CHEVRON, 'mago-starter-chevron'));
            // Core wires the starters it rendered itself; these are ours
            button.addEventListener('click', function () {
                onAsk(question);
            });
            return button;
        }

        return {
            apply: function (welcome) {
                var found = parts();
                remember(found);
                if (!original) return;

                var own = welcome || {title: '', text: '', starters: []};
                found.title.textContent = own.title || original.title;
                if (found.text) found.text.textContent = own.text || original.text;
                if (found.starters) {
                    found.starters.textContent = '';
                    var custom = (own.starters || []).filter(function (q) { return typeof q === 'string' && q !== ''; });
                    (custom.length ? custom.map(starter) : original.starters).forEach(function (node) {
                        found.starters.appendChild(node);
                    });
                }
            }
        };
    };
});
