/*
 * Copyright © Made by Mouses
 */

/**
 * A small modal on the native <dialog> element. Everything shown goes in with textContent / value.
 *
 *   open({
 *       title: string,
 *       fields: [{name, label, type: 'text'|'textarea'|'select'|'checkboxes', value, options: [{value, label}], required, rows (textarea)}],
 *           a 'checkboxes' field's value is the list of ticked option values, in and out
 *       actions: [{label, kind: 'primary'|'danger'|'plain', run(values) -> Promise|void, close: bool}],
 *       cancelLabel: string
 *   })
 *
 * An action's run() may reject with an Error: its message is shown in the dialog and the dialog stays open.
 */
define([], function () {
    'use strict';

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function open(spec) {
        var dialog = el('dialog', 'mago-ws-dialog');
        var form = el('form', 'mago-ws-dialog-form');
        form.method = 'dialog';
        form.appendChild(el('h2', 'mago-ws-dialog-title', spec.title));

        var inputs = {};
        (spec.fields || []).forEach(function (field, i) {
            var row = el('div', 'mago-ws-field');
            var id = 'mago-ws-f-' + i;
            if (field.type === 'checkboxes') {
                var group = el('fieldset', 'mago-ws-checks');
                group.appendChild(el('legend', 'mago-ws-field-label', field.label));
                var boxes = (field.options || []).map(function (o, n) {
                    var line = el('label', 'mago-ws-check');
                    var box = el('input');
                    box.type = 'checkbox';
                    box.value = String(o.value);
                    box.id = id + '-' + n;
                    box.checked = (field.value || []).map(String).indexOf(String(o.value)) !== -1;
                    line.appendChild(box);
                    line.appendChild(el('span', '', o.label));
                    group.appendChild(line);
                    return box;
                });
                inputs[field.name] = {boxes: boxes};
                row.appendChild(group);
                form.appendChild(row);
                return;
            }
            var label = el('label', 'mago-ws-field-label', field.label);
            label.htmlFor = id;
            // A small button next to the label that fills the field with a suggestion (field.generate.run)
            var head = label;
            if (field.generate) {
                head = el('div', 'mago-ws-field-head');
                head.appendChild(label);
            }
            var input;
            if (field.type === 'textarea') {
                input = el('textarea');
                input.rows = field.rows || 6;
            } else if (field.type === 'select') {
                input = el('select');
                (field.options || []).forEach(function (o) {
                    var option = el('option', '', o.label);
                    option.value = String(o.value);
                    input.appendChild(option);
                });
            } else {
                input = el('input');
                input.type = 'text';
            }
            input.id = id;
            input.name = field.name;
            input.value = field.value === null || field.value === undefined ? '' : String(field.value);
            if (field.required) input.required = true;
            inputs[field.name] = input;
            if (field.generate) {
                var generate = el('button', 'mago-ws-generate', field.generate.label);
                generate.type = 'button';
                generate.title = field.generate.title || field.generate.label;
                // The buttons all say the same, so a screen reader needs the field they belong to
                generate.setAttribute('aria-label', generate.title + ': ' + field.label);
                generate.addEventListener('click', function () {
                    var idle = field.generate.label;
                    error.textContent = '';
                    generate.disabled = true;
                    generate.textContent = field.generate.busyLabel || idle;
                    Promise.resolve().then(function () { return field.generate.run(values()); }).then(function (text) {
                        if (typeof text === 'string' && text !== '') input.value = text;
                    }, function (e) {
                        error.textContent = (e && e.message) || '';
                    }).then(function () {
                        generate.disabled = false;
                        generate.textContent = idle;
                    });
                });
                head.appendChild(generate);
            }
            row.appendChild(head);
            row.appendChild(input);
            form.appendChild(row);
        });

        var error = el('div', 'mago-ws-dialog-error');
        error.setAttribute('role', 'alert');
        form.appendChild(error);

        var buttons = el('div', 'mago-ws-dialog-buttons');
        function values() {
            var out = {};
            Object.keys(inputs).forEach(function (name) {
                var input = inputs[name];
                out[name] = input.boxes
                    ? input.boxes.filter(function (box) { return box.checked; }).map(function (box) { return box.value; })
                    : input.value;
            });
            return out;
        }
        function close() {
            dialog.close();
            dialog.remove();
        }
        (spec.actions || []).forEach(function (action) {
            var button = el('button', 'mago-ws-btn is-' + (action.kind || 'plain'), action.label);
            button.type = 'button';
            button.addEventListener('click', function () {
                if (!form.reportValidity()) return;
                error.textContent = '';
                button.disabled = true;
                Promise.resolve().then(function () { return action.run(values()); }).then(function () {
                    if (action.close !== false) close();
                }, function (e) {
                    error.textContent = (e && e.message) || '';
                }).then(function () { button.disabled = false; });
            });
            buttons.appendChild(button);
        });
        var cancel = el('button', 'mago-ws-btn is-plain', spec.cancelLabel || 'Cancel');
        cancel.type = 'button';
        cancel.addEventListener('click', close);
        buttons.appendChild(cancel);
        form.appendChild(buttons);

        form.addEventListener('submit', function (e) { e.preventDefault(); });
        dialog.addEventListener('cancel', function (e) { e.preventDefault(); close(); });
        dialog.appendChild(form);
        document.body.appendChild(dialog);
        dialog.showModal();
        var first = form.querySelector('input, textarea, select');
        if (first) first.focus();

        return {close: close};
    }

    return {open: open};
});
