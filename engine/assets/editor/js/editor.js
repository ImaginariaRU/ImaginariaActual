(function (window, document) {
    'use strict';

    const config = window.ImaginariaEditor || {};
    const mode = config.mode || 'plain';
    const form = document.getElementById('form-topic-add');
    const textarea = document.getElementById('topic_text');

    let mediumEditor = null;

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
                { name: 'B', className: 'editor-bold', key: 'B', openWith: '(!(<strong>|!|<b>)!)', closeWith: '(!(</strong>|!|</b>)!)' },
                { name: 'I', className: 'editor-italic', key: 'I', openWith: '(!(<em>|!|<i>)!)', closeWith: '(!(</em>|!|</i>)!)' },
                { name: 'S', className: 'editor-stroke', key: 'S', openWith: '<s>', closeWith: '</s>' },
                { name: 'U', className: 'editor-underline', key: 'U', openWith: '<u>', closeWith: '</u>' },
                {
                    name: 'Quote',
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
                { name: 'Code', className: 'editor-code', openWith: '<code>', closeWith: '</code>' },
                { separator: '---------------' },
                {
                    name: 'UL',
                    className: 'editor-ul',
                    openWith: '    <li>',
                    closeWith: '</li>',
                    multiline: true,
                    openBlockWith: '<ul>\n',
                    closeBlockWith: '\n</ul>'
                },
                {
                    name: 'OL',
                    className: 'editor-ol',
                    openWith: '    <li>',
                    closeWith: '</li>',
                    multiline: true,
                    openBlockWith: '<ol>\n',
                    closeBlockWith: '\n</ol>'
                },
                { separator: '---------------' },
                {
                    name: 'Link',
                    className: 'editor-link',
                    key: 'L',
                    openWith: '<a href="[![' + 'http://' + ']!]"(!( title="[![Title]!]")!)>',
                    closeWith: '</a>',
                    placeHolder: 'http://'
                },
                { separator: '---------------' },
                {
                    name: 'Clear',
                    className: 'editor-clean',
                    replaceWith: function (markitup) {
                        return markitup.selection.replace(/<(.*?)>/g, '');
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

    initMediumEditor();
    initMarkItUp();
    initTinyMce();
    initPreview();
    initQuestionAnswers();
})(window, document);
