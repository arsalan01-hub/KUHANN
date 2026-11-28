(function () {
    'use strict';

    function onReady(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    onReady(function () {
        /* Mobile navigation */
        var navToggle = document.querySelector('[data-nav-toggle]');
        var nav = document.getElementById('main-nav');
        if (navToggle && nav) {
            navToggle.addEventListener('click', function () {
                var open = nav.classList.toggle('is-open');
                navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        /* Flash messages */
        document.querySelectorAll('[data-dismiss]').forEach(function (button) {
            button.addEventListener('click', function () {
                var flash = button.closest('.flash');
                if (flash) {
                    flash.remove();
                }
            });
        });

        /* Mobile filter drawer */
        var filtersToggle = document.querySelector('[data-filters-toggle]');
        var filtersPanel = document.getElementById('results-filters');
        if (filtersToggle && filtersPanel) {
            filtersToggle.addEventListener('click', function () {
                var open = filtersPanel.classList.toggle('is-open');
                filtersToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        /* Brand -> model dependency */
        var brandSelect = document.querySelector('[data-brand-select]');
        var modelSelect = document.querySelector('[data-model-select]');
        if (brandSelect && modelSelect) {
            var selected = modelSelect.getAttribute('data-selected') || '';

            var loadModels = function () {
                var brandId = brandSelect.value;
                modelSelect.innerHTML = '<option value="">Any model</option>';
                if (!brandId) {
                    return;
                }
                fetch('/api/models?brand_id=' + encodeURIComponent(brandId), { headers: { Accept: 'application/json' } })
                    .then(function (response) { return response.json(); })
                    .then(function (data) {
                        (data.models || []).forEach(function (model) {
                            var option = document.createElement('option');
                            option.value = String(model.id);
                            option.textContent = model.name;
                            if (String(model.id) === selected) {
                                option.selected = true;
                            }
                            modelSelect.appendChild(option);
                        });
                        selected = '';
                    })
                    .catch(function () { /* keep the empty select on failure */ });
            };

            brandSelect.addEventListener('change', loadModels);
            if (brandSelect.value) {
                loadModels();
            }
        }

        /* Auto submit selects (sorting) */
        document.querySelectorAll('[data-auto-submit]').forEach(function (element) {
            element.addEventListener('change', function () {
                if (element.form) {
                    element.form.submit();
                }
            });
        });

        /* Gallery thumbnails */
        document.querySelectorAll('[data-gallery-main]').forEach(function (galleryMain) {
            var mainImage = galleryMain.querySelector('img');
            var gallery = galleryMain.parentElement;
            var thumbs = gallery ? gallery.querySelectorAll('[data-gallery-thumb]') : [];
            if (!mainImage || !thumbs.length) {
                return;
            }

            function show(thumb) {
                var src = thumb.getAttribute('data-full') || '';
                var thumbImage = thumb.querySelector('img');
                if (!src && thumbImage) {
                    src = thumbImage.getAttribute('src') || '';
                }
                if (!src) {
                    return;
                }

                mainImage.src = src;
                // Keep the lightbox on the photo that is currently displayed.
                mainImage.setAttribute('data-lightbox', src);

                thumbs.forEach(function (other) {
                    var active = other === thumb;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            }

            thumbs.forEach(function (thumb) {
                thumb.setAttribute('aria-pressed', thumb.classList.contains('is-active') ? 'true' : 'false');
                thumb.addEventListener('click', function () {
                    show(thumb);
                });
            });
        });

        /* Lightbox */
        var lightbox = document.getElementById('lightbox');
        if (lightbox) {
            var lightboxImage = lightbox.querySelector('img');
            document.querySelectorAll('[data-lightbox]').forEach(function (trigger) {
                trigger.addEventListener('click', function (event) {
                    event.preventDefault();
                    if (lightboxImage) {
                        lightboxImage.src = trigger.getAttribute('data-lightbox') || '';
                    }
                    lightbox.classList.add('is-open');
                });
            });
            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox || event.target.classList.contains('lightbox__close')) {
                    lightbox.classList.remove('is-open');
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    lightbox.classList.remove('is-open');
                }
            });
        }

        /* Client-side image preview before upload */
        document.querySelectorAll('[data-image-input]').forEach(function (input) {
            var target = document.querySelector(input.getAttribute('data-image-input'));
            input.addEventListener('change', function () {
                if (!target) {
                    return;
                }
                target.innerHTML = '';
                Array.prototype.forEach.call(input.files, function (file) {
                    if (!file.type.startsWith('image/')) {
                        return;
                    }
                    var wrapper = document.createElement('div');
                    wrapper.className = 'image-manager__item';
                    var image = document.createElement('img');
                    image.alt = file.name;
                    image.src = URL.createObjectURL(file);
                    wrapper.appendChild(image);
                    target.appendChild(wrapper);
                });
            });
        });

        /* Confirmation for destructive actions */
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm') || 'Continue?')) {
                    event.preventDefault();
                }
            });
        });
    });
})();
