/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Progressive enhancement for Manual check-in hash navigation on the
 * attendance dashboard. Pages still work without JavaScript.
 */
(function () {
    var tabs = document.querySelector('[data-attendance-tabs]');
    var target = document.getElementById('participant-list');
    if (!tabs) {
        return;
    }

    var dashboardTab = tabs.querySelector('[data-attendance-tab="dashboard"]');
    var manualTab = tabs.querySelector('[data-attendance-tab="manual"]');

    function markManualCurrent(isManual) {
        if (!dashboardTab || !manualTab) {
            return;
        }
        dashboardTab.classList.toggle('is-current', !isManual);
        manualTab.classList.toggle('is-current', isManual);
    }

    function scrollToParticipants() {
        if (!target) {
            return;
        }
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        markManualCurrent(true);
    }

    function syncFromHash() {
        if (window.location.hash === '#participant-list') {
            scrollToParticipants();
        } else if (manualTab && !manualTab.classList.contains('is-current')) {
            markManualCurrent(false);
        }
    }

    function handleParticipantLink(event) {
        var link = event.target.closest('a[href*="#participant-list"]');
        if (!link || !target) {
            return;
        }

        // Same-page hash clicks sometimes do nothing in the browser; force scroll.
        var linkUrl = new URL(link.href, window.location.origin);
        if (linkUrl.pathname === window.location.pathname) {
            event.preventDefault();
            if (window.location.hash !== '#participant-list') {
                history.pushState(null, '', '#participant-list');
            }
            scrollToParticipants();
        }
    }

    tabs.addEventListener('click', handleParticipantLink);
    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-attendance-tabs]')) {
            return;
        }
        handleParticipantLink(event);
    });

    window.addEventListener('hashchange', syncFromHash);
    syncFromHash();
})();
