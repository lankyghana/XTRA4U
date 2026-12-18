/*
 * Christmas layer behaviour (loaded only while the season is active; see <x-seasonal.christmas />).
 * All the motion is CSS. This file only:
 *   - pauses the animations while the tab is hidden,
 *   - lightens the effect on weak / data-saving devices,
 *   - wires the "festive effects" switch (preference kept in localStorage),
 *   - shows the greeting once per browser session.
 * No dependencies, no timers, no per-frame work.
 */
(function () {
    if (window.__xtra4uChristmas) {
        return;
    }
    window.__xtra4uChristmas = true;

    var root = document.querySelector('[data-xmas-root]');
    if (!root) {
        return;
    }

    var STORAGE_KEY = 'xtra4u.christmas';
    var GREETING_KEY = 'xtra4u.christmas.greeted';

    function store(fn) {
        try {
            return fn(window.localStorage);
        } catch (e) {
            return null;
        }
    }

    // Pause every animation while nobody can see them.
    function syncVisibility() {
        root.classList.toggle('is-paused', document.hidden);
    }
    document.addEventListener('visibilitychange', syncVisibility);
    syncVisibility();

    // Fewer particles, no sleigh, on low-end or data-saving devices.
    var conn = navigator.connection || {};
    if (conn.saveData || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2) || (navigator.deviceMemory && navigator.deviceMemory <= 2)) {
        root.classList.add('is-lite');
    }

    // Festive effects switch.
    var toggle = root.querySelector('[data-xmas-toggle]');
    function renderToggle() {
        var on = !root.classList.contains('is-off');
        if (toggle) {
            toggle.setAttribute('aria-pressed', on ? 'true' : 'false');
            toggle.title = 'Festive effects: ' + (on ? 'on' : 'off');
        }
    }
    if (toggle) {
        toggle.addEventListener('click', function () {
            var off = root.classList.toggle('is-off');
            store(function (s) {
                if (off) {
                    s.setItem(STORAGE_KEY, 'off');
                } else {
                    s.removeItem(STORAGE_KEY);
                }
            });
            renderToggle();
        });
    }
    renderToggle();

    // The greeting is a once-per-session nicety, not something to repeat on every page of a long admin session.
    var greeting = root.querySelector('.xmas-greet');
    if (greeting) {
        var seen = false;
        try {
            seen = window.sessionStorage.getItem(GREETING_KEY) === '1';
            window.sessionStorage.setItem(GREETING_KEY, '1');
        } catch (e) { /* storage unavailable: show it, it fades out by itself */ }
        if (seen) {
            greeting.remove();
        }
    }
})();
