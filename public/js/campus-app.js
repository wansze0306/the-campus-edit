/*
 * THE CAMPUS EDIT - small progressive enhancements for application pages.
 * Author: Lee Wan Sze (Module 1 - Event Management)
 *
 * Every feature is optional: pages work without JavaScript, and all
 * validation is repeated on the server.
 */
(function () {
    'use strict';

    // Confirmation prompts and loading states for form submissions.
    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!(form instanceof HTMLFormElement)) return;

        var message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        form.dataset.submitting = 'true';

        form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
            button.disabled = true;
            button.classList.add('is-loading');
            button.setAttribute('aria-busy', 'true');
            if (button.dataset.loadingText) button.textContent = button.dataset.loadingText;
        });
    });

    // Restore buttons when the page is shown again from the back/forward cache.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelectorAll('button.is-loading').forEach(function (button) {
                button.disabled = false;
                button.classList.remove('is-loading');
                button.removeAttribute('aria-busy');
            });
        });
    });

    // Drag-and-drop banner upload. The real <input type="file"> stays in the
    // form, so the browser submits it normally; the server validates again.
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        var area = zone.querySelector('[data-dropzone-area]');
        var preview = zone.querySelector('[data-dropzone-preview]');
        var image = zone.querySelector('[data-dropzone-image]');
        var nameEl = zone.querySelector('[data-dropzone-name]');
        var sizeEl = zone.querySelector('[data-dropzone-size]');
        var feedback = zone.querySelector('[data-dropzone-feedback]');
        var maxBytes = Number(zone.dataset.maxKb || 2048) * 1024;
        var minWidth = Number(zone.dataset.minWidth || 0);
        var minHeight = Number(zone.dataset.minHeight || 0);
        var objectUrl = null;
        var acceptedFile = null;

        if (!input || !area) return;

        function setInputFile(file) {
            var transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
        }

        // An invalid choice keeps the previously accepted image, if there is one.
        function reject(message) {
            if (acceptedFile) {
                setInputFile(acceptedFile);
            } else {
                clearSelection();
            }
            if (feedback) feedback.textContent = message;
            zone.classList.add('has-error');
        }

        function clearSelection() {
            input.value = '';
            acceptedFile = null;
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            if (preview) preview.hidden = true;
            area.hidden = false;
            zone.classList.remove('has-file');
        }

        function showFile(file) {
            if (feedback) feedback.textContent = '';
            zone.classList.remove('has-error');

            if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !/\.(jpe?g|png|webp)$/i.test(file.name)) {
                reject('"' + file.name + '" is not a JPG, PNG or WebP image.');
                return;
            }

            if (file.size > maxBytes) {
                reject('"' + file.name + '" is ' + formatFileSize(file.size) + '. The banner may not be larger than 2 MB.');
                return;
            }

            var candidateUrl = URL.createObjectURL(file);
            var probe = new Image();
            probe.onload = function () {
                if (probe.naturalWidth < minWidth || probe.naturalHeight < minHeight) {
                    URL.revokeObjectURL(candidateUrl);
                    reject('"' + file.name + '" is ' + probe.naturalWidth + ' x ' + probe.naturalHeight
                        + ' pixels. The banner must be at least ' + minWidth + ' x ' + minHeight + ' pixels.');
                    return;
                }

                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = candidateUrl;
                acceptedFile = file;
                setInputFile(file);
                if (image) image.src = objectUrl;
                if (nameEl) nameEl.textContent = file.name;
                if (sizeEl) sizeEl.textContent = formatFileSize(file.size) + ' · ' + probe.naturalWidth + ' x ' + probe.naturalHeight + ' px';
                if (preview) preview.hidden = false;
                area.hidden = true;
                zone.classList.add('has-file');
            };
            probe.onerror = function () {
                URL.revokeObjectURL(candidateUrl);
                reject('"' + file.name + '" could not be read as an image.');
            };
            probe.src = candidateUrl;
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (file) showFile(file);
        });

        ['dragenter', 'dragover'].forEach(function (type) {
            zone.addEventListener(type, function (event) {
                event.preventDefault();
                zone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'dragend', 'drop'].forEach(function (type) {
            zone.addEventListener(type, function (event) {
                if (type === 'dragleave' && zone.contains(event.relatedTarget)) return;
                zone.classList.remove('is-dragging');
            });
        });

        zone.addEventListener('drop', function (event) {
            event.preventDefault();
            var files = event.dataTransfer && event.dataTransfer.files;
            if (!files || files.length === 0) return;

            if (files.length > 1) {
                if (feedback) feedback.textContent = 'Please drop a single image.';
                zone.classList.add('has-error');
                return;
            }

            // A valid dropped file is placed in the real input by showFile(), so the form submits it.
            showFile(files[0]);
        });

        var replace = zone.querySelector('[data-dropzone-replace]');
        if (replace) replace.addEventListener('click', function () { input.click(); });

        var remove = zone.querySelector('[data-dropzone-remove]');
        if (remove) {
            remove.addEventListener('click', function () {
                clearSelection();
                if (feedback) feedback.textContent = '';
                zone.classList.remove('has-error');
                input.focus();
            });
        }
    });

    // Dropping a file outside the upload area must not navigate away from the form.
    if (document.querySelector('[data-dropzone]')) {
        ['dragover', 'drop'].forEach(function (type) {
            window.addEventListener(type, function (event) {
                if (!event.target.closest || !event.target.closest('[data-dropzone]')) event.preventDefault();
            });
        });
    }

    // Keep focused / active management tabs visible inside horizontal scroll rows.
    function scrollTabIntoView(element) {
        if (!element || typeof element.scrollIntoView !== 'function') return;
        element.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior: 'smooth' });
    }

    document.querySelectorAll(
        '.app-links a.is-active, .section-index a.is-active, .attendance-tabs a.is-current, .when-tabs a.is-active, .public-links a.is-active'
    ).forEach(scrollTabIntoView);

    document.querySelectorAll('.app-links, .section-index, .attendance-tabs, .when-tabs, .public-links').forEach(function (row) {
        row.addEventListener('focusin', function (event) {
            var link = event.target.closest('a');
            if (link && row.contains(link)) scrollTabIntoView(link);
        });
    });

    // Show the selected venue's capacity next to the capacity field.
    document.querySelectorAll('select[data-capacity-target]').forEach(function (select) {
        var capacityInput = document.getElementById(select.dataset.capacityTarget);
        var hint = document.getElementById(select.dataset.capacityHint);

        function update() {
            var option = select.options[select.selectedIndex];
            var capacity = option ? option.dataset.capacity : null;
            if (!capacity) {
                if (hint) hint.textContent = 'Choose a venue to see its capacity.';
                capacityInput && capacityInput.removeAttribute('max');
                return;
            }
            if (capacityInput) capacityInput.max = capacity;
            if (hint) hint.textContent = 'This venue holds up to ' + capacity + ' participants.';
        }

        select.addEventListener('change', update);
        update();
    });
})();
