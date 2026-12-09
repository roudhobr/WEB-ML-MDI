import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    initMobileMenu();
    initTabs();
    initUploadPreview();
    initCamera();
    initPredictForm();
    initCopyButtons();
});

function initMobileMenu() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const panel = document.querySelector('[data-menu-panel]');
    const backdrop = document.querySelector('[data-menu-backdrop]');

    if (!toggle || !panel) return;

    const setOpen = (open) => {
        panel.classList.toggle('hidden', !open);
        backdrop?.classList.toggle('hidden', !open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => {
        setOpen(panel.classList.contains('hidden'));
    });

    backdrop?.addEventListener('click', () => setOpen(false));

    panel.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });
}

function initTabs() {
    const tabs = document.querySelectorAll('[data-tab]');
    const panels = document.querySelectorAll('[data-panel]');

    if (!tabs.length) return;

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.tab;

            tabs.forEach((item) => {
                const active = item === tab;
                item.classList.toggle('bg-white/10', active);
                item.classList.toggle('text-white', active);
                item.classList.toggle('text-slate-400', !active);
                item.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            panels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.dataset.panel !== target);
            });

            if (target !== 'camera') {
                stopCamera();
            }
        });
    });
}

function initUploadPreview() {
    const input = document.querySelector('[data-upload-input]');
    const preview = document.querySelector('[data-upload-preview]');
    const placeholder = document.querySelector('[data-upload-placeholder]');
    const filename = document.querySelector('[data-upload-name]');
    const zone = document.querySelector('[data-dropzone]');
    const remove = document.querySelector('[data-upload-remove]');
    const formError = document.querySelector('[data-form-error]');

    if (!input || !preview) return;

    const showFile = (file) => {
        if (!file) return;

        const reader = new FileReader();
        reader.onload = (event) => {
            preview.src = event.target.result;
            preview.classList.remove('hidden');
            placeholder?.classList.add('hidden');
            if (filename) filename.textContent = file.name;
            if (remove) remove.classList.remove('hidden');
            if (formError) formError.classList.add('hidden');

            const webcam = document.querySelector('[data-webcam-data]');
            if (webcam) webcam.value = '';
        };
        reader.readAsDataURL(file);
    };

    input.addEventListener('change', () => {
        if (input.files && input.files[0]) {
            showFile(input.files[0]);
        }
    });

    if (zone) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.add('border-indigo-400/70', 'bg-indigo-500/10');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.remove('border-indigo-400/70', 'bg-indigo-500/10');
            });
        });

        zone.addEventListener('drop', (event) => {
            const files = event.dataTransfer?.files;

            if (files && files.length) {
                input.files = files;
                showFile(files[0]);
            }
        });
    }

    if (remove) {
        remove.addEventListener('click', (event) => {
            event.preventDefault();
            input.value = '';
            preview.src = '';
            preview.classList.add('hidden');
            placeholder?.classList.remove('hidden');
            remove.classList.add('hidden');
            if (filename) filename.textContent = '';
        });
    }
}

function initCamera() {
    const video = document.querySelector('[data-camera-video]');
    const start = document.querySelector('[data-camera-start]');
    const capture = document.querySelector('[data-camera-capture]');
    const retake = document.querySelector('[data-camera-retake]');
    const canvas = document.querySelector('[data-camera-canvas]');
    const shot = document.querySelector('[data-camera-shot]');
    const hidden = document.querySelector('[data-webcam-data]');
    const formError = document.querySelector('[data-form-error]');

    if (!video || !start) return;

    let stream = null;

    const showVideo = () => {
        video.classList.remove('hidden');
        if (shot) shot.classList.add('hidden');
        if (capture) capture.classList.remove('hidden');
        if (retake) retake.classList.add('hidden');
    };

    start.addEventListener('click', async () => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            showVideo();
            start.classList.add('hidden');
        } catch (error) {
            if (formError) {
                formError.textContent = 'Kamera tidak dapat diakses: ' + error.message + '. Gunakan tab Upload Gambar.';
                formError.classList.remove('hidden');
            }
        }
    });

    if (capture) {
        capture.addEventListener('click', () => {
            if (!stream || !video.videoWidth) return;

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);

            const dataUrl = canvas.toDataURL('image/jpeg', 0.9);
            if (hidden) hidden.value = dataUrl;
            if (shot) {
                shot.src = dataUrl;
                shot.classList.remove('hidden');
            }

            video.classList.add('hidden');
            capture.classList.add('hidden');
            if (retake) retake.classList.remove('hidden');
            if (formError) formError.classList.add('hidden');

            const fileInput = document.querySelector('[data-upload-input]');
            if (fileInput) fileInput.value = '';

            stopCamera();
            start.classList.add('hidden');
        });
    }

    if (retake) {
        retake.addEventListener('click', async () => {
            if (hidden) hidden.value = '';
            await start.click();
        });
    }

    window.addEventListener('beforeunload', stopCamera);
}

function stopCamera() {
    const video = document.querySelector('[data-camera-video]');
    const stream = video?.srcObject;

    if (stream && typeof stream.getTracks === 'function') {
        stream.getTracks().forEach((track) => track.stop());
    }

    if (video) video.srcObject = null;
}

function initPredictForm() {
    const form = document.querySelector('[data-predict-form]');
    if (!form) return;

    form.addEventListener('submit', (event) => {
        const fileInput = form.querySelector('[data-upload-input]');
        const webcam = form.querySelector('[data-webcam-data]');
        const error = form.querySelector('[data-form-error]');
        const submit = form.querySelector('[data-submit-button]');
        const overlay = form.querySelector('[data-loading-overlay]');

        const hasFile = fileInput?.files?.length > 0;
        const hasWebcam = webcam?.value?.length > 0;

        if (!hasFile && !hasWebcam) {
            event.preventDefault();
            if (error) {
                error.textContent = 'Pilih gambar atau ambil foto dari kamera terlebih dahulu.';
                error.classList.remove('hidden');
            }
            return;
        }

        if (submit) {
            submit.disabled = true;
            submit.innerHTML = 'Memproses…';
        }

        overlay?.classList.remove('hidden');
        overlay?.classList.add('flex');
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const text = button.dataset.copy;

            try {
                await navigator.clipboard.writeText(text);
                const original = button.textContent;
                button.textContent = 'Tersalin!';
                setTimeout(() => {
                    button.textContent = original;
                }, 1600);
            } catch (error) {
                /* clipboard tidak tersedia */
            }
        });
    });
}
