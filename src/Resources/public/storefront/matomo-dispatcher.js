(function () {
    'use strict';

    window.dataLayer = window.dataLayer || [];
    window._mtm = window._mtm || [];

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

            window._mtm.push(eventData);
        });

        return result;
    };
})();
