(function ($) {
    'use strict';
    const config = window.NewOrderNotif;
    if (!config) return;
    const interval = Math.max(1000, Number(config.interval) || 30000);
    let running = false, timer = null, polling = false, active = null, acknowledging = false;
    let previousFocus = null, previewFocus = null, previewLoading = false;
    const audio = document.createElement('audio');
    audio.id = 'audioAlert';
    audio.controls = true;
    audio.loop = true;
    audio.preload = 'auto';
    audio.hidden = true;
    document.body.appendChild(audio);

    function status(message) { $('#activateNewOrderDetectText').text(message); }
    function safeURL(value) {
        try {
            const url = new URL(value, window.location.href);
            return /^(https?:)$/.test(url.protocol) ? url.href : '';
        } catch (_) { return ''; }
    }
    function request(action, data) {
        return $.ajax({ url: config.ajax_url, type: 'POST', dataType: 'json', timeout: 20000,
            data: Object.assign({ action: action, security: config.nonce }, data || {}) });
    }
    function expired(xhr) {
        const loggedOut = xhr.status === 400 && String(xhr.responseText).trim() === '0';
        if (xhr.status !== 401 && xhr.status !== 403 && !loggedOut) return false;
        running = false;
        clearTimeout(timer);
        status(config.strings.expired);
        return true;
    }
    function playSound() {
        try {
            const result = audio.play();
            if (result && result.catch) result.catch(function () { $('#nonw-sound-error').text(config.strings.sound); });
        } catch (_) { $('#nonw-sound-error').text(config.strings.sound); }
    }
    audio.addEventListener('error', function () { $('#nonw-sound-error').text(config.strings.sound); });
    function restoreFocus(element) {
        if (element && element.isConnected) element.focus();
        else $('#activateNewOrderDetect').trigger('focus');
    }
    function closePreview() {
        $('#popupEditModal').remove();
        restoreFocus(previewFocus);
    }
    function showAlert(order) {
        if (active || !order || !Number.isInteger(order.id) || order.id < 1 || !order.ack_nonce) return;
        if ($('#popupEditModal').length) closePreview();
        previousFocus = document.activeElement;
        active = order;
        const modal = $('<div id="popupContent" class="nonw-alert" role="dialog" aria-modal="true" aria-labelledby="nonw-alert-title" aria-describedby="nonw-alert-text"></div>');
        const card = $('<div class="nonw-alert-card"></div>').appendTo(modal);
        $('<h2 id="nonw-alert-title"></h2>').text(order.header).appendTo(card);
        const text = $('<p id="nonw-alert-text"></p>').text(order.text + ' ').appendTo(card);
        $('<a target="_blank" rel="noopener noreferrer"></a>').attr('href', safeURL(order.url)).text(order.number).appendTo(text);
        const source = safeURL(order.sound);
        if (audio.src !== source) audio.src = source;
        audio.hidden = false;
        card.append(audio);
        $('<p id="nonw-sound-error" role="status"></p>').appendTo(card);
        $('<p class="nonw-ack-error" role="alert"></p>').appendTo(card);
        $('<button type="button" class="button button-primary nonw-ack"></button>').text(order.confirm || 'OK').appendTo(card);
        $(document.body).append(modal);
        $('.nonw-ack', modal).trigger('focus');
        playSound();
    }
    function schedule() {
        if (!running) return;
        clearTimeout(timer);
        timer = setTimeout(poll, interval);
    }
    function poll() {
        if (!running || polling) return;
        polling = true;
        request('detect_new_order').done(function (response) {
            if (!response || response.success !== true || !response.data) {
                status(config.strings.retry);
                return;
            }
            status(config.strings.active);
            // Leave the visible alert intact. Polling never consumes the server notification.
            showAlert(response.data.order);
        }).fail(function (xhr) {
            if (!expired(xhr)) status(config.strings.retry);
        }).always(function () { polling = false; schedule(); });
    }
    $('#activateNewOrderDetect').on('click', function () {
        if (running) return;
        running = true;
        $(this).prop('disabled', true);
        // Start playback within the user gesture to unlock sound where supported.
        audio.src = safeURL(config.sound_url);
        try {
            const unlock = audio.play();
            if (unlock && unlock.then) unlock.then(function () {
                if (!active) { audio.pause(); audio.currentTime = 0; }
            }).catch(function () {});
        } catch (_) { /* The visible popup offers audio controls if playback is blocked. */ }
        poll();
    });
    $(document).on('click', '.nonw-ack', function () {
        if (!active || acknowledging) return;
        acknowledging = true;
        const order = active, button = $(this).prop('disabled', true);
        $('.nonw-ack-error').text('');
        request('nonw_acknowledge', { orderId: order.id, ack_nonce: order.ack_nonce }).done(function (response) {
            if (!response || response.success !== true) {
                $('.nonw-ack-error').text(config.strings.ackError);
                return;
            }
            audio.pause();
            audio.hidden = true;
            document.body.appendChild(audio);
            $('#popupContent').remove();
            active = null;
            restoreFocus(previousFocus);
            refreshTable();
        }).fail(function (xhr) {
            expired(xhr);
            $('.nonw-ack-error').text(config.strings.ackError);
        }).always(function () { acknowledging = false; button.prop('disabled', false); });
    });
    function refreshTable() {
        request('re_render_recent_order_table').done(function (response) {
            if (response && response.success === true && response.data && typeof response.data.html === 'string') {
                $('#customers-new-order-notification').replaceWith(response.data.html);
            }
        }).fail(expired);
    }
    $(document).on('click', '.nonw-preview', function () {
        if (previewLoading || active) return;
        previewLoading = true;
        previewFocus = this;
        const button = $(this).prop('disabled', true);
        request('show_order_edit_popup_action', { orderId: $(this).attr('data-order-id') }).done(function (response) {
            if (active) return;
            if (!response || response.success !== true || !response.data) { status(config.strings.requestError); return; }
            $('#popupEditModal').remove();
            $(document.body).append(response.data.html);
            $('#popupEditModal').show().find('.nonw-preview-close').trigger('focus');
        }).fail(function (xhr) { if (!expired(xhr)) status(config.strings.requestError); })
            .always(function () { previewLoading = false; button.prop('disabled', false); });
    });
    $(document).on('click', '.nonw-preview-close', closePreview);
    $(document).on('click', '.nonw-update-status', function () {
        const button = $(this).prop('disabled', true), id = $('#popupOrderId').val();
        request('order_edit_status_action', { orderId: id, status: $('#popupStatus').val() }).done(function (response) {
            if (response && response.success === true && response.data) {
                $('#non-status-' + id).text(response.data.status);
                closePreview();
            } else $('.nonw-preview-error').text(config.strings.requestError);
        }).fail(function (xhr) { expired(xhr); $('.nonw-preview-error').text(config.strings.requestError); })
            .always(function () { button.prop('disabled', false); });
    });
    $(document).on('keydown', function (event) {
        const modal = document.getElementById('popupContent') || document.getElementById('popupEditModal');
        if (!modal) return;
        if (event.key === 'Escape' && modal.id === 'popupEditModal') { closePreview(); return; }
        if (event.key !== 'Tab') return;
        const focusable = $(modal).find('a[href], button:not(:disabled), select, input:not([type="hidden"]), audio[controls]')
            .filter(':visible').toArray();
        if (!focusable.length) return;
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
            event.preventDefault(); last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
            event.preventDefault(); first.focus();
        }
    });
})(jQuery);
