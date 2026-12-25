(function () {
    'use strict';
    var root = document.querySelector('.mgd-connect');
    if (!root) return;
    var button = root.querySelector('[data-mgd-copy-prompt]');
    var field = root.querySelector('#mgd-connect-prompt');
    var status = root.querySelector('[data-mgd-copy-status]');
    if (button && field && status) {
        button.addEventListener('click', function () {
            if (!navigator.clipboard || !navigator.clipboard.writeText) {
                field.focus(); field.select();
                status.textContent = 'Bitte den markierten Text manuell kopieren.';
                return;
            }
            navigator.clipboard.writeText(field.value).then(function () {
                field.value = '';
                field.hidden = true;
                button.disabled = true;
                status.textContent = 'Kopiert. Jetzt in deinen Agenten einfügen.';
            }).catch(function () {
                field.focus(); field.select();
                status.textContent = 'Kopieren blockiert. Bitte manuell kopieren.';
            });
        });
        window.addEventListener('pagehide', function () { field.value = ''; });
    }
    root.querySelectorAll('[data-mgd-confirm]').forEach(function (control) {
        control.addEventListener('click', function (event) {
            if (!window.confirm(control.getAttribute('data-mgd-confirm'))) event.preventDefault();
        });
    });
}());
