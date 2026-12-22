(function (window, document) {
    'use strict';

    const config = window.ImaginariaBroadcast || {};
    const urls = Object.assign({
        comment: '/ajax/stream/comment/',
        topic: '/ajax/stream/topic/'
    }, config.urls || {});
    const live = Boolean(config.live);
    let interval = parseInt(config.interval, 10);
    if (!Number.isFinite(interval) || interval < 1) {
        interval = 60;
    }

    let block = null;
    let content = null;
    let nav = null;
    let dropdown = null;
    let dropdownTrigger = null;
    let dropdownLabel = null;
    let dropdownMenu = null;
    let updateButton = null;
    let tabItems = [];
    let activeType = 'comment';

    let timerId = null;
    let requestSeq = 0;
    let controller = null;
    let busy = false;

    function closeDropdown() {
        if (!dropdownTrigger || !dropdownMenu) {
            return;
        }
        dropdownTrigger.classList.remove('opened');
        dropdownMenu.style.display = 'none';
    }

    function toggleDropdown() {
        if (!dropdownTrigger || !dropdownMenu) {
            return;
        }
        const isOpened = dropdownTrigger.classList.toggle('opened');
        dropdownMenu.style.display = isOpened ? 'block' : 'none';
    }

    function getNavTab(type) {
        return Array.from(tabItems).find((item) => {
            return item.dataset.type === type && nav && nav.contains(item);
        }) || null;
    }

    function updateDropdownLabel(type) {
        if (!dropdownLabel) {
            return;
        }
        const source = getNavTab(type) || Array.from(tabItems).find((item) => item.dataset.type === type);
        if (source) {
            const sourceLink = source.querySelector('a');
            if (sourceLink) {
                dropdownLabel.textContent = sourceLink.textContent.trim();
                return;
            }
        }
        dropdownLabel.textContent = type;
    }

    function setActiveTab(type) {
        activeType = type;
        tabItems.forEach((item) => {
            item.classList.toggle('active', item.dataset.type === type);
        });
        updateDropdownLabel(type);
    }

    function initNavigation() {
        nav = block.querySelector('.js-block-stream-nav');
        dropdown = block.querySelector('.js-block-stream-dropdown');
        dropdownTrigger = block.querySelector('.js-block-stream-dropdown-trigger');
        dropdownMenu = block.querySelector('.js-block-stream-dropdown-items');
        dropdownLabel = dropdownTrigger ? dropdownTrigger.querySelector('a') : null;

        if (!nav || !dropdown) {
            return;
        }

        const navItems = nav.querySelectorAll('.js-block-stream-item');
        if (navItems.length >= 3) {
            nav.style.display = 'none';
            dropdown.style.display = '';
        } else {
            nav.style.display = '';
            dropdown.style.display = 'none';
        }

        if (dropdownTrigger && dropdownLabel && dropdownMenu) {
            dropdownMenu.style.display = 'none';
            dropdownLabel.addEventListener('click', (event) => {
                if (event && event.preventDefault) {
                    event.preventDefault();
                }
                toggleDropdown();
            });
            document.addEventListener('click', (event) => {
                if (dropdownTrigger && !dropdownTrigger.contains(event.target)) {
                    closeDropdown();
                }
            });
        }
    }

    function pulseUpdateButton() {
        if (!updateButton) {
            return;
        }
        updateButton.classList.add('active');
        window.setTimeout(() => {
            updateButton.classList.remove('active');
        }, 600);
    }

    async function loadStream(type, options = {}) {
        const url = urls[type];
        if (!url || !content) {
            return false;
        }
        if (busy) {
            if (!options.manual) {
                return false;
            }
            if (controller) {
                controller.abort();
            }
        }

        const seq = ++requestSeq;
        busy = true;
        controller = typeof AbortController !== 'undefined' ? new AbortController() : null;

        try {
            const body = new URLSearchParams();
            body.set('security_ls_key', window.LIVESTREET_SECURITY_KEY || '');

            const response = await window.fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                body: body,
                signal: controller ? controller.signal : undefined
            });
            if (!response.ok) {
                return false;
            }

            const data = await response.json();
            if (seq !== requestSeq) {
                return false;
            }
            if (!data || data.bStateError || typeof data.sText !== 'string') {
                return false;
            }

            content.innerHTML = data.sText;
            return true;
        } catch (error) {
            if (error && error.name === 'AbortError') {
                return false;
            }
            return false;
        } finally {
            if (seq === requestSeq) {
                busy = false;
                controller = null;
            }
        }
    }

    async function selectTab(type) {
        if (!urls[type]) {
            return;
        }
        const previous = activeType;
        setActiveTab(type);
        closeDropdown();

        const ok = await loadStream(type, {manual: true});
        if (!ok && previous !== type && activeType === type) {
            setActiveTab(previous);
        }
    }

    function scheduleNext(delay) {
        if (!live) {
            return;
        }
        if (timerId) {
            window.clearTimeout(timerId);
        }
        timerId = window.setTimeout(tick, delay);
    }

    async function tick() {
        if (!document.hidden) {
            await loadStream(activeType, {manual: false});
        }
        scheduleNext(interval * 1000);
    }

    function init() {
        block = document.querySelector('.block-type-stream');
        if (!block) {
            return;
        }
        content = block.querySelector('.js-block-stream-content');
        if (!content) {
            return;
        }

        tabItems = Array.from(block.querySelectorAll('.js-block-stream-item'));
        updateButton = block.querySelector('.js-block-stream-update');

        const initialActive = block.querySelector('.js-block-stream-item.active');
        if (initialActive && initialActive.dataset.type) {
            activeType = initialActive.dataset.type;
        }

        initNavigation();
        setActiveTab(activeType);

        tabItems.forEach((item) => {
            item.addEventListener('click', (event) => {
                if (event && event.preventDefault) {
                    event.preventDefault();
                }
                selectTab(item.dataset.type);
            });
        });

        if (updateButton) {
            updateButton.addEventListener('click', (event) => {
                if (event && event.preventDefault) {
                    event.preventDefault();
                }
                pulseUpdateButton();
                loadStream(activeType, {manual: true});
            });
        }

        if (live) {
            scheduleNext(interval * 1000);
        }
    }

    window.ImaginariaBroadcast = Object.assign(window.ImaginariaBroadcast || {}, {
        refresh: function (type) {
            return loadStream(type || activeType, {manual: true});
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);
