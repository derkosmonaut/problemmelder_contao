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

    /**
     * Fotos sammeln: Jede Auswahl bzw. jede Kameraaufnahme wird zu den bisherigen
     * Fotos HINZUGEFÜGT (Browser ersetzen sonst die vorherige Auswahl).
     * Die gesammelten, verkleinerten Dateien werden wieder ins <input> geschrieben,
     * damit das Formular ganz normal abgeschickt wird.
     */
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
        const selected = [];
        let busy = false;

        const sync = () => {
            const transfer = new DataTransfer();
            selected.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            input.disabled = selected.length >= maxImages;
        };

        const render = () => {
            preview.replaceChildren();

            selected.forEach((file, index) => {
                const figure = document.createElement('figure');
                const img = document.createElement('img');
                const remove = document.createElement('button');

                img.src = URL.createObjectURL(file);
                img.alt = '';
                img.onload = () => URL.revokeObjectURL(img.src);

                remove.type = 'button';
                remove.className = 'pm-images__remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', form.dataset.txtRemoveImage || 'Entfernen');
                remove.addEventListener('click', () => {
                    selected.splice(index, 1);
                    sync();
                    render();
                });

                figure.append(img, remove);
                preview.append(figure);
            });
        };

        input.addEventListener('change', async () => {
            if (busy) {
                return;
            }

            // Abbrechen des Dialogs leert in manchen Browsern das Feld → Auswahl wiederherstellen
            if (input.files.length === 0) {
                sync();
                return;
            }

            let files = Array.from(input.files);
            const free = maxImages - selected.length;

            status.textContent = form.dataset.txtProcessing;

            if (files.length > free) {
                files = files.slice(0, Math.max(0, free));
                status.textContent = form.dataset.txtTooMany;
            }

            busy = true;
            submit.disabled = true;

            for (const file of files) {
                try {
                    selected.push(await shrinkImage(file, maxSize));
                } catch (e) {
                    // z. B. HEIC in Browsern, die es nicht dekodieren können → Original, Server prüft
                    selected.push(file);
                }
            }

            sync();
            render();

            if (status.textContent === form.dataset.txtProcessing) {
                status.textContent = '';
            }

            submit.disabled = false;
            busy = false;
        });

        // Deaktiviertes Feld würde nicht mitgeschickt → vor dem Absenden wieder aktivieren
        form.addEventListener('submit', () => {
            input.disabled = false;
        });
    };

    /**
     * Filter in Liste/Verwaltung: beim Ändern sofort per fetch laden und nur den
     * Ergebnisbereich austauschen. Ohne JavaScript funktioniert der Button.
     */
    const initFilter = (filter) => {
        const id = filter.dataset.pmFilter;
        const results = () => document.querySelector(`[data-pm-results="${id}"]`);
        const button = filter.querySelector('.pm-filter__submit');
        let controller = null;

        if (!results() || !window.fetch) {
            return;
        }

        if (button) {
            button.hidden = true;
        }

        const load = async (url, push = true) => {
            controller?.abort();
            controller = new AbortController();
            results().setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });
                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector(`[data-pm-results="${id}"]`);

                if (!fresh) {
                    window.location.href = url;
                    return;
                }

                results().replaceWith(fresh);

                if (push) {
                    history.pushState({ pmFilter: id }, '', url);
                }
            } catch (e) {
                if (e.name !== 'AbortError') {
                    window.location.href = url;
                }
            } finally {
                results()?.removeAttribute('aria-busy');
            }
        };

        const urlFromForm = () => {
            const params = new URLSearchParams(new FormData(filter));

            // leere Filter nicht in die URL schreiben
            [...params.keys()].forEach((key) => { if (params.get(key) === '') params.delete(key); });

            const query = params.toString();

            return window.location.pathname + (query ? `?${query}` : '');
        };

        filter.addEventListener('change', () => load(urlFromForm()));
        filter.addEventListener('submit', (event) => {
            event.preventDefault();
            load(urlFromForm());
        });

        // Blättern ebenfalls per fetch
        document.addEventListener('click', (event) => {
            const link = event.target.closest(`[data-pm-results="${id}"] .pm-pagination a`);

            if (link) {
                event.preventDefault();
                load(link.href);
            }
        });

        // Zurück-Button des Browsers
        window.addEventListener('popstate', () => {
            const params = new URLSearchParams(window.location.search);

            filter.querySelectorAll('select').forEach((select) => {
                select.value = params.get(select.name) ?? '';
            });

            load(window.location.href, false);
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

        document.querySelectorAll('[data-pm-filter]').forEach(initFilter);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
