(function (window, document) {
    'use strict';

    const config = window.ImaginariaEditor || {};
    const mode = config.mode || 'plain';
    const lang = config.lang || {};
    const form = document.getElementById('form-topic-add');
    const textarea = document.getElementById('topic_text');

    let mediumEditor = null;
    let openImageUpload = null;

    const syncEditors = () => {
        if (!textarea) {
            return;
        }
        if (mediumEditor && typeof mediumEditor.getContent === 'function') {
            textarea.value = mediumEditor.getContent(0);
        } else if (mode === 'tinymce' && window.tinyMCE) {
            const editor = window.tinyMCE.get('topic_text');
            if (editor) {
                textarea.value = editor.getContent();
            }
        }
    };

    const initMediumEditor = () => {
        if (mode !== 'medium' || !window.MediumEditor || !textarea) {
            return;
        }

        const elements = document.querySelectorAll('textarea.im-editor-textarea');
        if (!elements.length) {
            return;
        }

        mediumEditor = new window.MediumEditor(elements, {
            toolbar: {
                static: true,
                sticky: true,
                updateOnEmptySelection: true,
                buttons: [
                    'bold',
                    'italic',
                    'underline',
                    'strikethrough',
                    'h4',
                    'h5',
                    'h6',
                    'quote',
                    'unorderedlist',
                    'orderedlist',
                    'anchor',
                    'removeFormat'
                ]
            },
            paste: {
                forcePlainText: true,
                cleanPastedHTML: true
            },
            placeholder: {
                text: textarea.getAttribute('data-placeholder') || '',
                hideOnClick: true
            },
            imageDragging: false,
            targetBlank: false
        });

        mediumEditor.subscribe('editableInput', syncEditors);
    };

    const initMarkItUp = () => {
        if (mode !== 'markitup' || !textarea || !window.jQuery) {
            return;
        }

        const $ = window.jQuery;
        $('.im-editor-textarea').markItUp({
            onShiftEnter: { keepDefault: false, replaceWith: '<br />\n' },
            onCtrlEnter: { keepDefault: false, openWith: '\n<p>', closeWith: '</p>' },
            onTab: { keepDefault: false, replaceWith: '    ' },
            markupSet: [
                { name: 'H4', className: 'editor-h4', openWith: '<h4>', closeWith: '</h4>' },
                { name: 'H5', className: 'editor-h5', openWith: '<h5>', closeWith: '</h5>' },
                { name: 'H6', className: 'editor-h6', openWith: '<h6>', closeWith: '</h6>' },
                { separator: '---------------' },
                { name: lang.b || 'B', className: 'editor-bold', key: 'B', openWith: '(!(<strong>|!|<b>)!)', closeWith: '(!(</strong>|!|</b>)!)' },
                { name: lang.i || 'I', className: 'editor-italic', key: 'I', openWith: '(!(<em>|!|<i>)!)', closeWith: '(!(</em>|!|</i>)!)' },
                { name: lang.s || 'S', className: 'editor-stroke', key: 'S', openWith: '<s>', closeWith: '</s>' },
                { name: lang.u || 'U', className: 'editor-underline', key: 'U', openWith: '<u>', closeWith: '</u>' },
                {
                    name: lang.quote || 'Quote',
                    className: 'editor-quote',
                    key: 'Q',
                    replaceWith: function (markitup) {
                        if (markitup.selectionOuter) {
                            return '<blockquote>' + markitup.selectionOuter + '</blockquote>';
                        }
                        if (markitup.selection) {
                            return '<blockquote>' + markitup.selection + '</blockquote>';
                        }
                        return '<blockquote></blockquote>';
                    }
                },
                { name: lang.code || 'Code', className: 'editor-code', openWith: '<code>', closeWith: '</code>' },
                { separator: '---------------' },
                {
                    name: lang.ul || 'UL',
                    className: 'editor-ul',
                    openWith: '    <li>',
                    closeWith: '</li>',
                    multiline: true,
                    openBlockWith: '<ul>\n',
                    closeBlockWith: '\n</ul>'
                },
                {
                    name: lang.ol || 'OL',
                    className: 'editor-ol',
                    openWith: '    <li>',
                    closeWith: '</li>',
                    multiline: true,
                    openBlockWith: '<ol>\n',
                    closeBlockWith: '\n</ol>'
                },
                { name: lang.li || 'LI', className: 'editor-li', openWith: '<li>', closeWith: '</li>' },
                { separator: '---------------' },
                {
                    name: lang.image || 'Image',
                    className: 'editor-picture',
                    key: 'P',
                    beforeInsert: function () {
                        if (openImageUpload) {
                            openImageUpload();
                        }
                    }
                },
                {
                    name: lang.video || 'Video',
                    className: 'editor-video',
                    replaceWith: '<video>[![' + (lang.videoPrompt || 'URL') + ':!:http://]!]</video>'
                },
                {
                    name: lang.url || 'Link',
                    className: 'editor-link',
                    key: 'L',
                    openWith: '<a href="[![' + (lang.urlPrompt || 'URL') + ':!:http://]!]"(!( title="[![Title]!]")!)>',
                    closeWith: '</a>',
                    placeHolder: 'Your text to link...'
                },
                {
                    name: lang.user || 'User',
                    className: 'editor-user',
                    replaceWith: '<ls user="[![' + (lang.userPrompt || 'User') + ']!]" />'
                },
                { separator: '---------------' },
                {
                    name: lang.clear || 'Clear',
                    className: 'editor-clean',
                    replaceWith: function (markitup) {
                        return markitup.selection.replace(/<(.*?)>/g, '');
                    }
                },
                {
                    name: lang.cut || 'Cut',
                    className: 'editor-cut',
                    replaceWith: function (markitup) {
                        if (markitup.selection) {
                            return '<cut name="' + markitup.selection + '">';
                        }
                        return '<cut>';
                    }
                }
            ]
        });
    };

    const initTinyMce = () => {
        if (mode !== 'tinymce' || !window.tinyMCE || !window.tinyMCE.init || !textarea) {
            return;
        }

        window.tinyMCE.init({
            mode: 'specific_textareas',
            editor_selector: 'im-editor-textarea',
            theme: 'advanced',
            content_css: config.contentCss,
            theme_advanced_toolbar_location: 'top',
            theme_advanced_toolbar_align: 'left',
            theme_advanced_buttons1: 'bold,italic,underline,strikethrough,|,bullist,numlist,|,link,unlink,|,formatselect,removeformat',
            theme_advanced_buttons2: '',
            theme_advanced_buttons3: '',
            theme_advanced_statusbar_location: 'none',
            plugins: 'autoresize',
            force_br_newlines: true,
            forced_root_block: '',
            force_p_newlines: false,
            convert_urls: false,
            inline_styles: false,
            setup: function (editor) {
                editor.onChange.add(function (ed) {
                    textarea.value = ed.getContent();
                });
            }
        });
    };

    const parsePreviewResponse = (raw) => {
        const trimmed = String(raw || '').trim();
        let payload = trimmed;

        if (/^<textarea\b/i.test(trimmed)) {
            const holder = document.createElement('textarea');
            holder.innerHTML = trimmed
                .replace(/^<textarea[^>]*>/i, '')
                .replace(/<\/textarea>$/i, '');
            payload = holder.value;
        }

        return JSON.parse(payload);
    };

    const escapeHtmlAttr = (value) => String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    const insertHtml = (html) => {
        if (mode === 'markitup' && window.jQuery && typeof window.jQuery.markItUp === 'function') {
            window.jQuery.markItUp({ replaceWith: html });
            return true;
        }
        if (mediumEditor && typeof mediumEditor.pasteHTML === 'function') {
            mediumEditor.pasteHTML(html);
            return true;
        }
        return false;
    };

    const buildImageHtml = (url, align, title) => {
        let html = '<img src="' + escapeHtmlAttr(url) + '"';
        if (title) {
            html += ' title="' + escapeHtmlAttr(title) + '" alt="' + escapeHtmlAttr(title) + '"';
        } else {
            html += ' alt=""';
        }
        if (align === 'center') {
            html += ' class="image-center"';
        } else if (align === 'left' || align === 'right') {
            html += ' align="' + align + '"';
        }
        return html + ' />';
    };

    const initImageUpload = () => {
        const modal = document.getElementById('window_upload_img');
        if (!modal) {
            return;
        }

        const errorBox = document.getElementById('image-upload-error');
        const tabs = modal.querySelectorAll('[data-image-tab]');
        const panels = modal.querySelectorAll('[data-image-panel]');
        const pcForm = document.getElementById('image-upload-pc');
        const linkForm = document.getElementById('image-upload-link');

        const clearError = () => {
            if (errorBox) {
                errorBox.hidden = true;
                errorBox.textContent = '';
            }
        };

        const showError = (message) => {
            if (!errorBox) {
                return;
            }
            errorBox.textContent = message || 'Ошибка загрузки изображения';
            errorBox.hidden = false;
        };

        const switchTab = (name) => {
            tabs.forEach((tab) => {
                tab.classList.toggle('is-active', tab.dataset.imageTab === name);
            });
            panels.forEach((panel) => {
                panel.hidden = panel.dataset.imagePanel !== name;
            });
        };

        const close = () => {
            modal.hidden = true;
            clearError();
        };

        openImageUpload = () => {
            modal.hidden = false;
            clearError();
            switchTab('pc');
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                clearError();
                switchTab(tab.dataset.imageTab);
            });
        });

        modal.querySelectorAll('[data-image-close]').forEach((button) => {
            button.addEventListener('click', close);
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                close();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.hidden) {
                close();
            }
        });

        const uploadForm = async (formEl) => {
            if (!formEl) {
                return;
            }
            clearError();
            const data = new FormData(formEl);
            data.append('security_ls_key', config.securityKey || '');

            try {
                const response = await window.fetch(config.uploadUrl || '/ajax/upload/image/', {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const raw = await response.text();
                const result = parsePreviewResponse(raw);
                if (!result || result.bStateError) {
                    const title = result && result.sMsgTitle ? result.sMsgTitle + ': ' : '';
                    showError(title + ((result && result.sMsg) || 'Ошибка загрузки изображения'));
                    return;
                }
                if (result.sText) {
                    insertHtml(result.sText);
                    formEl.reset();
                    close();
                }
            } catch (error) {
                showError('Не удалось загрузить изображение');
            }
        };

        if (pcForm) {
            pcForm.addEventListener('submit', (event) => {
                event.preventDefault();
                uploadForm(pcForm);
            });
        }

        if (linkForm) {
            linkForm.addEventListener('submit', (event) => {
                event.preventDefault();
                uploadForm(linkForm);
            });
        }

        const insertUrlButton = document.getElementById('image-insert-url');
        if (insertUrlButton && linkForm) {
            insertUrlButton.addEventListener('click', () => {
                const urlInput = document.getElementById('img_url');
                const alignInput = document.getElementById('form-image-url-align');
                const titleInput = document.getElementById('form-image-url-title');
                const url = urlInput ? urlInput.value.trim() : '';
                if (!url || url === 'http://' || url === 'https://') {
                    showError(lang.imagePrompt || 'Укажите ссылку на изображение');
                    return;
                }
                insertHtml(buildImageHtml(
                    url,
                    alignInput ? alignInput.value : '',
                    titleInput ? titleInput.value.trim() : ''
                ));
                linkForm.reset();
                close();
            });
        }
    };

    const initPreview = () => {
        const previewButton = document.getElementById('editor-preview-btn');
        const previewClose = document.getElementById('editor-preview-close');
        const previewPanel = document.getElementById('text_preview_panel');
        const preview = document.getElementById('text_preview');

        if (!previewButton || !previewPanel || !preview || !form) {
            return;
        }

        const showError = (message) => {
            preview.innerHTML = '';
            const box = document.createElement('div');
            box.className = 'im-editor-message im-editor-message-error';
            box.textContent = message || 'Ошибка предпросмотра';
            preview.appendChild(box);
            previewPanel.hidden = false;
        };

        previewButton.addEventListener('click', async () => {
            syncEditors();
            previewButton.disabled = true;

            try {
                const response = await window.fetch(config.previewUrl || '/ajax/preview/topic/', {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const raw = await response.text();
                const data = parsePreviewResponse(raw);

                if (!data || data.bStateError) {
                    const title = data && data.sMsgTitle ? data.sMsgTitle + ': ' : '';
                    showError(title + ((data && data.sMsg) || 'Ошибка предпросмотра'));
                    return;
                }

                preview.innerHTML = data.sText || '';
                previewPanel.hidden = false;
                previewPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (error) {
                showError('Не удалось получить предпросмотр');
            } finally {
                previewButton.disabled = false;
            }
        });

        if (previewClose) {
            previewClose.addEventListener('click', () => {
                previewPanel.hidden = true;
            });
        }
    };

    const initTagAutocomplete = () => {
        const input = document.getElementById('topic_tags');
        const suggest = document.getElementById('topic_tags_suggest');
        if (!input || !suggest || !config.tagsUrl) {
            return;
        }

        let timerId = null;
        let requestSeq = 0;
        let controller = null;
        let items = [];
        let activeIndex = -1;

        const getLastTerm = () => {
            const parts = input.value.split(',');
            return parts[parts.length - 1].trim();
        };

        const hide = () => {
            suggest.hidden = true;
            suggest.innerHTML = '';
            items = [];
            activeIndex = -1;
        };

        const selectTag = (tag) => {
            const parts = input.value.split(',');
            parts.pop();
            parts.push(' ' + tag);
            let value = parts.join(',').replace(/^\s+/, '').trim();
            if (value !== '') {
                value += ', ';
            }
            input.value = value;
            input.focus();
            hide();
        };

        const render = (list) => {
            items = list;
            activeIndex = -1;
            suggest.innerHTML = '';

            if (!items.length) {
                hide();
                return;
            }

            items.forEach((tag, index) => {
                const li = document.createElement('li');
                li.className = 'im-editor-tags-suggest-item';
                li.textContent = tag;
                li.addEventListener('mousedown', (event) => {
                    event.preventDefault();
                    selectTag(tag);
                });
                li.addEventListener('mouseenter', () => {
                    activeIndex = index;
                    updateActive();
                });
                suggest.appendChild(li);
            });

            suggest.hidden = false;
        };

        const updateActive = () => {
            Array.prototype.forEach.call(suggest.children, (item, index) => {
                item.classList.toggle('is-active', index === activeIndex);
            });
        };

        const load = async () => {
            const term = getLastTerm();
            hide();

            if (term.length < 2) {
                return;
            }

            if (controller) {
                controller.abort();
            }
            controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const seq = ++requestSeq;

            try {
                const body = new URLSearchParams();
                body.set('security_ls_key', config.securityKey || '');
                body.set('value', term);

                const response = await window.fetch(config.tagsUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: body.toString(),
                    signal: controller ? controller.signal : undefined
                });

                if (!response.ok) {
                    return;
                }
                const data = await response.json();
                if (seq !== requestSeq) {
                    return;
                }
                if (data && data.bStateError) {
                    hide();
                    return;
                }
                render((data && data.aItems) || []);
            } catch (error) {
                if (error && error.name !== 'AbortError') {
                    hide();
                }
            }
        };

        input.addEventListener('input', () => {
            window.clearTimeout(timerId);
            timerId = window.setTimeout(load, 200);
        });

        input.addEventListener('keydown', (event) => {
            if (suggest.hidden || !items.length) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = Math.min(activeIndex + 1, items.length - 1);
                updateActive();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, -1);
                updateActive();
            } else if (event.key === 'Enter' && activeIndex >= 0) {
                event.preventDefault();
                selectTag(items[activeIndex]);
            } else if (event.key === 'Escape') {
                hide();
            }
        });

        input.addEventListener('blur', () => {
            window.setTimeout(hide, 150);
        });
    };

    const initSearchToggle = () => {
        const showButton = document.getElementById('editor-search-show');
        const form = document.getElementById('editor-search-form');
        const input = document.getElementById('editor-search-input');
        if (!showButton || !form || !input) {
            return;
        }

        const hide = () => {
            form.hidden = true;
            showButton.hidden = false;
        };

        showButton.addEventListener('click', (event) => {
            event.stopPropagation();
            showButton.hidden = true;
            form.hidden = false;
            input.focus();
        });

        form.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        document.addEventListener('click', (event) => {
            if (form.hidden) {
                return;
            }
            if (!form.contains(event.target) && input.value.trim() === '') {
                hide();
            }
        });
    };

    const initQuestionAnswers = () => {
        const list = document.getElementById('question_list');
        const addButton = document.getElementById('question-add-answer');
        if (!list) {
            return;
        }

        const createRemoveButton = () => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'im-editor-icon-btn js-remove-answer';
            button.title = 'Удалить';
            button.textContent = '×';
            return button;
        };

        if (addButton) {
            addButton.addEventListener('click', () => {
                const item = document.createElement('li');
                const input = document.createElement('input');
                input.type = 'text';
                input.name = 'answer[]';
                input.className = 'im-editor-input';
                item.appendChild(input);
                item.appendChild(createRemoveButton());
                list.appendChild(item);
                input.focus();
            });
        }

        list.addEventListener('click', (event) => {
            const button = event.target.closest ? event.target.closest('.js-remove-answer') : null;
            if (!button) {
                return;
            }
            const item = button.closest('li');
            if (item && list.children.length > 2) {
                item.remove();
            }
        });
    };

    if (form) {
        form.addEventListener('submit', () => {
            syncEditors();
        });
    }

    document.addEventListener('submit', (event) => {
        const submitForm = event.target;
        if (submitForm && submitForm.dataset && submitForm.dataset.confirm) {
            if (!window.confirm(submitForm.dataset.confirm)) {
                event.preventDefault();
            }
        }
    }, true);

    initImageUpload();
    initMediumEditor();
    initMarkItUp();
    initTinyMce();
    initPreview();
    initTagAutocomplete();
    initSearchToggle();
    initQuestionAnswers();
})(window, document);
