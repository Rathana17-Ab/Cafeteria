@props([
    'name' => 'image',
    'label' => 'Image',
    'currentUrl' => null,
    'hint' => 'PNG, JPG, WebP or GIF up to 5MB',
    'previewCallback' => null,
    'compact' => false,
])

@php
    $uid = 'img-up-' . \Illuminate\Support\Str::random(8);
    $hasCurrent = filled($currentUrl);
@endphp

<div class="cafe-upload-field" data-image-upload-root="{{ $uid }}">
    <label for="{{ $uid }}" class="block text-xs font-semibold uppercase tracking-wider mb-1.5" style="color: var(--color-muted)">
        {{ $label }} <span class="font-normal lowercase">(optional)</span>
    </label>

    <input
        type="file"
        id="{{ $uid }}"
        name="{{ $name }}"
        accept="image/jpeg,image/png,image/webp,image/gif"
        class="sr-only"
        data-upload-input
    >
    <input type="hidden" name="remove_image" value="0" data-upload-remove-flag>

    <div
        class="cafe-upload-zone {{ $compact ? 'is-compact' : '' }}"
        data-upload-zone
        role="button"
        tabindex="0"
        aria-label="Choose {{ strtolower($label) }} from your computer"
    >
        <div class="cafe-upload-preview-wrap {{ $hasCurrent ? '' : 'hidden' }}" data-upload-preview-wrap>
            <img src="{{ $currentUrl ?? '' }}" alt="Selected preview" class="cafe-upload-thumb" data-upload-thumb>
        </div>

        <div class="cafe-upload-empty-icon {{ $hasCurrent ? 'hidden' : '' }}" data-upload-empty-icon aria-hidden="true">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
            </svg>
        </div>

        <div class="cafe-upload-meta min-w-0 flex-1">
            <p class="cafe-upload-title truncate" data-upload-title>
                {{ $hasCurrent ? 'Current image uploaded' : 'Click to choose an image or drag & drop' }}
            </p>
            <p class="cafe-upload-hint truncate" data-upload-hint>
                {{ $hint }}
            </p>
        </div>

        <div class="cafe-upload-actions shrink-0">
            <span class="cafe-upload-browse-btn" data-upload-browse>
                {{ $hasCurrent ? 'Change' : 'Browse' }}
            </span>
            <button
                type="button"
                class="cafe-upload-clear-btn {{ $hasCurrent ? '' : 'hidden' }}"
                data-upload-clear
                title="Remove image"
                aria-label="Remove image"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </div>

    @error($name)
        <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
    @enderror

    <script>
        (function () {
            const root = document.querySelector('[data-image-upload-root="{{ $uid }}"]');
            if (!root || root.dataset.bound === '1') return;
            root.dataset.bound = '1';

            const input = root.querySelector('[data-upload-input]');
            const zone = root.querySelector('[data-upload-zone]');
            const previewWrap = root.querySelector('[data-upload-preview-wrap]');
            const thumb = root.querySelector('[data-upload-thumb]');
            const emptyIcon = root.querySelector('[data-upload-empty-icon]');
            const titleEl = root.querySelector('[data-upload-title]');
            const hintEl = root.querySelector('[data-upload-hint]');
            const browseEl = root.querySelector('[data-upload-browse]');
            const clearBtn = root.querySelector('[data-upload-clear]');
            const removeFlag = root.querySelector('[data-upload-remove-flag]');
            const defaultHint = @js($hint);
            const callbackName = @js($previewCallback);

            let objectUrl = null;

            function notifyPreview(url) {
                if (callbackName && typeof window[callbackName] === 'function') {
                    window[callbackName](url);
                }
            }

            function formatBytes(bytes) {
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            }

            function applyFile(file) {
                if (!file || !file.type.startsWith('image/')) return;
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = URL.createObjectURL(file);

                thumb.src = objectUrl;
                previewWrap.classList.remove('hidden');
                emptyIcon.classList.add('hidden');
                clearBtn.classList.remove('hidden');
                titleEl.textContent = file.name;
                hintEl.textContent = formatBytes(file.size) + ' · Ready to upload';
                browseEl.textContent = 'Change';
                removeFlag.value = '0';
                notifyPreview(objectUrl);
            }

            zone.addEventListener('click', (e) => {
                if (e.target.closest('[data-upload-clear]')) return;
                input.click();
            });

            zone.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    input.click();
                }
            });

            input.addEventListener('change', () => {
                if (input.files && input.files[0]) {
                    applyFile(input.files[0]);
                }
            });

            ['dragenter', 'dragover'].forEach((evt) => {
                zone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    zone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach((evt) => {
                zone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    zone.classList.remove('is-dragover');
                });
            });

            zone.addEventListener('drop', (e) => {
                const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                if (!file || !file.type.startsWith('image/')) return;
                const dt = new DataTransfer();
                dt.items.add(file);
                input.files = dt.files;
                applyFile(file);
            });

            clearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                input.value = '';
                thumb.src = '';
                previewWrap.classList.add('hidden');
                emptyIcon.classList.remove('hidden');
                clearBtn.classList.add('hidden');
                titleEl.textContent = 'Click to choose an image or drag & drop';
                hintEl.textContent = defaultHint;
                browseEl.textContent = 'Browse';
                removeFlag.value = '1';
                notifyPreview('');
            });
        })();
    </script>
</div>
