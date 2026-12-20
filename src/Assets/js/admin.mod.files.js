/**
 * Mod File Manager JS
 *
 * @package: ModPress
 * @subpackage: Admin\Manager\Mods
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
    const modFiles = document.querySelector('.modpress-files-page');
    modFiles && (() => {
        /**
         * Refreshes the given select element using the appropriate selectpicker library.
         * @param {HTMLElement} select The select element to refresh.
         * @returns {void}
         * @since 1.0.0
         */
        const refreshSelect = (select) => {
            if (!select) {
                return;
            }
            if (window.Selectpicker && typeof window.Selectpicker.getOrCreateInstance === 'function') {
                window.Selectpicker.getOrCreateInstance(select)?.refresh();
            }
        };

        const setSelectValue = (select, value) => {
            if (!select) {
                return;
            }

            const nextValue = String(value || '').trim();
            const optionExists = Array.from(select.options || []).some(
                (option) => String(option.value || '').trim() === nextValue,
            );
            select.value = optionExists ? nextValue : '';
            refreshSelect(select);

            if (window.Selectpicker
                && typeof window.Selectpicker.getInstance === 'function') {
                const picker = window.Selectpicker.getInstance(select);
                if (picker && typeof picker.val === 'function') {
                    picker.val(optionExists ? nextValue : '');
                }
            }

            if (select.isConnected
                && window.Selectpicker
                && typeof window.Selectpicker.getInstance === 'function') {
                const picker = window.Selectpicker.getInstance(select);
                if (picker && typeof picker.render === 'function') {
                    picker.render();
                }
            }
        };

        const registerDeletedRelationshipId = (name, postId) => {
            const id = Number.parseInt(String(postId || 0), 10);
            if (!Number.isInteger(id) || id <= 0) {
                return;
            }
            const form = modFiles.querySelector('#modpress-file-modal form');
            if (!form) {
                return;
            }
            const existing = Array.from(
                form.querySelectorAll('input[name="' + name + '"]'),
            ).some((input) => String(input.value) === String(id));
            if (existing) {
                return;
            }
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(id);
            form.appendChild(input);
        };
        /**
         * Gets the next available file index within the given accordion.
         * @param {HTMLElement} accordion The accordion element containing file items.
         * @returns {number} The next available file index.
         * @since 1.0.0
         */
        const getNextFileIndex = (accordion) => {
            let highest = -1;
            accordion.querySelectorAll('.modpress-file-item').forEach((item) => {
                const index = Number.parseInt(String(item.dataset.fileIndex || ''), 10);
                if (Number.isInteger(index) && index > highest) {
                    highest = index;
                }
            });
            return highest + 1;
        };
        /**
         * Builds a file row element for the file accordion.
         * @param {Object} file The file data object.
         * @param {number|null} index The index to use for the file row, or null to auto-generate.
         * @returns {HTMLElement|null} The constructed file row element or null if failed.
         * @since 1.0.0
         */
        const buildFileRow = (file = {}, index = null) => {
            const accordion = modFiles.querySelector('#modpress-file-accordion');
            const template = modFiles.querySelector('#modpress-file-template');
            if (!accordion || !template || !template.content || !template.content.firstElementChild) {
                return null;
            }

            const item = template.content.firstElementChild.cloneNode(true);
            const fileIndex = Number.isInteger(index) ? index : getNextFileIndex(accordion);
            item.dataset.fileIndex = String(fileIndex);

            const collapseId = 'modpress-file-collapse-' + fileIndex;
            const headerButton = item.querySelector('.accordion-button');
            const collapse = item.querySelector('.accordion-collapse');
            if (headerButton) {
                headerButton.setAttribute('data-bs-target', '#' + collapseId);
                headerButton.setAttribute('aria-controls', collapseId);
            }
            if (collapse) {
                collapse.id = collapseId;
                collapse.setAttribute('data-bs-parent', '#modpress-file-accordion');
            }

            const postId = item.querySelector('input[name="files[template][post_id]"]');
            if (postId) {
                postId.name = 'files[' + fileIndex + '][post_id]';
                postId.value = String(file.post_id || 0);
            }

            const nameField = item.querySelector('.modpress-file-logical-name');
            if (nameField) {
                nameField.name = 'files[' + fileIndex + '][name]';
                nameField.value = typeof file.name === 'string' ? file.name : '';
                nameField.id = 'modpress-file-logical-name-' + fileIndex;
            }

            const categoryField = item.querySelector('.modpress-file-category');
            if (categoryField) {
                categoryField.name = 'files[' + fileIndex + '][category]';
                categoryField.id = 'modpress-file-category-' + fileIndex;
            }

            const statusField = item.querySelector('.modpress-file-status');
            if (statusField) {
                statusField.name = 'files[' + fileIndex + '][status]';
                statusField.id = 'modpress-file-status-' + fileIndex;
            }

            const descriptionField = item.querySelector('.modpress-file-description');
            if (descriptionField) {
                descriptionField.name = 'files[' + fileIndex + '][description]';
                descriptionField.value = typeof file.description === 'string' ? file.description : '';
            }

            const title = item.querySelector('[data-modpress-file-title]');
            if (title) {
                title.textContent = typeof file.name === 'string' && file.name
                    ? file.name
                    : 'New File';
            }
            nameField?.addEventListener('input', () => {
                if (title) {
                    title.textContent = nameField.value || 'New File';
                }
            });

            const versionsAccordion = item.querySelector('#modpress-file-versions-accordion');
            if (versionsAccordion) {
                versionsAccordion.id = 'modpress-file-versions-accordion-' + fileIndex;
            }

            const addVersionButton = item.querySelector('[data-modpress-file-version-add]');
            addVersionButton?.addEventListener('click', (event) => {
                event.preventDefault();
                buildFileVersionRow({ type: 'internal' }, null, fileIndex, versionsAccordion);
            });

            const versions = Array.isArray(file.versions) ? file.versions : [];
            versions.forEach((version, versionIndex) => {
                buildFileVersionRow(version, versionIndex, fileIndex, versionsAccordion);
            });

            item.querySelector('.modpress-file-remove')?.addEventListener('click', (event) => {
                event.preventDefault();
                registerDeletedRelationshipId('deleted_file_ids[]', postId?.value);
                item.remove();
            });

            accordion.appendChild(item);
            setSelectValue(
                item.querySelector('.modpress-file-category'),
                Array.isArray(file.category)
                    ? String(file.category[0] || '').trim()
                    : String(file.category || '').trim(),
            );
            setSelectValue(
                item.querySelector('.modpress-file-status'),
                Array.isArray(file.status)
                    ? String(file.status[0] || 'active').trim()
                    : String(file.status || 'active').trim(),
            );
            return item;
        };
        /**
         * Gets the next available file version index within the given accordion.
         * @param {HTMLElement} accordion The accordion element containing file version items.
         * @returns {number} The next available file version index.
         * @since 1.0.0
         */
        const getNextFileVersionIndex = (accordion) => {
            let highest = -1;
            accordion.querySelectorAll('.modpress-file-version-item').forEach((item) => {
                const index = Number.parseInt(String(item.dataset.fileVersionIndex || ''), 10);
                if (Number.isInteger(index) && index > highest) {
                    highest = index;
                }
            });
            return highest + 1;
        };

        const syncVisibleWhenFields = (scope) => {
            if (!scope) {
                return;
            }

            scope.querySelectorAll('[data-visible-when-field]').forEach((field) => {
                const controlField = String(field.dataset.visibleWhenField || '').trim();
                const expectedValue = String(field.dataset.visibleWhenValue || '');
                const control = scope.querySelector(`[name$="[${controlField}]"]`);
                const actualValue = String(control?.value ?? '').trim();
                const isVisible = actualValue === expectedValue;

                field.hidden = !isVisible;
                field.style.display = isVisible ? '' : 'none';
                field.querySelectorAll('input, select, textarea, button').forEach((input) => {
                    input.disabled = !isVisible;
                });
            });
        };

        const syncInternalProviderFields = (locationItem) => {
            if (!locationItem) {
                return;
            }

            const providerField = locationItem.querySelector('.modpress-file-location-provider');
            let provider = String(providerField?.value || '').trim();
            if (!provider && providerField?.selectedOptions?.length) {
                provider = String(providerField.selectedOptions[0]?.value || '').trim();
            }
            if (provider === '' || provider === 'attachment') {
                provider = 'wp-attachment';
            }
            const attachmentPanel = locationItem.querySelector(
                '[data-file-location-provider-internal-attachment]',
            );

            if (provider === 'wp-attachment') {
                attachmentPanel?.classList.remove('d-none');
            } else {
                attachmentPanel?.classList.add('d-none');
            }

            attachmentPanel?.querySelectorAll('input, select, textarea, button').forEach((field) => {
                field.disabled = provider !== 'wp-attachment';
            });
        };

        const updateExternalHostUrl = (select) => {
            if (!(select instanceof HTMLSelectElement)) {
                return;
            }

            const location = select.closest('.modpress-file-location-external');
            if (!location) {
                return;
            }

            const hostUrl = location.querySelector('[data-modpress-file-location-host-url="true"]');
            if (!hostUrl) {
                return;
            }

            const selectedOption = select.options[select.selectedIndex] || null;
            if (!selectedOption) {
                hostUrl.textContent = '';
                return;
            }

            hostUrl.textContent =
                String(selectedOption.getAttribute('data-host-url')
                    || selectedOption.getAttribute('data-mp-url')
                    || selectedOption.dataset?.hostUrl
                    || selectedOption.dataset?.mpUrl
                    || '').trim();
        };

        /**
         * Builds a file version row element.
         * @param {Object} file
         * @param {number|null} index
         * @param {number} fileIndex
         * @param {HTMLElement|null} targetAccordion
         * @returns {HTMLElement|null} The constructed file version row element or null if failed.
         * @since 1.0.0
         */
        const buildFileVersionRow = (file = {}, index = null, fileIndex = 0, targetAccordion = null) => {
            const accordion = targetAccordion
                || modFiles.querySelector('#modpress-file-versions-accordion');
            const fileItem = targetAccordion?.closest('.modpress-file-item') || null;
            const template = fileItem?.querySelector('#modpress-file-version-template')
                || modFiles.querySelector('#modpress-file-version-template');
            if (!accordion || !template || !template.content || !template.content.firstElementChild) {
                return null;
            }

            const item = template.content.firstElementChild.cloneNode(true);
            const rowIndex = Number.isInteger(index) ? index : getNextFileVersionIndex(accordion);
            item.dataset.fileVersionIndex = String(rowIndex);

            const collapseId = 'modpress-file-version-collapse-' + fileIndex + '-' + rowIndex;
            const headerButton = item.querySelector('.accordion-button');
            const collapse = item.querySelector('.accordion-collapse');
            if (headerButton) {
                headerButton.setAttribute('data-bs-target', '#' + collapseId);
                headerButton.setAttribute('aria-controls', collapseId);
            }
            if (collapse) {
                collapse.id = collapseId;
                collapse.setAttribute('data-bs-parent', '#' + accordion.id);
            }

            const postId = item.querySelector('input[name="files[template][versions][template][post_id]"]');
            if (postId) {
                postId.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][post_id]';
                postId.value = String(file.post_id || 0);
            }

            const nameField = item.querySelector('.modpress-file-version-name');
            if (nameField) {
                nameField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][name]';
                nameField.value = typeof file.name === 'string' ? file.name : '';
            }

            const versionField = item.querySelector('.modpress-file-version-value');
            if (versionField) {
                versionField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][version]';
                versionField.value = typeof file.version === 'string' ? file.version : '';
            }

            const descriptionField = item.querySelector('.modpress-file-version-description');
            if (descriptionField) {
                descriptionField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][description]';
                descriptionField.value = typeof file.description === 'string' ? file.description : '';
            }

            const currentField = item.querySelector('.modpress-file-version-current');
            if (currentField) {
                currentField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][is_current]';
                currentField.checked = file.is_current === true;
            }

            const locationRepeater = item.querySelector('[data-modpress-location-repeater]');
            const locationTemplate = item.querySelector('template[data-modpress-file-location-template]');
            const buildLocationRow = (location = {}, locationIndex = null) => {
                if (!locationRepeater || !locationTemplate || !locationTemplate.content || !locationTemplate.content.firstElementChild) {
                    return null;
                }
                let nextLocationIndex = 0;
                if (Number.isInteger(locationIndex)) {
                    nextLocationIndex = locationIndex;
                } else {
                    let highest = -1;
                    locationRepeater.querySelectorAll('.modpress-file-location-item').forEach((locationItem) => {
                        const index = Number.parseInt(String(locationItem.dataset.locationIndex || ''), 10);
                        if (Number.isInteger(index) && index > highest) {
                            highest = index;
                        }
                    });
                    nextLocationIndex = highest + 1;
                }

                const locationItem = locationTemplate.content.firstElementChild.cloneNode(true);
                locationItem.dataset.locationIndex = String(nextLocationIndex);
                const prefix = 'files[' + fileIndex + '][versions][' + rowIndex + '][locations][' + nextLocationIndex + ']';

                const postId = locationItem.querySelector('input[name*="[post_id]"]');
                if (postId) {
                    postId.name = prefix + '[post_id]';
                    postId.value = String(location.post_id || 0);
                }
                const nameField = locationItem.querySelector('.modpress-file-location-name');
                if (nameField) {
                    nameField.name = prefix + '[name]';
                    nameField.value = typeof location.name === 'string' ? location.name : '';
                }
                const typeField = locationItem.querySelector('.modpress-file-location-type');
                if (typeField) {
                    typeField.name = prefix + '[location_type]';
                    typeField.value = location.location_type === 'external' ? 'external' : 'internal';
                    typeField.id = 'modpress-file-location-type-' + fileIndex + '-' + rowIndex + '-' + nextLocationIndex;
                    typeField.addEventListener('change', () => syncVisibleWhenFields(locationItem));
                    typeField.addEventListener('changed.bs.select', () => syncVisibleWhenFields(locationItem));
                }
                const enabledField = locationItem.querySelector('.modpress-file-location-enabled');
                if (enabledField) {
                    enabledField.name = prefix + '[enabled]';
                    enabledField.checked = location.enabled !== false;
                }
                const primaryField = locationItem.querySelector('.modpress-file-location-primary');
                if (primaryField) {
                    primaryField.name = prefix + '[primary]';
                    primaryField.checked = location.primary === true;
                }
                const providerField = locationItem.querySelector('.modpress-file-location-provider');
                if (providerField) {
                    providerField.name = prefix + '[internal][provider]';
                    const configuredProvider = typeof location.provider === 'string'
                        ? location.provider.trim()
                        : '';
                    providerField.value = !configuredProvider
                        || configuredProvider === 'attachment'
                        ? 'wp-attachment'
                        : configuredProvider;
                    providerField.id = 'modpress-file-location-internal-provider-' + fileIndex + '-' + rowIndex + '-' + nextLocationIndex;
                    providerField.addEventListener('change', () => syncInternalProviderFields(locationItem));
                    providerField.addEventListener('changed.bs.select', () => syncInternalProviderFields(locationItem));
                }
                const attachmentWrapper = locationItem.querySelector('[data-modpress-media-wrapper="true"]');
                if (attachmentWrapper) {
                    const attachmentField = attachmentWrapper.querySelector(
                        '[data-media-field="true"][type="hidden"]',
                    ) || attachmentWrapper.querySelector('[data-media-field="true"]');
                    const attachmentUrlField = attachmentWrapper.querySelector(
                        '[data-modpress-media-url-field="true"]',
                    );
                    const attachmentRemoveButton = attachmentWrapper.querySelector(
                        '[data-modpress-media-remove]',
                    );

                    if (attachmentField) {
                        attachmentField.name = prefix + '[attachment_id]';
                        attachmentField.id = 'modpress-file-location-attachment-' + fileIndex + '-' + rowIndex + '-' + nextLocationIndex;
                        attachmentField.value = location.attachment_id ? String(location.attachment_id) : '';
                        attachmentField.classList.add('modpress-file-location-attachment');
                    }

                    if (attachmentUrlField) {
                        attachmentUrlField.name = prefix + '[attachment_url]';
                        attachmentUrlField.id = 'modpress-file-location-attachment-url-' + fileIndex + '-' + rowIndex + '-' + nextLocationIndex;
                        attachmentUrlField.classList.add('modpress-file-location-attachment');
                        if (/^\d+$/.test(String(location.attachment_id || ''))
                            && typeof window.wp?.media?.attachment === 'function') {
                            const attachment = window.wp.media.attachment(location.attachment_id);
                            attachment.fetch({
                                success: (model) => {
                                    const url = model?.attributes?.url || '';
                                    if (url) {
                                        attachmentUrlField.value = url;
                                    }
                                },
                            });
                        }
                    }

                    if (attachmentRemoveButton) {
                        attachmentRemoveButton.classList.toggle(
                            'd-none',
                            !location.attachment_id,
                        );
                    }
                }
                const hostField = locationItem.querySelector('.modpress-file-location-host');
                if (hostField) {
                    hostField.name = prefix + '[host_id]';
                    hostField.id = 'modpress-file-location-host-' + fileIndex + '-' + rowIndex + '-' + nextLocationIndex;
                    const hostValue = location.host_id ? String(location.host_id) : '';
                    hostField.value = hostValue;
                    hostField.addEventListener('change', () => updateExternalHostUrl(hostField));
                    hostField.addEventListener('changed.bs.select', () => updateExternalHostUrl(hostField));
                    refreshSelect(hostField);
                    updateExternalHostUrl(hostField);
                }
                const urlField = locationItem.querySelector('.modpress-file-location-url');
                if (urlField) {
                    urlField.name = prefix + '[url]';
                    urlField.value = typeof location.url === 'string' ? location.url : '';
                }
                locationItem.querySelector('.modpress-file-location-remove')?.addEventListener('click', (event) => {
                    event.preventDefault();
                    registerDeletedRelationshipId('deleted_location_ids[]', postId?.value);
                    locationItem.remove();
                });
                locationRepeater.appendChild(locationItem);
                refreshSelect(typeField);
                refreshSelect(providerField);
                refreshSelect(hostField);
                syncVisibleWhenFields(locationItem);
                syncInternalProviderFields(locationItem);
                return locationItem;
            };

            const locationAddButton = item.querySelector('[data-modpress-file-location-add]');
            if (locationAddButton) {
                locationAddButton.addEventListener('click', (event) => {
                    event.preventDefault();
                    buildLocationRow({ location_type: 'internal', enabled: true, primary: false });
                });
            }
            const locations = Array.isArray(file.locations) ? file.locations : [];
            locations.forEach((location, locationIndex) => buildLocationRow(location, locationIndex));

            const hostField = item.querySelector('.modpress-file-version-host');
            if (hostField) {
                hostField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][host_id]';
                hostField.id = 'modpress-file-version-host-' + rowIndex;
                if (file.host_id !== undefined && file.host_id !== null) {
                    hostField.value = String(file.host_id);
                }
                refreshSelect(hostField);
            }

            const urlField = item.querySelector('.modpress-file-version-url-suffix');
            if (urlField) {
                urlField.name = 'files[' + fileIndex + '][versions][' + rowIndex + '][url_suffix]';
                urlField.value = typeof file.url_suffix === 'string' ? file.url_suffix : '';
            }

            const title = item.querySelector('[data-modpress-file-version-title]');
            if (title) {
                title.textContent = file.version ? String(file.version) : (file.name ? String(file.name) : 'New Version');
            }
            const updateTitle = () => {
                if (title) {
                    title.textContent = versionField?.value || nameField?.value || 'New Version';
                }
            };
            nameField?.addEventListener('input', updateTitle);
            versionField?.addEventListener('input', updateTitle);

            item.querySelector('.modpress-file-version-remove')?.addEventListener('click', (event) => {
                event.preventDefault();
                registerDeletedRelationshipId('deleted_version_ids[]', postId?.value);
                item.remove();
            });

            accordion.appendChild(item);
            return item;
        };
        /**
         * Hydrates the file version modal with data from the trigger element.
         * @param {HTMLElement} modal
         * @param {HTMLElement} trigger
         * @returns {void}
         * @since 1.0.0
         */
        const hydrateFileVersionModal = (modal, trigger) => {
            const parentId = String(trigger.dataset.modpressFileId || '0');
            const parentTitle = String(trigger.dataset.modpressFileTitle || 'File');
            let files = [];
            try {
                files = JSON.parse(trigger.dataset.modpressFiles || '[]');
            } catch (error) {
                files = [];
            }
            if (!Array.isArray(files) || files.length === 0) {
                let versions = [];
                try {
                    versions = JSON.parse(trigger.dataset.modpressFileVersions || '[]');
                } catch (error) {
                    versions = [];
                }
                files = [{
                    post_id: String(trigger.dataset.modpressFileLogicalId || '0'),
                    name: String(trigger.dataset.modpressFileLogicalName || ''),
                    versions: Array.isArray(versions) ? versions : [],
                }];
            }

            const parentInput = modal.querySelector('input[name="modpress_file_id"]');
            const title = modal.querySelector('[data-modpress-file-modal-title]');
            const modField = modal.querySelector('[data-modpress-file-mod-field]');
            const accordion = modal.querySelector('#modpress-file-accordion');
            if (parentInput) {
                parentInput.value = parentId;
            }
            if (title) {
                title.textContent = parentTitle;
            }
            modField?.classList.add('d-none');
            if (!accordion) {
                return;
            }
            accordion.innerHTML = '';
            files.forEach((file, index) => buildFileRow(file, index));
        };
        /**
         * Hydrates the file version modal with data from the trigger element.
         * @param {HTMLElement} modal
         * @param {HTMLElement} trigger
         * @returns {void}
         * @since 1.0.0
         */
        modFiles.querySelectorAll('.modpress-file-location-host').forEach((hostField) => {
            updateExternalHostUrl(hostField);
        });

        document.addEventListener('change', (event) => {
            const hostField = event.target.closest('.modpress-file-location-host');
            if (hostField) {
                updateExternalHostUrl(hostField);
            }
        });

        document.addEventListener('changed.bs.select', (event) => {
            const hostField = event.target.closest('.modpress-file-location-host');
            if (hostField) {
                updateExternalHostUrl(hostField);
            }
        });

        modFiles.addEventListener('change', (event) => {
            const typeField = event.target.closest('.modpress-file-location-type');
            if (!typeField) {
                const providerField = event.target.closest('.modpress-file-location-provider');
                if (providerField) {
                    const locationItem = providerField.closest('.modpress-file-location-item');
                    syncInternalProviderFields(locationItem);
                }
                return;
            }
            const locationItem = typeField.closest('.modpress-file-location-item');
            syncVisibleWhenFields(locationItem);
        });
        /**
         * Handles the change event for the file location type.
         * @param {Event} event
         * @returns {void}
         * @since 1.0.0
         */
        modFiles.addEventListener('changed.bs.select', (event) => {
            const typeField = event.target.closest('.modpress-file-location-type');
            if (!typeField) {
                const providerField = event.target.closest('.modpress-file-location-provider');
                if (providerField) {
                    const locationItem = providerField.closest('.modpress-file-location-item');
                    syncInternalProviderFields(locationItem);
                }
                return;
            }
            const locationItem = typeField.closest('.modpress-file-location-item');
            syncVisibleWhenFields(locationItem);
        });
        /**
         * Handles the click event for adding new files or file versions.
         * @param {Event} event
         * @returns {void}
         * @since 1.0.0
         */
        modFiles.addEventListener('click', (event) => {
            if (event.target.closest('[data-modpress-file-add]')) {
                event.preventDefault();
                buildFileRow({ type: 'internal' });
            }
            if (event.target.closest('[data-modpress-file-version-add]') &&
                !event.target.closest('.modpress-file-item')) {
                event.preventDefault();
                buildFileRow({ type: 'internal' });
            }
        });
        /**
         * Handles the show event for the file modal.
         * @param {Event} event
         * @returns {void}
         * @since 1.0.0
         */
        const fileModal = modFiles.querySelector('#modpress-file-modal');
        fileModal?.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const deleteForm = fileModal.querySelector('form');
            deleteForm?.querySelectorAll(
                'input[name="deleted_file_ids[]"], input[name="deleted_version_ids[]"], input[name="deleted_location_ids[]"]',
            ).forEach((input) => input.remove());
            const modField = fileModal.querySelector('[data-modpress-file-mod-field]');
            if (trigger?.matches('[data-modpress-file-modal-new]')) {
                const parentInput = fileModal.querySelector('input[name="modpress_file_id"]');
                const title = fileModal.querySelector('[data-modpress-file-modal-title]');
                const accordion = fileModal.querySelector('#modpress-file-accordion');
                if (parentInput) {
                    parentInput.value = '0';
                }
                if (title) {
                    title.textContent = 'New Files';
                }
                if (accordion) {
                    accordion.innerHTML = '';
                }
                modField?.classList.remove('d-none');
                return;
            }
            if (trigger?.matches('[data-modpress-file-id]')) {
                modField?.classList.add('d-none');
                hydrateFileVersionModal(fileModal, trigger);
            }
        });
    })();
})();
