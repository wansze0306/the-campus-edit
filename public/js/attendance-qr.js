/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Countdown and automatic refresh for the student attendance QR page.
 * Refresh goes through the server (CSRF + rate limit) so a new HMAC token
 * is issued and previous unused tokens are revoked.
 */
(function () {
    var root = document.querySelector('.attendance-student-page');
    if (!root || !root.dataset.refreshUrl) {
        return;
    }

    var countdownEl = document.getElementById('attendance-countdown');
    var expiresLabel = document.getElementById('attendance-expires-label');
    var svgEl = document.getElementById('attendance-qr-svg');
    var payloadEl = document.getElementById('attendance-payload');
    var statusEl = document.getElementById('attendance-qr-status');
    var form = document.getElementById('attendance-qr-refresh-form');
    var button = document.getElementById('attendance-qr-refresh');

    var expiresUnix = parseInt(root.dataset.expiresUnix || '0', 10);
    var skew = parseInt(root.dataset.serverNowUnix || '0', 10) - Math.floor(Date.now() / 1000);
    var refreshing = false;
    var timer = null;

    function nowUnix() {
        return Math.floor(Date.now() / 1000) + skew;
    }

    function setStatus(message) {
        if (statusEl) {
            statusEl.textContent = message || '';
        }
    }

    function tick() {
        var remaining = expiresUnix - nowUnix();

        if (countdownEl) {
            countdownEl.textContent = remaining > 0 ? 'Expires in ' + remaining + 's' : 'Expired';
            countdownEl.classList.toggle('is-urgent', remaining <= 20);
        }

        if (remaining <= 5 && !refreshing) {
            refresh();
        }
    }

    function refresh() {
        if (refreshing || !form) {
            return;
        }

        refreshing = true;
        if (button) {
            button.disabled = true;
        }
        setStatus('Refreshing code…');

        var body = new FormData(form);

        fetch(root.dataset.refreshUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body,
            credentials: 'same-origin'
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data.ok) {
                    setStatus((result.data && result.data.message) || 'Could not refresh the code.');
                    return;
                }

                if (svgEl) {
                    svgEl.innerHTML = result.data.svg;
                }
                if (payloadEl) {
                    payloadEl.textContent = result.data.payload;
                }
                if (expiresLabel) {
                    expiresLabel.textContent = result.data.expiresLabel;
                }

                expiresUnix = result.data.expiresAtUnix;
                skew = result.data.serverNowUnix - Math.floor(Date.now() / 1000);
                root.dataset.expiresUnix = String(expiresUnix);
                setStatus('Code refreshed.');
                tick();
            })
            .catch(function () {
                setStatus('Could not refresh the code. Check your connection and try again.');
            })
            .finally(function () {
                refreshing = false;
                if (button) {
                    button.disabled = false;
                }
            });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            refresh();
        });
    }

    tick();
    timer = window.setInterval(tick, 1000);
    window.addEventListener('beforeunload', function () {
        if (timer) {
            window.clearInterval(timer);
        }
    });
})();
