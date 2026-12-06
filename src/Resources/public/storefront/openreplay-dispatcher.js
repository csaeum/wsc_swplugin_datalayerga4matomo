(function () {
    'use strict';

    window.dataLayer = window.dataLayer || [];
    var dispatcherConfig = window.wscDispatcherConfig || {};

    // Buffer events until the OpenReplay SDK (window.tracker) is available.
    // Early page-load events (e.g. view_item) often fire before the async SDK
    // has loaded and would otherwise be dropped silently.
    var pendingEvents = [];
    var readyWatcher = null;
    var waited = 0;
    var POLL_INTERVAL_MS = 200;
    var MAX_WAIT_MS = 10000;

    function flattenEvent(eventData) {
        var ecommerce = eventData.ecommerce || {};
        var items = Array.isArray(ecommerce.items) ? ecommerce.items : [];
        var properties = {
            currency: ecommerce.currency || null,
            value: ecommerce.value || null,
            transaction_id: ecommerce.transaction_id || null
        };

        if (eventData.event === 'purchase') {
            properties.items = items;
        } else if (items[0]) {
            Object.keys(items[0]).forEach(function (key) {
                properties[key] = items[0][key];
            });
        }

        return properties;
    }

    function isReady() {
        return !!window.tracker && typeof window.tracker.event === 'function';
    }

    function send(eventData) {
        var properties = flattenEvent(eventData);
        if (dispatcherConfig.openreplayProjectKey) {
            properties.openreplay_project_key = dispatcherConfig.openreplayProjectKey;
        }

        window.tracker.event(eventData.event, properties);
    }

    function flushPending() {
        var queued = pendingEvents.splice(0);
        queued.forEach(send);
    }

    function startWatcher() {
        if (readyWatcher !== null) {
            return;
        }

        readyWatcher = window.setInterval(function () {
            waited += POLL_INTERVAL_MS;

            if (isReady()) {
                window.clearInterval(readyWatcher);
                readyWatcher = null;
                flushPending();
                return;
            }

            if (waited >= MAX_WAIT_MS) {
                // SDK never became available - drop the buffer to avoid a leak.
                window.clearInterval(readyWatcher);
                readyWatcher = null;
                pendingEvents.length = 0;
            }
        }, POLL_INTERVAL_MS);
    }

    function dispatch(eventData) {
        if (isReady()) {
            send(eventData);
            return;
        }

        pendingEvents.push(eventData);
        startWatcher();
    }

    var originalPush = window.dataLayer.push.bind(window.dataLayer);
    window.dataLayer.push = function () {
        var args = Array.prototype.slice.call(arguments);
        var result = originalPush.apply(window.dataLayer, args);

        args.forEach(function (eventData) {
            if (!eventData || typeof eventData !== 'object' || !eventData.event) {
                return;
            }

            if (eventData.__wscDataLayerManaged !== true) {
                return;
            }

            dispatch(eventData);
        });

        return result;
    };
})();
