(function () {
    function initReviewUpload() {
        const form = document.getElementById('review-form');
        if (!form) {
            return;
        }

        const input = form.querySelector('input[name="photo[]"]');
        const hint = document.getElementById('review-upload-hint');
        const selection = document.getElementById('review-file-selection');
        const count = document.getElementById('review-file-count');
        const previews = document.getElementById('review-file-previews');
        if (!input || !hint || !selection || !count || !previews) {
            return;
        }

        const defaultHint = hint.textContent;
        let previewUrls = [];

        input.addEventListener('change', function () {
            previewUrls.forEach(url => URL.revokeObjectURL(url));
            previewUrls = [];
            previews.replaceChildren();

            const files = Array.from(input.files);
            selection.hidden = files.length === 0;
            count.textContent = files.length ? 'Выбрано файлов: ' + files.length : '';

            files.slice(0, 5).forEach(file => {
                const preview = document.createElement('span');
                preview.className = 'review-page-form__preview';
                preview.title = file.name;

                if (['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    const image = document.createElement('img');
                    const url = URL.createObjectURL(file);
                    previewUrls.push(url);
                    image.src = url;
                    image.alt = 'Миниатюра: ' + file.name;
                    preview.appendChild(image);
                } else {
                    preview.textContent = 'Файл';
                }
                previews.appendChild(preview);
            });

            if (files.length > 5) {
                const more = document.createElement('span');
                more.className = 'review-page-form__preview review-page-form__preview--more';
                more.textContent = '+' + (files.length - 5);
                previews.appendChild(more);
                hint.textContent = 'Вы выбрали больше 5 файлов. Выберите не более 5 фотографий.';
                hint.classList.add('review-page-form__upload-hint--error');
                return;
            }
            if (files.some(file => file.size > 2 * 1024 * 1024)) {
                hint.textContent = 'Размер одного или нескольких файлов превышает 2 МБ.';
                hint.classList.add('review-page-form__upload-hint--error');
                return;
            }

            hint.classList.remove('review-page-form__upload-hint--error');
            hint.textContent = defaultHint;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReviewUpload);
    } else {
        initReviewUpload();
    }
})();
