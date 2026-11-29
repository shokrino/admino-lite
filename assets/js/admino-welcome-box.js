(function () {
    'use strict';

    function placeWelcomeBox() {
        var card = document.querySelector('.admino-welcome-card[data-admino-welcome-pending]');
        if (!card) return;

        var widgets = document.getElementById('dashboard-widgets-wrap');
        if (widgets && widgets.parentNode) {
            widgets.parentNode.insertBefore(card, widgets);
        }
        card.removeAttribute('data-admino-welcome-pending');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', placeWelcomeBox);
    } else {
        placeWelcomeBox();
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('.admino-welcome-dismiss');
        if (!button || !window.adminoWelcomeBox) return;

        var card = button.closest('.admino-welcome-card');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        var data = new FormData();
        data.append('action', 'admino_dismiss_welcome_box');
        data.append('nonce', window.adminoWelcomeBox.nonce);

        fetch(window.adminoWelcomeBox.ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: data
        }).then(function (response) {
            if (!response.ok) throw new Error('Request failed');
            return response.json();
        }).then(function (json) {
            if (!json || !json.success) throw new Error('Request failed');
            if (card) {
                card.classList.add('is-dismissing');
                window.setTimeout(function () { card.remove(); }, 240);
            }
        }).catch(function () {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            if (!card) return;
            var status = card.querySelector('.admino-welcome-status');
            if (!status) {
                status = document.createElement('div');
                status.className = 'admino-welcome-status';
                status.setAttribute('role', 'alert');
                card.appendChild(status);
            }
            status.textContent = window.adminoWelcomeBox.errorMessage || 'بستن پیام انجام نشد؛ دوباره تلاش کنید.';
        });
    });
}());
