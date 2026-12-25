/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

const VIBRATION_KEY = 'tomate.vibrate';

function vibrationEnabled() {
    return window.localStorage.getItem(VIBRATION_KEY) === '1';
}

function setVibrationEnabled(enabled) {
    window.localStorage.setItem(VIBRATION_KEY, enabled ? '1' : '0');
}

function vibrateIfAllowed() {
    if (!vibrationEnabled() || typeof navigator.vibrate !== 'function') {
        return;
    }

    navigator.vibrate(18);
}

function registerServiceWorker() {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

function bindVibrationControls() {
    document.querySelectorAll('[data-vibrate-toggle]').forEach((button) => {
        const sync = () => {
            const enabled = vibrationEnabled();
            button.setAttribute('aria-pressed', enabled ? 'true' : 'false');
            button.textContent = enabled ? 'Vibración activada' : 'Vibración desactivada';
        };

        sync();

        if (button.dataset.bound === '1') {
            return;
        }

        button.dataset.bound = '1';

        button.addEventListener('click', () => {
            setVibrationEnabled(!vibrationEnabled());
            sync();
            vibrateIfAllowed();
        });
    });
}

document.addEventListener('click', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    if (target.closest('[data-game-stage] button')) {
        vibrateIfAllowed();
    }
});

registerServiceWorker();
document.addEventListener('DOMContentLoaded', bindVibrationControls);
document.addEventListener('livewire:navigated', bindVibrationControls);
