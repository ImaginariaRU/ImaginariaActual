(function (window, document) {
    'use strict';

    let initialized = false;

    function getCookie(name) {
        const parts = document.cookie ? document.cookie.split('; ') : [];
        for (let i = 0; i < parts.length; i++) {
            const part = parts[i];
            const eq = part.indexOf('=');
            if (eq > -1 && decodeURIComponent(part.substring(0, eq)) === name) {
                return decodeURIComponent(part.substring(eq + 1));
            }
        }
        return '';
    }

    function setCookie(name, value) {
        document.cookie = name + '=' + encodeURIComponent(value) + '; path=/';
    }

    function now() {
        return window.performance && window.performance.now
            ? window.performance.now()
            : new Date().getTime();
    }

    function easeOutCubic(progress) {
        return 1 - Math.pow(1 - progress, 3);
    }

    function animateWidth(element, from, to, duration, done) {
        if (!duration || duration <= 0 || from === to) {
            if (to === 0) {
                element.style.display = 'none';
            }
            if (done) {
                done();
            }
            return;
        }

        const startedAt = now();

        function step() {
            const elapsed = now() - startedAt;
            const progress = Math.min(1, elapsed / duration);
            const value = from + (to - from) * easeOutCubic(progress);
            element.style.width = Math.max(0, Math.round(value)) + 'px';

            if (progress < 1) {
                if (window.requestAnimationFrame) {
                    window.requestAnimationFrame(step);
                } else {
                    window.setTimeout(step, 16);
                }
            } else if (done) {
                done();
            }
        }

        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(step);
        } else {
            window.setTimeout(step, 16);
        }
    }

    function init() {
        if (initialized) {
            return;
        }
        initialized = true;

        const sidebar = document.getElementById('sidebar');
        const wrapper = document.getElementById('wrapper');
        const showButton = document.getElementById('show-sidebar');
        const hideButton = document.getElementById('hide-sidebar');
        const section = document.querySelector('.toolbar-showhide-sidebar');

        if (!sidebar || !wrapper || !showButton || !hideButton) {
            return;
        }

        let speed = section ? parseInt(section.getAttribute('data-speed'), 10) : 500;
        if (isNaN(speed) || speed < 0) {
            speed = 500;
        }

        let animating = false;

        function isHidden() {
            return wrapper.className.indexOf('no-sidebar') !== -1
                || sidebar.style.display === 'none'
                || window.getComputedStyle(sidebar).display === 'none';
        }

        function syncButtons(hidden) {
            showButton.style.display = hidden ? 'block' : 'none';
            hideButton.style.display = hidden ? 'none' : 'block';
        }

        function hideSidebar() {
            if (animating || isHidden()) {
                return;
            }
            animating = true;

            sidebar.style.overflow = 'hidden';
            const startWidth = sidebar.offsetWidth;
            let startOpacity = parseFloat(window.getComputedStyle(sidebar).opacity);
            if (isNaN(startOpacity)) {
                startOpacity = 1;
            }

            animateWidth(sidebar, startWidth, 0, speed, function () {
                sidebar.style.display = 'none';
                sidebar.style.width = '';
                sidebar.style.opacity = '';
                sidebar.style.overflow = '';
                wrapper.className = (wrapper.className + ' no-sidebar').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
                setCookie('shs', '1');
                syncButtons(true);
                animating = false;
            });

            const startedAt = now();
            function fade() {
                const progress = Math.min(1, (now() - startedAt) / (speed > 0 ? speed : 1));
                sidebar.style.opacity = String(startOpacity * (1 - easeOutCubic(progress)));
                if (progress < 1) {
                    if (window.requestAnimationFrame) {
                        window.requestAnimationFrame(fade);
                    } else {
                        window.setTimeout(fade, 16);
                    }
                }
            }
            fade();
        }

        function showSidebar() {
            if (animating || !isHidden()) {
                return;
            }
            animating = true;

            wrapper.className = wrapper.className.replace(/\bno-sidebar\b/g, '').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
            sidebar.style.display = 'block';
            sidebar.style.width = '';
            sidebar.style.opacity = '';
            sidebar.style.overflow = 'hidden';

            const targetWidth = sidebar.offsetWidth;
            sidebar.style.width = '0px';
            sidebar.style.opacity = '0';

            animateWidth(sidebar, 0, targetWidth, speed, function () {
                sidebar.style.width = '';
                sidebar.style.opacity = '';
                sidebar.style.overflow = '';
                setCookie('shs', '0');
                syncButtons(false);
                animating = false;
            });

            const startedAt = now();
            function fade() {
                const progress = Math.min(1, (now() - startedAt) / (speed > 0 ? speed : 1));
                sidebar.style.opacity = String(easeOutCubic(progress));
                if (progress < 1) {
                    if (window.requestAnimationFrame) {
                        window.requestAnimationFrame(fade);
                    } else {
                        window.setTimeout(fade, 16);
                    }
                }
            }
            fade();
        }

        showButton.addEventListener('click', function (event) {
            if (event && event.preventDefault) {
                event.preventDefault();
            }
            showSidebar();
            return false;
        });

        hideButton.addEventListener('click', function (event) {
            if (event && event.preventDefault) {
                event.preventDefault();
            }
            hideSidebar();
            return false;
        });

        syncButtons(isHidden() || getCookie('shs') === '1');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
