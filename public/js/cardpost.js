/* Cardpost front-end (dependency-free replacement of the former webpack/jQuery bundle). */
(function () {
    'use strict';

    var STORE_KEY = 'bbsFormData';

    function fieldsetOf(el) { return el.closest('fieldset'); }

    function checkConsole(input) {
        var fs = fieldsetOf(input);
        if (!fs) { return; }
        var parts = (input.value || '').split('.');
        fs.classList.remove('consoleType', 'monaType');
        if (parts.indexOf('manage') !== -1) {
            fs.classList.add('consoleType');
        } else if (parts.indexOf('aa') !== -1) {
            fs.classList.add('monaType');
        }
    }

    function fileUpload(input) {
        var info = input.parentNode.querySelector('.file_info');
        if (info) { info.textContent = input.files && input.files[0] ? input.files[0].name : ''; }
    }

    function loadFormData() {
        try { return JSON.parse(localStorage.getItem(STORE_KEY)) || []; } catch (e) { return []; }
    }

    function saveFormData(cardUID, name, cons) {
        var list = loadFormData().filter(function (d) { return d.cardUID !== cardUID; });
        list.push({cardUID: cardUID, name: name, console: cons});
        try { localStorage.setItem(STORE_KEY, JSON.stringify(list)); } catch (e) { /* storage full/disabled */ }
    }

    function checkoutFormData(fs) {
        var uid = fs.querySelector('[name=card_uid]');
        if (!uid) { return; }
        var found = loadFormData().filter(function (d) { return d.cardUID === uid.value; });
        if (found.length) {
            fs.querySelector('[name=name]').value = found[0].name || '';
            fs.querySelector('[name=console]').value = found[0].console || '';
        }
    }

    var URL_RE = /\b((?:https?:\/\/|www\.)[^\s<>"']+[^\s<>"'.,;:!?)\]])/gi;

    function linkify(root) {
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var nodes = [];
        while (walker.nextNode()) {
            if (!walker.currentNode.parentNode.closest('a')) { nodes.push(walker.currentNode); }
        }
        nodes.forEach(function (node) {
            var text = node.nodeValue;
            URL_RE.lastIndex = 0;
            if (!URL_RE.test(text)) { return; }
            URL_RE.lastIndex = 0;
            var frag = document.createDocumentFragment(), last = 0, m;
            while ((m = URL_RE.exec(text)) !== null) {
                frag.appendChild(document.createTextNode(text.slice(last, m.index)));
                var a = document.createElement('a');
                a.href = /^www\./i.test(m[1]) ? 'http://' + m[1] : m[1];
                a.textContent = m[1];
                a.target = '_blank';
                a.rel = 'noopener noreferrer nofollow';
                frag.appendChild(a);
                last = m.index + m[1].length;
            }
            frag.appendChild(document.createTextNode(text.slice(last)));
            node.parentNode.replaceChild(frag, node);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[name=console]').forEach(function (el) {
            el.addEventListener('input', function () { checkConsole(el); });
        });
        document.querySelectorAll('[name=image]').forEach(function (el) {
            el.addEventListener('change', function () { fileUpload(el); });
        });
        document.querySelectorAll('p.content').forEach(linkify);
        document.querySelectorAll('.post_form_container').forEach(function (fs) {
            var submit = fs.querySelector('input[type=submit]');
            if (submit) {
                submit.addEventListener('click', function () {
                    saveFormData(
                        fs.querySelector('[name=card_uid]').value,
                        fs.querySelector('[name=name]').value,
                        fs.querySelector('[name=console]').value
                    );
                });
            }
            checkoutFormData(fs);
            var cons = fs.querySelector('[name=console]');
            if (cons) { checkConsole(cons); }
        });
    });
})();
