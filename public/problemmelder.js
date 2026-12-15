/**
 * Problemmelder – Frontend
 *  - verkleinert Fotos im Browser vor dem Upload (spart Datenvolumen + Speicher,
 *    wandelt iPhone-HEIC in JPEG um und entfernt EXIF/GPS-Metadaten)
 *  - Standort per Geolocation-API
 * Ohne JavaScript funktioniert das Formular weiterhin; der Server verkleinert dann.
 */
(() => {
    'use strict';

    const shrinkImage = async (file, maxSize, quality = 0.82) => {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, maxSize / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');

        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

        if (!blob) {
            throw new Error('toBlob failed');
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';

        return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
    };

    const initImages = (form) => {
        const input = form.querySelector('[data-pm-images]');

        if (!input || typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
            return;
        }

        const preview = form.querySelector('[data-pm-preview]');
        const status = form.querySelector('[data-pm-images-status]');
        const submit = form.querySelector('[data-pm-submit]');
        const maxImages = parseInt(form.dataset.maxImages, 10) || 0;
        const maxSize = parseInt(form.dataset.imageSize, 10) || 1600;
        let busy = false;

        input.addEventListener('change', async () => {
            if (busy || input.files.length === 0) {
                return;
            }

            let files = Array.from(input.files);

            if (files.length > maxImages) {
                status.textContent = form.dataset.txtTooMany;
                files = files.slice(0, maxImages);
            } else {
                status.textContent = form.dataset.txtProcessing;
            }

            busy = true;
            submit.disabled = true;
            preview.replaceChildren();

            const transfer = new DataTransfer();

            for (const file of files) {
                let result = file;

                try {
                    result = await shrinkImage(file, maxSize);
                } catch (e) {
                    // z. B. HEIC in Browsern, die es nicht dekodieren können → Original schicken, Server prüft
                }

                transfer.items.add(result);

                const img = document.createElement('img');
                img.src = URL.createObjectURL(result);
                img.alt = '';
                img.onload = () => URL.revokeObjectURL(img.src);
                preview.append(img);
            }

            input.files = transfer.files;
            status.textContent = '';
            submit.disabled = false;
            busy = false;
        });
    };

    const initGeo = (form) => {
        const wrapper = form.querySelector('[data-pm-geo]');

        if (!wrapper || !('geolocation' in navigator) || !window.isSecureContext) {
            return;
        }

        wrapper.hidden = false;

        const button = wrapper.querySelector('[data-pm-geo-button]');
        const remove = wrapper.querySelector('[data-pm-geo-remove]');
        const status = wrapper.querySelector('[data-pm-geo-status]');
        const fields = {
            lat: form.querySelector('[data-pm-lat]'),
            lng: form.querySelector('[data-pm-lng]'),
            accuracy: form.querySelector('[data-pm-accuracy]'),
            source: form.querySelector('[data-pm-source]'),
        };

        const setLocated = () => {
            status.textContent = form.dataset.txtLocated.replace('%s', fields.accuracy.value || '?');
            remove.hidden = false;
        };

        // Nach einem Validierungsfehler ist der Standort schon gesetzt
        if (fields.lat.value) {
            setLocated();
        }

        button.addEventListener('click', () => {
            status.textContent = form.dataset.txtLocating;
            button.disabled = true;

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    fields.lat.value = pos.coords.latitude.toFixed(7);
                    fields.lng.value = pos.coords.longitude.toFixed(7);
                    fields.accuracy.value = Math.round(pos.coords.accuracy);
                    fields.source.value = 'browser';
                    button.disabled = false;
                    setLocated();
                },
                () => {
                    status.textContent = form.dataset.txtLocationFailed;
                    button.disabled = false;
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
            );
        });

        remove.addEventListener('click', () => {
            Object.values(fields).forEach((field) => { field.value = ''; });
            status.textContent = '';
            remove.hidden = true;
        });

        // TODO: Fallback – GPS aus EXIF des Fotos lesen (z. B. mit exifr), bevor es verkleinert wird
    };

    const init = () => {
        document.querySelectorAll('[data-pm-form]').forEach((form) => {
            initImages(form);
            initGeo(form);
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
