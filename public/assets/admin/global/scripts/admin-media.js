/**
 * Admin media helpers — Laravel File Manager + Metronic CKEditor Classic.
 * Loaded once from layouts/admin (via admin.partials.media-assets).
 */
(function (window, $) {
    'use strict';

    var AdminMedia = window.AdminMedia || {};
    window.AdminMedia = AdminMedia;

    AdminMedia.lfmPrefix = AdminMedia.lfmPrefix || (window.location.origin + '/admin/file_manager');
    AdminMedia.ckUploadUrl = AdminMedia.ckUploadUrl || null;
    AdminMedia.blankImage = AdminMedia.blankImage || '';
    AdminMedia._editors = AdminMedia._editors || [];

    function syncPreview(previewId, url) {
        var $img = $('#' + previewId);
        var wrapId = $img.data('wrap');
        var $wrap = wrapId ? $('#' + wrapId) : $();

        if (url) {
            $img.attr('src', url);
            if ($wrap.length) {
                $wrap.css('background-image', "url('" + url + "')");
                $wrap.closest('.image-input').removeClass('image-input-empty');
            }
        } else {
            $img.attr('src', '');
            if ($wrap.length) {
                $wrap.css('background-image', AdminMedia.blankImage ? "url('" + AdminMedia.blankImage + "')" : 'none');
                $wrap.closest('.image-input').addClass('image-input-empty');
            }
        }
    }

    AdminMedia.initFileManagers = function () {
        if (!$.fn.filemanager) {
            console.warn('AdminMedia: lfm.js is not loaded');
            return;
        }

        // Patch BEFORE binding — stock lfm.js overwrites SetUrl on every click
        if (!$.fn.filemanager._alwattanPatched) {
            var originalFilemanager = $.fn.filemanager;
            $.fn.filemanager = function (type, options) {
                type = type || 'image';
                return this.each(function () {
                    var $btn = $(this);
                    $btn.off('click.alwattanLfm').on('click.alwattanLfm', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        var route_prefix = (options && options.prefix) ? options.prefix : AdminMedia.lfmPrefix;
                        var inputId = $btn.data('input');
                        var previewId = $btn.data('preview');
                        localStorage.setItem('target_input', inputId || '');
                        localStorage.setItem('target_preview', previewId || '');
                        window.open(route_prefix + '?type=' + type, 'FileManager', 'width=1000,height=700');

                        window.SetUrl = function (urlOrItems, file_path) {
                            // LFM v2.10+: SetUrl([{url, name, ...}]) ; older: SetUrl(url, file_path)
                            var url = '';
                            var path = '';
                            if (Object.prototype.toString.call(urlOrItems) === '[object Array]') {
                                var item = urlOrItems[0];
                                if (!item) {
                                    return;
                                }
                                url = item.url || item.thumb_url || '';
                                path = url || '';
                            } else {
                                url = urlOrItems || '';
                                path = file_path || url || '';
                            }

                            // Store public-relative path (uploads/...)
                            if (path.indexOf('http://') === 0 || path.indexOf('https://') === 0) {
                                try {
                                    path = new URL(path).pathname.replace(/^\/+/, '');
                                } catch (err) {
                                    path = String(path).replace(/^https?:\/\/[^/]+\//i, '');
                                }
                            }
                            path = String(path).replace(/^\/+/, '');
                            if (path && path.indexOf('uploads/') !== 0) {
                                if (/^(photos|files|digital_media)\//.test(path)) {
                                    path = 'uploads/' + path;
                                }
                            }
                            if (inputId) {
                                $('#' + inputId).val(path).trigger('change');
                            }
                            if (previewId) {
                                var previewUrl = url || '';
                                if (!previewUrl || previewUrl === file_path) {
                                    previewUrl = (path.indexOf('http') === 0)
                                        ? path
                                        : (window.location.origin + '/' + path);
                                } else if (previewUrl.indexOf('http://localhost/') === 0) {
                                    // APP_URL may be localhost while admin runs on 127.0.0.1:8000
                                    previewUrl = window.location.origin + previewUrl.replace(/^https?:\/\/localhost(?::\d+)?/i, '');
                                }
                                $('#' + previewId).attr('src', previewUrl).trigger('change');
                                syncPreview(previewId, previewUrl);
                            }
                        };
                        return false;
                    });
                });
            };
            $.fn.filemanager._alwattanPatched = true;
            $.fn.filemanager._original = originalFilemanager;
        }

        var prefix = AdminMedia.lfmPrefix;

        $('[data-lfm-open], [id$="_lfm"], #lfm').each(function () {
            var $el = $(this);
            if ($el.data('lfm-bound')) {
                return;
            }
            $el.data('lfm-bound', 1);
            var type = $el.data('lfm-type') || $el.closest('[data-lfm-type]').data('lfm-type') || 'image';
            $el.filemanager(type, { prefix: prefix });
        });

        $(document).off('change.adminLfmPreview', '.admin-lfm-preview-img')
            .on('change.adminLfmPreview', '.admin-lfm-preview-img', function () {
                syncPreview(this.id, $(this).attr('src'));
            });

        // image-upload partial with 'lfm' => true: a device upload and a file-manager pick are
        // mutually exclusive, so choosing one clears the other (the server prefers the file).
        $(document).off('change.adminLfmPath', '[data-lfm-file-input]')
            .on('change.adminLfmPath', '[data-lfm-file-input]', function () {
                var $path = $(this);
                var value = $.trim($path.val() || '');
                var $label = $('#' + this.id + '_label');
                if (value) {
                    $('#' + $path.data('lfm-file-input')).val('');
                    $('#' + $path.data('lfm-remove-input')).val('0');
                    $label.text('من مدير الملفات: ' + value.split('/').pop()).removeClass('d-none');
                } else {
                    $label.text('').addClass('d-none');
                }
            });

        // values restored by old() after a validation error: show their labels again
        $('[data-lfm-file-input]').filter(function () { return !!this.value; }).trigger('change');

        $(document).off('change.adminLfmDevice', '.admin-image-upload input[type="file"]')
            .on('change.adminLfmDevice', '.admin-image-upload input[type="file"]', function () {
                if (this.files && this.files.length) {
                    $('[data-lfm-file-input="' + this.id + '"]').val('').trigger('change');
                }
            });

        $(document).off('click.adminLfmReset', '.admin-image-upload [data-kt-image-input-action="remove"], .admin-image-upload [data-kt-image-input-action="cancel"]')
            .on('click.adminLfmReset', '.admin-image-upload [data-kt-image-input-action="remove"], .admin-image-upload [data-kt-image-input-action="cancel"]', function () {
                $(this).closest('.admin-image-upload').find('[data-lfm-file-input]').val('').trigger('change');
            });

        $(document).off('click.adminLfmClear', '.admin-image-picker-clear')
            .on('click.adminLfmClear', '.admin-image-picker-clear', function (e) {
                e.preventDefault();
                e.stopPropagation();
                var inputId = $(this).data('input');
                var previewId = $(this).data('preview');
                if (inputId) {
                    $('#' + inputId).val('').trigger('change');
                }
                if (previewId) {
                    syncPreview(previewId, '');
                }
            });
    };

    AdminMedia.editorConfig = function (lang) {
        lang = lang || 'ar';
        var isRtl = (lang === 'ar' || lang === 'fa' || lang === 'he' || lang === 'ur');

        // ملاحظة: توليفة العناصر هون مقيّدة بما هو موجود فعلاً داخل bundle الـCKEditor
        // المخصص لميترونيك (ckeditor-classic.bundle.js). عناصر غير مبنية بالحزمة
        // (مثل alignment / underline / fontSize / fontColor) بترمي خطأ عند create()
        // فيسقط الكود للتهيئة الاحتياطية المصغّرة (انظر createEditor أدناه) وتختفي
        // كل الأزرار الإضافية بصمت — كانت هاي بالضبط سبب عدم ظهور مزايا المحرر.
        var config = {
            language: lang,
            toolbar: {
                items: [
                    'heading', '|',
                    'bold', 'italic', 'strikethrough', 'highlight', '|',
                    'bulletedList', 'numberedList', 'todoList', '|',
                    'outdent', 'indent', '|',
                    'link', 'uploadImage', 'insertTable', 'blockQuote', 'horizontalLine', 'code', 'codeBlock', '|',
                    'undo', 'redo'
                ],
                shouldNotGroupWhenFull: true
            },
            image: {
                toolbar: [
                    'imageStyle:inline', 'imageStyle:block', 'imageStyle:side', '|',
                    'toggleImageCaption', 'imageTextAlternative'
                ]
            },
            table: {
                contentToolbar: ['tableColumn', 'tableRow', 'mergeTableCells']
            }
        };

        if (AdminMedia.ckUploadUrl) {
            config.ckfinder = { uploadUrl: AdminMedia.ckUploadUrl };
        }

        config._adminDir = isRtl ? 'rtl' : 'ltr';
        config._adminLang = lang;
        return config;
    };

    AdminMedia.applyDirection = function (editor, dir, lang) {
        dir = dir || 'rtl';
        lang = lang || 'ar';

        editor.editing.view.change(function (writer) {
            var root = editor.editing.view.document.getRoot();
            writer.setAttribute('dir', dir, root);
            writer.setAttribute('lang', lang, root);
        });

        var editable = editor.ui.view.editable.element;
        if (editable) {
            editable.setAttribute('dir', dir);
            editable.setAttribute('lang', lang);
            editable.style.direction = dir;
            editable.style.textAlign = dir === 'rtl' ? 'right' : 'left';
        }

        AdminMedia._injectDirectionButtons(editor);
    };

    AdminMedia._injectDirectionButtons = function (editor) {
        var toolbarEl = editor.ui.view.toolbar && editor.ui.view.toolbar.element;
        if (!toolbarEl || toolbarEl.querySelector('.admin-dir-btns')) {
            return;
        }

        var group = document.createElement('div');
        group.className = 'admin-dir-btns';
        group.setAttribute('role', 'group');
        group.style.cssText = 'display:inline-flex;gap:4px;margin-inline-start:8px;align-items:center;';

        function makeDirBtn(text, dir) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-light-primary';
            btn.textContent = text;
            btn.title = dir === 'rtl' ? 'اتجاه النص RTL' : 'Text direction LTR';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                AdminMedia.setSelectionDirection(editor, dir);
            });
            return btn;
        }

        group.appendChild(makeDirBtn('RTL', 'rtl'));
        group.appendChild(makeDirBtn('LTR', 'ltr'));
        toolbarEl.appendChild(group);
    };

    AdminMedia.setSelectionDirection = function (editor, dir) {
        var editable = editor.ui.view.editable.element;
        if (!editable) {
            return;
        }

        var sel = window.getSelection();
        var target = null;

        if (sel && sel.rangeCount && editable.contains(sel.anchorNode)) {
            var node = sel.anchorNode;
            if (node.nodeType === 3) {
                node = node.parentNode;
            }
            while (node && node !== editable) {
                var tag = (node.nodeName || '').toUpperCase();
                if (['P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'LI', 'BLOCKQUOTE', 'DIV', 'TD', 'TH'].indexOf(tag) !== -1) {
                    target = node;
                    break;
                }
                node = node.parentNode;
            }
        }

        if (!target) {
            target = editable;
        }

        target.setAttribute('dir', dir);
        target.style.direction = dir;
        target.style.textAlign = dir === 'rtl' ? 'right' : 'left';

        // Keep model in sync so HTML output retains dir
        try {
            editor.model.change(function () {
                editor.updateSourceElement();
            });
        } catch (err) { /* ignore */ }

        // Prefer alignment command when available for better persistence
        try {
            if (editor.commands.get('alignment')) {
                editor.execute('alignment', { value: dir === 'rtl' ? 'right' : 'left' });
            }
        } catch (err2) { /* ignore */ }
    };

    AdminMedia.createEditor = function (target, lang) {
        if (typeof ClassicEditor === 'undefined') {
            console.error('AdminMedia: ClassicEditor is not loaded');
            return Promise.reject(new Error('ClassicEditor missing'));
        }

        var el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) {
            return Promise.resolve(null);
        }

        if (el.getAttribute('data-ck-ready') === '1') {
            return Promise.resolve(null);
        }
        el.setAttribute('data-ck-ready', '1');

        var config = AdminMedia.editorConfig(lang || el.getAttribute('data-lang') || 'ar');

        return ClassicEditor.create(el, config).then(function (editor) {
            AdminMedia.applyDirection(editor, config._adminDir, config._adminLang);
            AdminMedia._editors.push(editor);

            var form = el.closest('form');
            if (form && !form.getAttribute('data-ck-sync')) {
                form.setAttribute('data-ck-sync', '1');
                form.addEventListener('submit', function () {
                    AdminMedia._editors.forEach(function (ed) {
                        try { ed.updateSourceElement(); } catch (e) { /* ignore */ }
                    });
                });
            }

            return editor;
        }).catch(function (err) {
            el.removeAttribute('data-ck-ready');
            // Retry with minimal config if toolbar items are unsupported by this build
            return ClassicEditor.create(el, {
                language: config._adminLang,
                ckfinder: AdminMedia.ckUploadUrl ? { uploadUrl: AdminMedia.ckUploadUrl } : undefined
            }).then(function (editor) {
                el.setAttribute('data-ck-ready', '1');
                AdminMedia.applyDirection(editor, config._adminDir, config._adminLang);
                AdminMedia._editors.push(editor);
                return editor;
            }).catch(function (err2) {
                console.error(err2);
                throw err2;
            });
        });
    };

    AdminMedia.initEditors = function () {
        var nodes = document.querySelectorAll('textarea.ckeditor, textarea[data-ckeditor]');
        nodes.forEach(function (node) {
            var lang = node.getAttribute('data-lang') || 'ar';
            if (/^en[_-]/i.test(node.id) || /_en$/i.test(node.id) || node.id.indexOf('en_') === 0) {
                lang = 'en';
            } else if (/^ar[_-]/i.test(node.id) || /_ar$/i.test(node.id) || node.id.indexOf('ar_') === 0) {
                lang = 'ar';
            }
            AdminMedia.createEditor(node, lang);
        });
    };

    AdminMedia.init = function () {
        AdminMedia.initFileManagers();
        AdminMedia.initEditors();
    };

    $(function () {
        AdminMedia.init();
    });
})(window, window.jQuery);
