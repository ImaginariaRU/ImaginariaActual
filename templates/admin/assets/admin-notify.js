(function () {
    'use strict';

    var libPromise = null;
    var cssAdded = false;
    var script = document.currentScript;
    var xzBase = (script && script.getAttribute && script.getAttribute('data-xznotify-base')) || '';
    if (!xzBase && script && script.src) {
        xzBase = script.src.replace(/\/templates\/admin\/assets\/admin-notify\.js(?:\?.*)?$/, '/public/assets/xznotify/');
    }
    if (!xzBase) {
        xzBase = '/public/assets/xznotify/';
    }
    if (xzBase.charAt(xzBase.length - 1) !== '/') {
        xzBase += '/';
    }

    function ensureCss() {
        if (cssAdded) {
            return;
        }

        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = xzBase + 'xz-notify.css';
        document.head.appendChild(link);
        cssAdded = true;
    }

    function ensureLib() {
        if (!libPromise) {
            libPromise = import(xzBase + 'xz-notify.min.js')
                .then(function (module) {
                    return module.default;
                });
        }

        return libPromise;
    }

    window.AdminNotify = function (type, message, options) {
        if (!message) {
            return;
        }

        ensureCss();

        var typeMap = {
            success: 'success',
            error: 'error',
            warning: 'warning',
            info: 'info'
        };
        var settings = {
            type: typeMap[type] || 'info',
            position: 'ne',
            expire: 5000,
            closeable: true
        };

        if (options && typeof options === 'object') {
            Object.keys(options).forEach(function (key) {
                settings[key] = options[key];
            });
        }

        ensureLib()
            .then(function (XZNotify) {
                var notification = XZNotify.create(String(message), settings);
                document.body.appendChild(notification);
            })
            .catch(function () {
                // Уведомления не должны ломать работу админки.
            });
    };

    function showFlashMessages() {
        var data = window.ADMIN_FLASH_MESSAGES;
        if (!data || typeof data !== 'object') {
            return;
        }

        var notice = Array.isArray(data.notice) ? data.notice : [];
        notice.forEach(function (item) {
            var message = item && typeof item === 'object' ? item.msg : item;
            var title = item && typeof item === 'object' ? item.title : '';
            if (message) {
                window.AdminNotify('success', title ? (title + ': ' + message) : message);
            }
        });

        var error = Array.isArray(data.error) ? data.error : [];
        error.forEach(function (item) {
            var message = item && typeof item === 'object' ? item.msg : item;
            var title = item && typeof item === 'object' ? item.title : '';
            if (message) {
                window.AdminNotify('error', title ? (title + ': ' + message) : message);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', showFlashMessages);
    } else {
        showFlashMessages();
    }
})();
