/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Organiser scanner: getUserMedia + local jsQR 1.4.0, then preview (never
 * consumes) and explicit confirm. Manual paste uses the same endpoints.
 * Scanning never records attendance by itself.
 */
(function () {
    var root = document.getElementById('attendance-scan');
    if (!root) {
        return;
    }

    var TOKEN_PATTERN = /^TCEA1\.[A-Za-z0-9_-]{43}\.\d{10}\.[A-Za-z0-9_-]{43}$/;

    var tokenInput = document.getElementById('attendance-token');
    var tokenFormat = document.getElementById('attendance-token-format');
    var previewBtn = document.getElementById('attendance-preview-btn');
    var confirmBtn = document.getElementById('attendance-confirm-btn');
    var clearBtn = document.getElementById('attendance-clear-btn');
    var previewBox = document.getElementById('attendance-preview');
    var feedback = document.getElementById('attendance-scan-feedback');
    var nameEl = document.getElementById('preview-name');
    var codeEl = document.getElementById('preview-code');
    var expiresEl = document.getElementById('preview-expires');
    var startBtn = document.getElementById('attendance-camera-start');
    var stopBtn = document.getElementById('attendance-camera-stop');
    var video = document.getElementById('attendance-camera-video');
    var canvas = document.getElementById('attendance-camera-canvas');
    var cameraStatus = document.getElementById('attendance-camera-status');

    var pendingToken = '';
    var lastSubmittedToken = '';
    var previewInFlight = false;
    var stream = null;
    var scanTimer = null;
    var lastDecodedToken = '';
    var lastDecodeAt = 0;

    function csrf() {
        return root.dataset.csrf;
    }

    function isSecure() {
        return root.dataset.secure === '1' || window.isSecureContext === true;
    }

    function showFeedback(message, isError) {
        if (!feedback) {
            return;
        }
        feedback.hidden = !message;
        feedback.textContent = message || '';
        feedback.classList.toggle('is-error', !!isError);
    }

    function setCameraStatus(message) {
        if (cameraStatus) {
            cameraStatus.textContent = message || '';
        }
    }

    function clearPreview() {
        pendingToken = '';
        if (previewBox) {
            previewBox.hidden = true;
        }
        if (nameEl) {
            nameEl.textContent = '—';
        }
        if (codeEl) {
            codeEl.textContent = '—';
        }
        if (expiresEl) {
            expiresEl.textContent = '—';
        }
    }

    function tokenLooksValid(token) {
        return TOKEN_PATTERN.test(token);
    }

    function postJson(url, payload) {
        return fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data };
            });
        });
    }

    function stopCamera() {
        if (scanTimer) {
            window.clearTimeout(scanTimer);
            scanTimer = null;
        }
        if (stream) {
            stream.getTracks().forEach(function (track) {
                track.stop();
            });
            stream = null;
        }
        if (video) {
            video.pause();
            video.srcObject = null;
            video.hidden = true;
        }
        if (startBtn) {
            startBtn.hidden = false;
        }
        if (stopBtn) {
            stopBtn.hidden = true;
        }
        setCameraStatus('Camera is off.');
    }

    function scheduleScan() {
        if (!stream || !video || video.paused || video.ended) {
            return;
        }
        scanTimer = window.setTimeout(scanFrame, 250);
    }

    function scanFrame() {
        if (!stream || !video || !canvas || typeof jsQR !== 'function') {
            return;
        }
        if (video.readyState < 2) {
            scheduleScan();
            return;
        }

        var width = video.videoWidth;
        var height = video.videoHeight;
        if (!width || !height) {
            scheduleScan();
            return;
        }

        canvas.width = width;
        canvas.height = height;
        var context = canvas.getContext('2d', { willReadFrequently: true });
        context.drawImage(video, 0, 0, width, height);
        var image = context.getImageData(0, 0, width, height);
        var code = jsQR(image.data, image.width, image.height, { inversionAttempts: 'dontInvert' });

        if (code && code.data) {
            var token = String(code.data).trim();
            var now = Date.now();
            if (token && (token !== lastDecodedToken || now - lastDecodeAt > 2500)) {
                lastDecodedToken = token;
                lastDecodeAt = now;
                if (tokenInput) {
                    tokenInput.value = token;
                }
                setCameraStatus('QR code detected. Checking the participant…');
                requestPreview(token, true);
            }
        }

        scheduleScan();
    }

    function startCamera() {
        if (!isSecure()) {
            showFeedback('Camera access needs HTTPS or localhost. Use the manual token field on this page.', true);
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showFeedback('This browser cannot open the camera. Paste the attendance token instead.', true);
            return;
        }
        if (typeof jsQR !== 'function') {
            showFeedback('The local QR scanner library failed to load. Refresh the page or use the manual token field.', true);
            return;
        }

        stopCamera();
        setCameraStatus('Asking for camera permission…');

        navigator.mediaDevices.getUserMedia({
            audio: false,
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            }
        }).then(function (mediaStream) {
            stream = mediaStream;
            if (!video) {
                return;
            }
            video.srcObject = stream;
            video.hidden = false;
            return video.play();
        }).then(function () {
            if (startBtn) {
                startBtn.hidden = true;
            }
            if (stopBtn) {
                stopBtn.hidden = false;
            }
            setCameraStatus('Camera on. Hold the student attendance QR in the frame.');
            scheduleScan();
        }).catch(function (error) {
            stopCamera();
            var message = 'Camera permission was refused or the camera is unavailable. Paste the token below instead.';
            if (error && error.name === 'NotAllowedError') {
                message = 'Camera permission was denied. Allow the camera for this site, or paste the token below.';
            } else if (error && error.name === 'NotFoundError') {
                message = 'No camera was found on this device. Paste the attendance token below.';
            }
            showFeedback(message, true);
            setCameraStatus(message);
        });
    }

    function requestPreview(token, fromCamera) {
        token = (token || '').trim();
        if (!token) {
            showFeedback('Please scan or paste an attendance QR code.', true);
            return;
        }

        if (tokenFormat) {
            tokenFormat.hidden = tokenLooksValid(token);
        }

        if (previewInFlight) {
            return;
        }
        if (token === lastSubmittedToken && pendingToken === token && previewBox && !previewBox.hidden) {
            showFeedback('This QR code is already waiting for confirmation.', false);
            return;
        }

        previewInFlight = true;
        lastSubmittedToken = token;
        if (previewBtn) {
            previewBtn.disabled = true;
        }
        showFeedback('Checking the QR code…', false);

        postJson(root.dataset.previewUrl, { token: token })
            .then(function (result) {
                if (!result.ok || !result.data.ok) {
                    clearPreview();
                    showFeedback((result.data && result.data.message) || 'This QR code was rejected.', true);
                    if (fromCamera) {
                        setCameraStatus('That QR code was rejected. Try again or paste the token.');
                    }
                    return;
                }

                pendingToken = token;
                if (nameEl) {
                    nameEl.textContent = result.data.participant.name;
                }
                if (codeEl) {
                    codeEl.textContent = result.data.participant.registrationCode;
                }
                if (expiresEl) {
                    expiresEl.textContent = result.data.participant.tokenExpiresAt;
                }
                if (previewBox) {
                    previewBox.hidden = false;
                }
                showFeedback('Participant found. Confirm only after you have checked their identity.', false);
                if (fromCamera) {
                    stopCamera();
                    setCameraStatus('Camera stopped after a successful scan. Confirm the participant to record attendance.');
                }
            })
            .catch(function () {
                clearPreview();
                showFeedback('Could not reach the server. Please try again.', true);
            })
            .finally(function () {
                previewInFlight = false;
                if (previewBtn) {
                    previewBtn.disabled = false;
                }
            });
    }

    if (startBtn) {
        startBtn.addEventListener('click', startCamera);
    }
    if (stopBtn) {
        stopBtn.addEventListener('click', function () {
            stopCamera();
            setCameraStatus('Camera stopped.');
        });
    }

    if (previewBtn) {
        previewBtn.addEventListener('click', function () {
            requestPreview(tokenInput ? tokenInput.value : '', false);
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function () {
            if (!pendingToken) {
                showFeedback('Preview the participant before confirming.', true);
                return;
            }

            confirmBtn.disabled = true;
            showFeedback('Recording check-in…', false);

            postJson(root.dataset.confirmUrl, { token: pendingToken, confirm: '1' })
                .then(function (result) {
                    if (!result.ok || !result.data.ok) {
                        showFeedback((result.data && result.data.message) || 'Check-in was refused.', true);
                        return;
                    }

                    showFeedback(result.data.message, false);
                    if (tokenInput) {
                        tokenInput.value = '';
                    }
                    lastSubmittedToken = '';
                    lastDecodedToken = '';
                    clearPreview();
                    stopCamera();
                })
                .catch(function () {
                    showFeedback('Could not reach the server. Please try again.', true);
                })
                .finally(function () {
                    confirmBtn.disabled = false;
                });
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (tokenInput) {
                tokenInput.value = '';
            }
            lastSubmittedToken = '';
            clearPreview();
            showFeedback('', false);
            if (tokenFormat) {
                tokenFormat.hidden = true;
            }
        });
    }

    window.addEventListener('pagehide', stopCamera);
    window.addEventListener('beforeunload', stopCamera);
})();
