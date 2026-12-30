function initCandidatePictureDropzone(dropzone) {
    const input = dropzone.querySelector('.picture-dropzone__input');
    const preview = dropzone.querySelector('.picture-dropzone__preview');
    const previewImage = dropzone.querySelector('.picture-dropzone__image');
    const placeholder = dropzone.querySelector('.picture-dropzone__placeholder');
    const clearButton = document.getElementById('picture-clear');
    const oldPictureInput = document.getElementById('old_picture');

    if (!input || !preview || !previewImage || !placeholder) {
        return;
    }

    const setFilledState = (filled) => {
        dropzone.classList.toggle('is-filled', filled);
    };

    let objectUrl = '';

    const revokeObjectUrl = () => {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = '';
        }
    };

    const showPreview = (src) => {
        previewImage.src = src;
        preview.hidden = false;
        placeholder.hidden = true;
        setFilledState(true);
    };

    const showPlaceholder = () => {
        preview.hidden = true;
        placeholder.hidden = false;
        previewImage.removeAttribute('src');
        setFilledState(false);
        input.value = '';
    };

    const handleFile = (file) => {
        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        revokeObjectUrl();
        objectUrl = URL.createObjectURL(file);
        showPreview(objectUrl);

        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
    };

    const existingUrl = dropzone.dataset.existingUrl;

    if (existingUrl) {
        showPreview(existingUrl);
    }

    dropzone.addEventListener('click', () => input.click());

    dropzone.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            input.click();
        }
    });

    input.addEventListener('click', (event) => {
        event.stopPropagation();
    });

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (file) {
            handleFile(file);
        }
    });

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            dropzone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, () => {
            dropzone.classList.remove('is-dragover');
        });
    });

    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        const file = event.dataTransfer?.files?.[0];
        handleFile(file);
    });

    if (clearButton) {
        clearButton.addEventListener('click', (event) => {
            event.preventDefault();
            revokeObjectUrl();
            showPlaceholder();
            if (oldPictureInput) {
                oldPictureInput.value = '';
            }
        });
    }
}

document.querySelectorAll('.picture-dropzone').forEach(initCandidatePictureDropzone);
