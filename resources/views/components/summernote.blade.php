@props([
    'model',
    'placeholder' => 'Escribe aquí...',
    'height' => 150,
    'id' => 'sn_' . uniqid(),
])

<div
    wire:ignore
    x-data="{
        syncTimer: null,
        initSummernote() {
            const self = this;
            const tryInit = () => {
                if (typeof window.jQuery === 'undefined' || typeof jQuery.fn.summernote === 'undefined') {
                    setTimeout(tryInit, 120);
                    return;
                }
                const $el = jQuery(this.$refs.editor);
                if ($el.next('.note-editor').length) {
                    return;
                }
                const initialContent = $wire.get('{{ $model }}') || '';

                // Botón personalizado para centrar imágenes con 1 clic en el popover de imagen
                const floatCenterButton = function (context) {
                    const ui = jQuery.summernote.ui;
                    const button = ui.button({
                        contents: '↔ Centrar',
                        tooltip: 'Centrar imagen',
                        click: function () {
                            const $img = jQuery(context.invoke('restoreTarget'));
                            if ($img && $img.length) {
                                $img.css({
                                    'float': 'none',
                                    'display': 'block',
                                    'margin-left': 'auto',
                                    'margin-right': 'auto'
                                }).attr('data-align', 'center');
                                context.invoke('editor.afterCommand');
                                $wire.set('{{ $model }}', $el.summernote('code'), false);
                            }
                        }
                    });
                    return button.render();
                };

                $el.summernote({
                    lang: @js(app()->getLocale() === 'es' ? 'es-ES' : 'en-US'),
                    placeholder: @js(__($placeholder)),
                    height: {{ (int) $height }},
                    tabsize: 2,
                    toolbar: [
                        ['style', ['style']],
                        ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                        ['fontsize', ['fontsize']],
                        ['color', ['forecolor', 'backcolor']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['table', ['table']],
                        ['insert', ['link', 'picture', 'hr']],
                        ['view', ['fullscreen', 'codeview', 'help']]
                    ],
                    buttons: {
                        floatCenter: floatCenterButton
                    },
                    popover: {
                        image: [
                            ['image', ['resizeFull', 'resizeHalf', 'resizeQuarter', 'resizeNone']],
                            ['float', ['floatLeft', 'floatCenter', 'floatRight', 'floatNone']],
                            ['remove', ['removeMedia']]
                        ],
                        link: [['link', ['linkDialogShow', 'unlink']]],
                        table: [
                            ['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']],
                            ['delete', ['deleteRow', 'deleteCol', 'deleteTable']]
                        ]
                    },
                    callbacks: {
                        onInit: function() {
                            $el.summernote('code', initialContent);
                        },
                        onChange: function(contents) {
                            clearTimeout(self.syncTimer);
                            self.syncTimer = setTimeout(() => {
                                $wire.set('{{ $model }}', contents, false);
                            }, 250);
                        },
                        onBlur: function() {
                            clearTimeout(self.syncTimer);
                            $wire.set('{{ $model }}', $el.summernote('code'), false);
                        },
                        onImageUpload: function(files) {
                            for (let i = 0; i < files.length; i++) {
                                const file = files[i];
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    // Preservar animación de GIFs (NO pasar por <canvas>)
                                    if (file.type === 'image/gif' || /\.gif$/i.test(file.name)) {
                                        const gifNode = document.createElement('img');
                                        gifNode.src = e.target.result;
                                        gifNode.style.maxWidth = '100%';
                                        gifNode.style.height = 'auto';
                                        $el.summernote('insertNode', gifNode);
                                        $wire.set('{{ $model }}', $el.summernote('code'), false);
                                        return;
                                    }

                                    // Comprimir imágenes estáticas (PNG/JPG/WebP) para que no pesen megabytes
                                    const img = new Image();
                                    img.onload = function() {
                                        const maxW = 1100;
                                        let w = img.width;
                                        let h = img.height;
                                        if (w > maxW) {
                                            h = Math.round((h * maxW) / w);
                                            w = maxW;
                                        }
                                        const canvas = document.createElement('canvas');
                                        canvas.width = w;
                                        canvas.height = h;
                                        const ctx = canvas.getContext('2d');
                                        ctx.drawImage(img, 0, 0, w, h);
                                        const dataUrl = file.type === 'image/png'
                                            ? canvas.toDataURL('image/webp', 0.85)
                                            : canvas.toDataURL('image/jpeg', 0.85);
                                        const imgNode = document.createElement('img');
                                        imgNode.src = dataUrl;
                                        imgNode.style.maxWidth = '100%';
                                        $el.summernote('insertNode', imgNode);
                                        $wire.set('{{ $model }}', $el.summernote('code'), false);
                                    };
                                    img.src = e.target.result;
                                };
                                reader.readAsDataURL(file);
                            }
                        }
                    }
                });

                window.addEventListener('summernote-reset', () => {
                    $el.summernote('code', '');
                });
                window.addEventListener('summernote-set', (ev) => {
                    if (ev.detail && ev.detail.model === '{{ $model }}') {
                        $el.summernote('code', ev.detail.content || '');
                    }
                });
                window.addEventListener('summernote-append', (ev) => {
                    if (!ev.detail || !ev.detail.snippet) return;
                    if (ev.detail.model && ev.detail.model !== '{{ $model }}') return;
                    const currentHtml = $el.summernote('code') || '';
                    const nextHtml = currentHtml + ev.detail.snippet;
                    $el.summernote('code', nextHtml);
                    $wire.set('{{ $model }}', $el.summernote('code'), false);
                });
            };
            tryInit();
        }
    }"
    x-init="initSummernote()"
    class="w-full"
>
    <textarea x-ref="editor" id="{{ $id }}" class="hidden"></textarea>
</div>
