document.addEventListener('DOMContentLoaded', () => {
    if (typeof window.wp === 'undefined' || !window.wp.media) {
        console.error('ModPress media picker: WordPress media library is not available.');
        return;
    }

    const parseMediaValues = (value) => {
        if (Array.isArray(value)) {
            return value.flatMap((entry) => parseMediaValues(entry));
        }

        if (typeof value !== 'string') {
            return [];
        }

        return value
            .split(',')
            .map((entry) => entry.trim())
            .filter(Boolean);
    };

    const getMediaTarget = (button) => {
        const wrapper = button.closest('[data-modpress-media-wrapper="true"]');
        if (!wrapper) {
            return null;
        }

        const targetName = button.dataset.mediaTarget || button.dataset.mediaFieldName || '';
        const targetId = button.dataset.mediaFieldId || '';
        const storageField = wrapper.querySelector('[data-media-field="true"][type="hidden"]')
            || wrapper.querySelector('[data-media-field="true"]');
        const targetByName = targetName ? wrapper.querySelector(`[name="${CSS.escape(targetName)}"]`) : null;
        const targetById = targetId ? wrapper.querySelector(`#${CSS.escape(targetId)}`) : null;
        const displayField = wrapper.querySelector('[data-modpress-media-url-field="true"]');
        const targetField = storageField || displayField || targetByName || targetById || null;

        return {
            wrapper,
            field: targetField,
            storageField,
            displayField,
        };
    };

    const syncMediaPreview = (wrapper, nextValue) => {
        const previewContainer = wrapper.querySelector('[data-modpress-media-preview-container="true"]');
        const previewList = wrapper.querySelector('[data-modpress-media-preview-list="true"]');
        const removeButton = wrapper.querySelector('[data-modpress-media-remove]');
        const hiddenField = wrapper.querySelector('[data-media-field="true"]');
        const isMultiple = hiddenField && hiddenField.dataset.multiple === 'true';
        const previewEnabled = wrapper.dataset.modpressMediaPreviewEnabled !== 'false';

        const values = parseMediaValues(nextValue);

        if (!previewEnabled) {
            if (removeButton) {
                removeButton.classList.toggle('d-none', values.length === 0);
            }
            return;
        }

        if (isMultiple) {
            if (previewList) {
                previewList.innerHTML = '';
            }

            const renderGalleryValue = (value, index) => {
                if (!previewList) {
                    return;
                }

                const card = document.createElement('div');
                card.className = 'col';
                card.dataset.mediaGalleryIndex = String(index);

                const panel = document.createElement('div');
                panel.className = 'card h-100';

                const image = document.createElement('img');
                image.alt = 'Media preview';
                image.className = 'card-img-top';
                image.style.cssText = 'width:100%;height:140px;object-fit:cover;';
                image.dataset.modpressMediaPreviewImage = 'true';

                const body = document.createElement('div');
                body.className = 'card-body p-2';

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'btn btn-outline-danger btn-sm w-100';
                deleteButton.dataset.modpressMediaGalleryRemove = 'true';
                deleteButton.dataset.mediaValue = value;
                deleteButton.textContent = 'Remove';

                body.appendChild(deleteButton);
                panel.appendChild(image);
                panel.appendChild(body);
                card.appendChild(panel);
                previewList.appendChild(card);

                if (/^\d+$/.test(value) && typeof window.wp?.media?.attachment === 'function') {
                    const attachment = window.wp.media.attachment(value);
                    attachment.fetch({
                        success: (model) => {
                            const url = model?.attributes?.url || '';
                            if (url) {
                                image.src = url;
                            }
                        },
                    });
                } else if (/^https?:\/\//i.test(value)) {
                    image.src = value;
                } else {
                    card.classList.add('d-none');
                }
            };

            values.forEach((value, index) => {
                renderGalleryValue(value, index);
            });

            if (previewContainer) {
                previewContainer.classList.toggle('d-none', values.length === 0);
            }

            if (removeButton) {
                removeButton.classList.toggle('d-none', values.length === 0);
            }

            return;
        }

        const firstValue = values.length > 0 ? values[0] : '';
        const previewImage = wrapper.querySelector('[data-modpress-media-preview-image="true"]');
        const displayField = wrapper.querySelector('[data-modpress-media-url-field="true"]');
        if (/^\d+$/.test(firstValue) && typeof window.wp?.media?.attachment === 'function') {
            const attachment = window.wp.media.attachment(firstValue);
            attachment.fetch({
                success: (model) => {
                    const url = model?.attributes?.url || '';
                    if (previewImage) {
                        previewImage.src = url;
                    }
                    if (displayField) {
                        displayField.value = url;
                    }
                },
            });
        } else if (previewImage) {
            previewImage.src = firstValue || '';
        }

        if (previewContainer) {
            previewContainer.classList.toggle('d-none', !firstValue);
        }

        if (removeButton) {
            removeButton.classList.toggle('d-none', !firstValue);
        }
    };

    let activeMediaFrame = null;

    const closeMediaFrame = (mediaFrame) => {
        if (!mediaFrame) {
            return;
        }

        try {
            if (typeof mediaFrame.close === 'function') {
                mediaFrame.close();
            }

            const frameRoot = mediaFrame.$el ||
                (mediaFrame.content && mediaFrame.content.get ? mediaFrame.content.get().$el : null) ||
                document.querySelector('.media-modal');

            if (frameRoot && typeof frameRoot.hide === 'function') {
                frameRoot.hide();
            }

            if (frameRoot && typeof frameRoot.modal === 'function') {
                frameRoot.modal('hide');
            }

            const modalBackdrop = document.querySelector('.media-modal-backdrop');
            if (modalBackdrop && modalBackdrop.parentNode) {
                modalBackdrop.parentNode.removeChild(modalBackdrop);
            }

            const modalElement = document.querySelector('.media-modal');
            if (modalElement) {
                modalElement.style.display = 'none';
                modalElement.classList.remove('open');
                modalElement.setAttribute('aria-hidden', 'true');
            }

            if (typeof mediaFrame.dispose === 'function') {
                mediaFrame.dispose();
            }
        } catch (error) {
            console.error('ModPress media picker: could not close media frame.', error);
        }
    };

    const openMediaPicker = (button) => {
        const mediaTarget = getMediaTarget(button);
        if (!mediaTarget || !mediaTarget.field) {
            console.error('ModPress media picker: no target field found for this button.');
            return;
        }

        const { wrapper, field, storageField, displayField } = mediaTarget;
        const isMultiple = button.dataset.multiple === 'true'
            || field.dataset.multiple === 'true';
        const mediaFrame = window.wp.media({
            title: button.dataset.mediaTitle || 'Select Media',
            button: {
                text: button.dataset.mediaButtonText || 'Use Media',
            },
            multiple: isMultiple,
            library: {
                type: button.dataset.mediaType || 'image',
            },
        });

        activeMediaFrame = mediaFrame;

        mediaFrame.on('select', () => {
            const selection = mediaFrame.state().get('selection');
            const attachments = selection ? selection.toArray() : [];

            if (attachments.length === 0) {
                console.error('ModPress media picker: no media selected.');
                return;
            }

            const values = attachments.map((attachment) => {
                const selected = attachment.toJSON();
                if (button.dataset.returnValue === 'id') {
                    return String(selected.id || '');
                }

                return selected.url || selected.sizes?.full?.url || selected.icon || '';
            }).filter(Boolean);

            const nextValue = isMultiple ? values.join(',') : (values[0] || '');

            if (isMultiple) {
                if (storageField) {
                    storageField.value = nextValue;
                    storageField.dispatchEvent(new Event('input', { bubbles: true }));
                }
            } else if (button.dataset.returnValue === 'id') {
                const selectedAttachment = attachments[0]?.toJSON();
                if (storageField) {
                    storageField.value = values[0] || '';
                    storageField.dispatchEvent(new Event('input', { bubbles: true }));
                }
                if (displayField) {
                    displayField.value = selectedAttachment?.url
                        || selectedAttachment?.sizes?.full?.url
                        || '';
                    displayField.dispatchEvent(new Event('input', { bubbles: true }));
                }
            } else {
                if (displayField) {
                    displayField.value = nextValue;
                    displayField.dispatchEvent(new Event('input', { bubbles: true }));
                } else if (field) {
                    field.value = nextValue;
                    field.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }

            syncMediaPreview(wrapper, nextValue);

            window.setTimeout(() => {
                closeMediaFrame(mediaFrame);
                activeMediaFrame = null;
            }, 0);
        });

        mediaFrame.on('close', () => {
            if (activeMediaFrame === mediaFrame) {
                activeMediaFrame = null;
            }
        });

        mediaFrame.open();
    };
    const setModalMediaValue = (modal, name, value) => {
        if (!modal || !name) {
            return;
        }

        const field = modal.querySelector('[name="' + name + '"]');
        if (!field) {
            return;
        }

        field.value = value || '';

        const wrapper = field.closest('.modpress-media-picker');
        if (wrapper) {
            const displayField = wrapper.querySelector('[data-modpress-media-url-field="true"]');
            if (displayField) {
                displayField.value = value || '';
            }
            syncMediaPreview(wrapper, value || '');
        }
    };

    document.addEventListener('click', (event) => {
        const galleryRemoveButton = event.target.closest('[data-modpress-media-gallery-remove="true"]');
        if (galleryRemoveButton) {
            event.preventDefault();
            event.stopPropagation();

            const wrapper = galleryRemoveButton.closest('[data-modpress-media-wrapper="true"]');
            const hiddenField = wrapper?.querySelector('[data-media-field="true"]');
            if (!wrapper || !hiddenField) {
                return;
            }

            const valueToRemove = galleryRemoveButton.dataset.mediaValue || '';
            const values = parseMediaValues(hiddenField.value)
                .filter((value) => value !== valueToRemove);
            hiddenField.value = values.join(',');
            hiddenField.dispatchEvent(new Event('input', { bubbles: true }));
            syncMediaPreview(wrapper, hiddenField.value);
            return;
        }

        const pickerButton = event.target.closest('[data-modpress-media-picker="true"]');
        if (pickerButton) {
            event.preventDefault();
            event.stopPropagation();
            openMediaPicker(pickerButton);
            return;
        }

        const removeButton = event.target.closest('[data-modpress-media-remove]');
        if (!removeButton) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const wrapper = removeButton.closest('[data-modpress-media-wrapper="true"]');
        if (!wrapper) {
            return;
        }

        const hiddenField = wrapper.querySelector('[data-media-field="true"]');
        if (hiddenField) {
            hiddenField.value = '';
        }

        const displayField = wrapper.querySelector('[data-modpress-media-url-field="true"]');
        if (displayField) {
            displayField.value = '';
            displayField.dispatchEvent(new Event('input', { bubbles: true }));
        }

        syncMediaPreview(wrapper, '');
    });

    document.addEventListener('input', (event) => {
        const urlField = event.target.closest('[data-modpress-media-url-field="true"]');
        if (!urlField) {
            return;
        }

        const wrapper = urlField.closest('[data-modpress-media-wrapper="true"]');
        if (!wrapper) {
            return;
        }

        const value = String(urlField.value || '').trim();
        const hiddenField = wrapper.querySelector('[data-media-field="true"]');
        if (hiddenField) {
            hiddenField.value = value;
        }
        syncMediaPreview(wrapper, value);
    });

    document.querySelectorAll('[data-modpress-media-wrapper="true"]').forEach((wrapper) => {
        const mediaField = wrapper.querySelector('[data-media-field="true"]');
        if (!mediaField) {
            return;
        }

        const value = String(mediaField.value || '').trim();
        const values = parseMediaValues(value);
        const isMultiple = mediaField.dataset.multiple === 'true';
        const removeButton = wrapper.querySelector('[data-modpress-media-remove]');
        const displayField = wrapper.querySelector('[data-modpress-media-url-field="true"]');

        if (removeButton) {
            removeButton.classList.toggle('d-none', values.length === 0);
        }

        syncMediaPreview(wrapper, value);

        if (isMultiple) {
            return;
        }

        if (/^\d+$/.test(value)) {
            const attachment = window.wp.media.attachment(value);
            attachment.fetch({
                success: (model) => {
                    const url = model && model.attributes && model.attributes.url ? model.attributes.url : '';
                    if (!url) {
                        return;
                    }
                    if (displayField) {
                        displayField.value = url;
                    }
                    syncMediaPreview(wrapper, url);
                },
            });
            return;
        }

        if (displayField && /^https?:\/\//i.test(value)) {
            displayField.value = value;
        }
    });
});