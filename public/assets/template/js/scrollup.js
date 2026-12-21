(function (window, document) {
    'use strict';

    var SCROLLUP_CSS = '\
.action-to-top {\n\
    position: fixed;\n\
    top: 0;\n\
    bottom: 0;\n\
    left: 0;\n\
    width: 75px;\n\
    -moz-opacity: 0.3;\n\
    filter: alpha(opacity=30);\n\
    opacity: 0.3;\n\
    display: none;\n\
}\n\
\n\
.action-to-top .action-to-top-panel {\n\
    width: 100%;\n\
    height: 100%;\n\
    font-size: 11px;\n\
    color: #3F8AD7;\n\
    padding-top: 10px;\n\
}\n\
\n\
.action-to-top:hover {\n\
    -moz-opacity: 0.9;\n\
    filter: alpha(opacity=90);\n\
    opacity: 0.9;\n\
}\n\
\n\
.action-to-top:hover .action-to-top-panel {\n\
    cursor: pointer;\n\
    background: #f0f0f0;\n\
}\n\
\n\
.action-to-top .action-to-top-button {\n\
    text-align: left;\n\
    line-height: 10px;\n\
    margin-left: 10px;\n\
    font-family: tahoma, arial, verdana, sans-serif;\n\
    font-weight: bold;\n\
    font-size: 12px;\n\
}\n\
\n\
.action-to-top .action-to-top-button .arrow {\n\
    font-size: 14px;\n\
    font-weight: bold;\n\
    font-family: tahoma;\n\
    vertical-align: middle;\n\
}\n\
\n\
.action-to-top.mini {\n\
    width: 40px;\n\
}\n\
\n\
.action-to-top.mini .action-to-top-panel .arrow {\n\
    font-size: 20px;\n\
}\n\
\n\
.action-to-top.mini .action-to-top-panel .label {\n\
    display: none;\n\
}\n\
';

    var STYLE_ID = 'scrollup-style';
    var SHOW_THRESHOLD = 400;
    var MINI_WIDTH = 1330;

    function injectStyle() {
        if (document.getElementById(STYLE_ID)) {
            return;
        }
        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.type = 'text/css';
        style.appendChild(document.createTextNode(SCROLLUP_CSS));
        (document.head || document.getElementsByTagName('head')[0] || document.documentElement).appendChild(style);
    }

    function getScrollTop() {
        return window.pageYOffset
            || (document.documentElement && document.documentElement.scrollTop)
            || (document.body && document.body.scrollTop)
            || 0;
    }

    function scrollToTop() {
        var start = getScrollTop();
        if (start <= 0) {
            return;
        }

        if ('scrollBehavior' in document.documentElement.style) {
            window.scrollTo({top: 0, behavior: 'smooth'});
            return;
        }

        var startTime = Date.now ? Date.now() : new Date().getTime();
        var duration = 500;

        function step() {
            var now = Date.now ? Date.now() : new Date().getTime();
            var progress = Math.min(1, (now - startTime) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            window.scrollTo(0, Math.round(start * (1 - eased)));
            if (progress < 1) {
                if (window.requestAnimationFrame) {
                    window.requestAnimationFrame(step);
                } else {
                    window.setTimeout(step, 16);
                }
            }
        }

        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(step);
        } else {
            window.setTimeout(step, 16);
        }
    }

    function init() {
        if (!document.body || document.getElementById('scrollup-panel')) {
            return;
        }

        injectStyle();

        var panel = document.createElement('div');
        panel.id = 'scrollup-panel';
        panel.className = 'action-to-top';

        var panelInner = document.createElement('div');
        panelInner.className = 'action-to-top-panel';
        panelInner.title = 'Наверх';

        var button = document.createElement('div');
        button.className = 'action-to-top-button';

        var arrow = document.createElement('span');
        arrow.className = 'arrow';
        arrow.appendChild(document.createTextNode('\u2191'));

        var label = document.createElement('span');
        label.className = 'label';
        label.appendChild(document.createTextNode('Наверх'));

        button.appendChild(arrow);
        button.appendChild(document.createTextNode(' '));
        button.appendChild(label);
        panelInner.appendChild(button);
        panel.appendChild(panelInner);
        document.body.appendChild(panel);

        panelInner.addEventListener('click', function (event) {
            if (event && event.preventDefault) {
                event.preventDefault();
            }
            scrollToTop();
        });

        function updateVisibility() {
            panel.style.display = getScrollTop() > SHOW_THRESHOLD ? 'block' : 'none';
        }

        function updateSize() {
            var width = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth || 0;
            if (width < MINI_WIDTH) {
                panel.className = 'action-to-top mini';
            } else {
                panel.className = 'action-to-top';
            }
        }

        window.addEventListener('scroll', updateVisibility, false);
        window.addEventListener('resize', updateSize, false);

        updateSize();
        updateVisibility();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
