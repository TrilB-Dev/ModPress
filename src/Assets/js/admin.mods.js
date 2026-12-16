/**
  * Mod Manager JS
  *
  * @package: ModPress
  * @subpackage: Admin\Manager\Mods
  * @version 1.0.0
  * @since 1.0.0
  */
(() => {
    console.info('[ModPress] admin.mods.js: loaded');
    /**
     * Independent Mod Type visibility fallback.
     * This runs outside the shared and Mods-page blocks so it cannot be bypassed
     * by unrelated Mod Manager initialization.
     */
    const initDynamicModGroupFallback = () => {
        const fields = Array.from(document.querySelectorAll('.modpress-dynamic-group-field'));
        const modType = document.getElementById('modpress-mod-type');
        console.info('[ModPress] dynamic group fallback: init', {
            fieldCount: fields.length,
            modTypeId: modType?.id || null,
            modTypeName: modType?.name || null,
            modTypeValue: modType?.value || null,
        });

        if (!fields.length) {
            return;
        }

        const sync = () => {
            const selectedValues = modType
                ? Array.from(modType.selectedOptions || []).map((option) => String(option.value || '').trim())
                : [];
            if (!selectedValues.length && modType && String(modType.value || '').trim()) {
                selectedValues.push(String(modType.value).trim());
            }
            const selectedLabels = modType
                ? Array.from(modType.selectedOptions || []).map((option) => String(option.textContent || '').trim())
                : [];

            console.info('[ModPress] dynamic group fallback: sync', { selectedValues, selectedLabels });
            fields.forEach((field) => {
                const parentName = String(field.dataset.modpressParentGroup || '').trim();
                let entries = [];
                try {
                    entries = JSON.parse(field.dataset.modpressParentEntries || '[]');
                } catch (error) {
                    console.error('[ModPress] dynamic group fallback: invalid entries', {
                        group: String(field.dataset.modpressGroupTaxonomy || ''),
                        error: error instanceof Error ? error.message : String(error),
                    });
                }

                const normalizedEntries = entries.map((entry) => String(entry).trim()).filter(Boolean);
                let shouldShow = !parentName || !normalizedEntries.length;
                if (parentName && normalizedEntries.length) {
                    shouldShow = selectedValues.some((value) => normalizedEntries.includes(value))
                        || selectedLabels.some((label) => normalizedEntries.includes(label));
                }

                console.info('[ModPress] dynamic group fallback: field', {
                    group: String(field.dataset.modpressGroupTaxonomy || ''),
                    parentName,
                    entries: normalizedEntries,
                    shouldShow,
                });
                field.classList.toggle('d-none', !shouldShow);
            });
        };

        if (modType && modType.dataset.modpressFallbackBound !== 'true') {
            modType.dataset.modpressFallbackBound = 'true';
            modType.addEventListener('change', () => {
                console.info('[ModPress] dynamic group fallback: native change');
                sync();
            });
            modType.addEventListener('changed.bs.select', () => {
                console.info('[ModPress] dynamic group fallback: bootstrap change');
                sync();
            });
        }
        sync();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDynamicModGroupFallback, { once: true });
    } else {
        initDynamicModGroupFallback();
    }
    window.requestAnimationFrame(() => initDynamicModGroupFallback());
    window.setTimeout(() => initDynamicModGroupFallback(), 250);
    /**
     * Global / shared script setup
     *
     * These helpers are reused across the Mod Manager and should remain outside
     * page-specific blocks so shared logic is easy to find.
     * @since 1.0.0
     */
    const modManagerRoot = document.querySelectorAll('.modpress-mod-manager, .modpress-mods-page');
    modManagerRoot && (() => {
        /**
         * Synchronizes the mod manager tabs with their corresponding tab panes.
         * Ensures that clicking on a tab updates the active tab and its corresponding pane.
         * @since 1.0.0
         */
        const syncModManagerTabs = () => {
            const managerRoot = document.querySelector('.modpress-mod-manager-tab-content');
            if (!managerRoot) {
                return;
            }

            const syncGroupTabActions = () => {
                managerRoot.querySelectorAll('#modpress-group-tabs .group-nav-item').forEach((item) => {
                    const tab = item.querySelector('.nav-link');
                    const actions = item.querySelector('.modpress-tab-actions');
                    if (!tab || !actions) {
                        return;
                    }

                    const isActive = tab.classList.contains('active');
                    const isFocused = item.contains(document.activeElement);
                    item.classList.toggle('is-active', isActive);
                    item.classList.toggle('is-focused', !isActive && isFocused);
                    tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    const isVisible = isActive || isFocused;
                    actions.hidden = !isVisible;
                    actions.style.display = isVisible ? 'flex' : 'none';
                });
            };

            const tabs = managerRoot.querySelectorAll('[data-bs-toggle="tab"]');
            managerRoot.querySelectorAll('#modpress-group-tabs').forEach((groupTabs) => {
                groupTabs.addEventListener('focusin', syncGroupTabActions);
                groupTabs.addEventListener('focusout', () => {
                    window.requestAnimationFrame(syncGroupTabActions);
                });
            });
            tabs.forEach((tab) => {
                const targetSelector = tab.getAttribute('data-bs-target');
                if (!targetSelector || tab.dataset.modpressTabBound === 'true') {
                    return;
                }

                tab.dataset.modpressTabBound = 'true';
                tab.addEventListener('shown.bs.tab', syncGroupTabActions);
                tab.addEventListener('click', () => {
                    const pane = managerRoot.querySelector(targetSelector);
                    if (!pane) {
                        return;
                    }

                    managerRoot.querySelectorAll('[data-bs-toggle="tab"]').forEach((link) => {
                        const isActive = link === tab;
                        link.classList.toggle('active', isActive);
                        link.closest('.group-nav-item')?.classList.toggle('is-active', isActive);
                        link.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        if (isActive) {
                            link.setAttribute('aria-current', 'page');
                        } else {
                            link.removeAttribute('aria-current');
                        }
                    });

                    managerRoot.querySelectorAll('.tab-pane').forEach((panel) => {
                        const isActivePane = panel === pane;
                        panel.classList.toggle('show', isActivePane);
                        panel.classList.toggle('active', isActivePane);
                    });
                    syncGroupTabActions();
                });
            });
            syncGroupTabActions();
        };
        syncModManagerTabs();
        /**
         * Converts a string into a URL-friendly slug.
         * 
         * @param {string} value The string to slugify.
         * @returns {string} The slugified string.
         * @since 1.0.0
         */
        const slugifyTitle = (value = '') => String(value || '')
            .trim()
            .toLowerCase()
            .replace(/&/g, ' and ')
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .replace(/^-|-$/g, '');
        /**
         * Synchronizes the mod slug field based on the title field.
         * 
         * @param {HTMLElement} titleField The title input field.
         * @since 1.0.0
         */
        const syncModSlugFromTitle = (titleField = document.querySelector('[name="post_title"], #modpress-mod-title')) => {
            if (!titleField) {
                return;
            }

            const slugField = document.querySelector('[name="post_name"], #modpress-mod-slug');
            if (!slugField) {
                return;
            }

            const nextSlug = slugifyTitle(titleField.value);
            if (!nextSlug) {
                return;
            }

            const autoGenerated = slugField.dataset.modpressAutoGenerated === 'true';
            const hasManualValue = String(slugField.value || '').trim() !== '' && !autoGenerated;

            if (!hasManualValue) {
                slugField.value = nextSlug;
                slugField.dataset.modpressAutoGenerated = 'true';
            }
        };
        const setModalFieldValue = (modal, name, value) => {
            if (!modal || !name) {
                return;
            }
            const field = modal.querySelector('[name="' + name + '"]');
            if (field) {
                field.value = value || '';
            }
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
            const preview = wrapper?.querySelector('[data-modpress-media-preview-container]');
            const previewImage = wrapper?.querySelector('[data-modpress-media-preview-image]');
            preview?.classList.toggle('d-none', !value);
            if (previewImage) {
                previewImage.src = value || '';
            }
        };
        const resetTaxonomyModal = (modal, type) => {
            if (!modal) {
                return;
            }

            const fieldsByType = {
                file_type: ['modpress-file-types-term-id', 'modpress-file-types-name', 'modpress-file-types-slug', 'modpress-file-types-description'],
                file_host: ['modpress-file-hosts-term-id', 'modpress-file-hosts-name', 'modpress-file-hosts-slug', 'modpress-file-hosts-description', 'modpress-file-hosts-url'],
                changelog_category: ['modpress-changelog-category-term-id', 'modpress-changelog-category-name', 'modpress-changelog-category-slug', 'modpress-changelog-category-description', 'modpress-changelog-category-color'],
            };
            const titlesByType = {
                file_type: 'Add File Type',
                file_host: 'Add File Host',
                changelog_category: 'Add Changelog Category',
            };

            (fieldsByType[type] || []).forEach((fieldName) => setModalFieldValue(modal, fieldName, ''));
            if (type === 'file_type') {
                setModalMediaValue(modal, 'modpress-file-types-image', '');
            }
            if (type === 'file_host') {
                setModalMediaValue(modal, 'modpress-file-hosts-logo', '');
            }

            const title = modal.querySelector('.modal-title');
            if (title) {
                title.textContent = titlesByType[type] || '';
            }
        };
        const populateTaxonomyModal = (button) => {
            if (!button) {
                return;
            }
            const targetSelector = button.getAttribute('data-bs-target');
            if (!targetSelector) {
                return;
            }
            const modal = document.querySelector(targetSelector);
            if (!modal) {
                return;
            }

            const type = button.dataset.modpressTaxonomyEdit;
            if (type === 'file_type') {
                setModalFieldValue(modal, 'modpress-file-types-term-id', button.dataset.termId || '0');
                setModalFieldValue(modal, 'modpress-file-types-name', button.dataset.termName || '');
                setModalFieldValue(modal, 'modpress-file-types-slug', button.dataset.termSlug || '');
                setModalFieldValue(modal, 'modpress-file-types-description', button.dataset.termDescription || '');
                setModalMediaValue(modal, 'modpress-file-types-image', button.dataset.termImage || '');
            } else if (type === 'file_host') {
                setModalFieldValue(modal, 'modpress-file-hosts-term-id', button.dataset.termId || '0');
                setModalFieldValue(modal, 'modpress-file-hosts-name', button.dataset.termName || '');
                setModalFieldValue(modal, 'modpress-file-hosts-slug', button.dataset.termSlug || '');
                setModalFieldValue(modal, 'modpress-file-hosts-description', button.dataset.termDescription || '');
                setModalFieldValue(modal, 'modpress-file-hosts-url', button.dataset.termUrl || '');
                setModalMediaValue(modal, 'modpress-file-hosts-logo', button.dataset.termImage || '');
            } else if (type === 'changelog_category') {
                setModalFieldValue(modal, 'modpress-changelog-category-term-id', button.dataset.termId || '0');
                setModalFieldValue(modal, 'modpress-changelog-category-name', button.dataset.termName || '');
                setModalFieldValue(modal, 'modpress-changelog-category-slug', button.dataset.termSlug || '');
                setModalFieldValue(modal, 'modpress-changelog-category-description', button.dataset.termDescription || '');
                setModalFieldValue(modal, 'modpress-changelog-category-color', button.dataset.termColor || '#ffffff');
            }

            const title = modal.querySelector('.modal-title');
            if (title) {
                const labelByType = {
                    file_type: 'File Type',
                    file_host: 'File Host',
                    changelog_category: 'Changelog Category',
                };
                title.textContent = button.dataset.termId
                    ? 'Edit ' + (labelByType[type] || '')
                    : 'Add ' + (labelByType[type] || '');
            }
        };
        document.addEventListener('click', (event) => {
            const resetButton = event.target.closest('[data-modpress-taxonomy-reset]');
            if (resetButton) {
                const modal = document.querySelector(resetButton.getAttribute('data-bs-target'));
                resetTaxonomyModal(modal, resetButton.dataset.modpressTaxonomyReset);
                return;
            }

            const editButton = event.target.closest('[data-modpress-taxonomy-edit]');
            if (editButton) {
                populateTaxonomyModal(editButton);
            }
        });
        /**
         * Handle input and change events for various elements.
         *
         * This section listens for input and change events on the document and triggers
         * appropriate synchronization functions based on the target element.
         *
         * @returns {void}
         * @since 1.0.0
         */
        document.addEventListener('input', (event) => {
            const target = event.target;

            if (target.matches('[name="post_title"], #modpress-mod-title')) {
                syncModSlugFromTitle(target);
            }

            if (target.matches('[name="post_name"], #modpress-mod-slug')) {
                target.dataset.modpressAutoGenerated = 'false';
            }
        });
        syncModSlugFromTitle();
    })();
    /**
     * Mods Page
     * 
     * This script handles the functionality for the Mods page.
     * @since 1.0.0
     */
    const modsPage = document.querySelector('.modpress-mods-page');
    modsPage && (() => {
        /**
         * Finds the parent control for a given mod group.
         *
         * @param {string} parentName The name of the parent control.
         * @returns {HTMLElement|null} The parent control element if found, otherwise null.
         * @since 1.0.0
         */
        const findModGroupParentControl = (parentName = '') => {
            const normalizedName = String(parentName || '').trim();
            console.info('[ModPress] findModGroupParentControl: start', { normalizedName });
            if (!normalizedName) {
                console.warn('[ModPress] findModGroupParentControl: missing parent name');
                return null;
            }
            const candidateIds = [
                normalizedName,
                normalizedName.replace(/_/g, '-'),
                normalizedName.replace(/-/g, '_'),
            ];
            if (normalizedName === 'mod_type') {
                candidateIds.push('modpress-mod-type', 'modpress_mod_type');
            }
            console.info('[ModPress] findModGroupParentControl: candidate IDs', { candidateIds });
            const byId = candidateIds
                .map((candidateId) => document.getElementById(candidateId))
                .find((element) => Boolean(element));
            if (byId) {
                console.info('[ModPress] findModGroupParentControl: found by ID', {
                    id: byId.id,
                    name: byId.name,
                    value: byId.value,
                });
                return byId;
            }

            const candidateNames = new Set([
                normalizedName,
                normalizedName.replace(/_/g, '-'),
                normalizedName.replace(/-/g, '_'),
                normalizedName + '[]',
                normalizedName.replace(/_/g, '-') + '[]',
                normalizedName.replace(/-/g, '_') + '[]',
            ]);
            if (normalizedName === 'mod_type') {
                candidateNames.add('modpress_type');
                candidateNames.add('modpress_type[]');
            }
            console.info('[ModPress] findModGroupParentControl: candidate names', {
                candidateNames: Array.from(candidateNames),
            });

            const foundByName = Array.from(document.querySelectorAll('select, input'))
                .find((control) => candidateNames.has(String(control.name || '').trim()) || candidateNames.has(String(control.id || '').trim())) || null;
            console.info('[ModPress] findModGroupParentControl: fallback result', foundByName ? {
                id: foundByName.id,
                name: foundByName.name,
                value: foundByName.value,
            } : null);
            return foundByName;
        };
        /**
         * Retrieves the values of the parent control for a given mod group.
         *
         * @param {HTMLElement} control The parent control element.
         * @returns {string[]} The selected values of the parent control.
         *
         * @since 1.0.0
         */
        const getModGroupParentValues = (control) => {
            if (!control) {
                console.warn('[ModPress] getModGroupParentValues: control missing');
                return [];
            }
            let values = [];
            if (control instanceof HTMLSelectElement) {
                if (control.multiple) {
                    values = Array.from(control.selectedOptions || [])
                        .map((option) => String(option.value || '').trim())
                        .filter((value) => value !== '');
                } else {
                    values = String(control.value || '').trim() !== ''
                        ? [String(control.value).trim()]
                        : [];
                }
            } else if (control instanceof HTMLInputElement && (control.type === 'checkbox' || control.type === 'radio')) {
                values = control.checked && String(control.value || '').trim() !== ''
                    ? [String(control.value).trim()]
                    : [];
            } else {
                values = String(control.value || '').trim() !== ''
                    ? [String(control.value).trim()]
                    : [];
            }
            console.info('[ModPress] getModGroupParentValues', {
                id: control.id,
                name: control.name,
                multiple: control instanceof HTMLSelectElement ? control.multiple : false,
                values,
            });
            return values;
        };
        /**
         * Synchronizes the visibility of mod group fields based on their parent control values.
         *
         * @event {Event} event The event object.
         * @param {HTMLElement} field The mod group field element being synchronized.
         * @returns {void}
         * @since 1.0.0
         */
        const syncModGroupVisibility = () => {
            console.info('[ModPress] syncModGroupVisibility: running');
            document.querySelectorAll('.modpress-dynamic-group-field').forEach((field) => {
                const parentName = String(field.dataset.modpressParentGroup || '').trim();
                const groupTaxonomy = String(field.dataset.modpressGroupTaxonomy || '').trim();
                let entries = [];
                try {
                    entries = JSON.parse(field.dataset.modpressParentEntries || '[]');
                } catch (error) {
                    entries = [];
                    console.error('[ModPress] syncModGroupVisibility: invalid parent entries JSON', {
                        groupTaxonomy,
                        raw: field.dataset.modpressParentEntries,
                        error: error instanceof Error ? error.message : String(error),
                    });
                }
                let shouldShow = true;
                if (parentName && entries.length) {
                    const parentControl = findModGroupParentControl(parentName);
                    const selectedValues = getModGroupParentValues(parentControl);
                    const normalizedEntries = entries.map((entry) => String(entry));
                    shouldShow = selectedValues.some((selectedValue) =>
                        normalizedEntries.includes(selectedValue)
                    );
                    console.info('[ModPress] syncModGroupVisibility: field decision', {
                        groupTaxonomy,
                        parentName,
                        parentEntries: normalizedEntries,
                        selectedValues,
                        shouldShow,
                        hiddenBefore: field.classList.contains('d-none'),
                    });
                } else {
                    console.info('[ModPress] syncModGroupVisibility: no parent condition', {
                        groupTaxonomy,
                        parentName,
                        entries,
                        shouldShow,
                    });
                }
                field.classList.toggle('d-none', !shouldShow);
                console.info('[ModPress] syncModGroupVisibility: field updated', {
                    groupTaxonomy,
                    hiddenAfter: field.classList.contains('d-none'),
                });
            });
        };
        /**
         * Binds dynamic mod group fields to their resolved parent controls.
         *
         * @returns {void}
         * @since 1.0.0
         */
        const bindModGroupVisibilityControls = () => {
            const parentNames = new Set();
            document.querySelectorAll('.modpress-dynamic-group-field').forEach((field) => {
                const parentName = String(field.dataset.modpressParentGroup || '').trim();
                if (parentName) {
                    parentNames.add(parentName);
                }
            });
            console.info('[ModPress] bindModGroupVisibilityControls: parent names', {
                parentNames: Array.from(parentNames),
            });

            parentNames.forEach((parentName) => {
                const control = findModGroupParentControl(parentName);
                if (!control || control.dataset.modpressVisibilityBound === 'true') {
                    console.warn('[ModPress] bindModGroupVisibilityControls: control unavailable or already bound', {
                        parentName,
                        controlId: control?.id || null,
                        controlName: control?.name || null,
                        alreadyBound: control?.dataset.modpressVisibilityBound === 'true',
                    });
                    return;
                }
                control.dataset.modpressVisibilityBound = 'true';
                const handleVisibilityChange = (event) => {
                    console.info('[ModPress] mod group parent changed', {
                        eventType: event?.type || 'unknown',
                        controlId: control.id,
                        controlName: control.name,
                        value: control.value,
                        selectedOptions: control instanceof HTMLSelectElement
                            ? Array.from(control.selectedOptions || []).map((option) => option.value)
                            : null,
                    });
                    syncModGroupVisibility();
                };
                control.addEventListener('change', handleVisibilityChange);
                control.addEventListener('changed.bs.select', handleVisibilityChange);
                console.info('[ModPress] bindModGroupVisibilityControls: bound control', {
                    parentName,
                    controlId: control.id,
                    controlName: control.name,
                    value: control.value,
                });
            });
        };
        /**
         * Refreshes a Bootstrap select after cloning or changing its options.
         *
         * @param {HTMLElement} select The select element to refresh.
         * @since 1.0.0
         */
        const refreshBootstrapSelect = (select) => {
            if (!select) {
                return;
            }

            if (window.Selectpicker && typeof window.Selectpicker.getOrCreateInstance === 'function') {
                const instance = window.Selectpicker.getOrCreateInstance(select);
                if (instance) {
                    instance.refresh();
                }
            }
        };
        /**
         * Retrieves the next available dependent row index.
         *
         * @param {HTMLElement} repeater The dependent repeater.
         * @returns {number} The next row index.
         * @since 1.0.0
         */
        const getNextDependentIndex = (repeater) => {
            let highestIndex = -1;
            repeater.querySelectorAll('.modpress-dependent-item').forEach((row) => {
                const index = Number.parseInt(row.dataset.dependentIndex || '', 10);
                if (Number.isInteger(index) && index > highestIndex) {
                    highestIndex = index;
                }
            });
            return highestIndex + 1;
        };
        /**
         * Synchronizes the visible dependent target for one repeater row.
         *
         * @param {HTMLElement} row The dependent row to synchronize.
         * @since 1.0.0
         */
        const syncDependentTypeTargets = (row) => {
            if (!row) {
                console.error('[ModPress] Cannot synchronize dependent targets: row is missing.');
                return;
            }

            const index = String(row.dataset.dependentIndex || '0');
            const typeField = row.querySelector('select[id="modpress-dependent-type-' + index + '"]');
            const type = typeField?.value === 'external' ? 'external' : 'internal';
            const internalTarget = row.querySelector('#modpress-dependent-target-internal-' + index);
            const externalTarget = row.querySelector('#modpress-dependent-target-external-' + index);

            console.info('[ModPress] Synchronizing dependent target.', {
                index,
                type,
                typeFieldId: typeField?.id || null,
                internalTargetId: internalTarget?.id || null,
                externalTargetId: externalTarget?.id || null,
            });

            if (!typeField) {
                console.error('[ModPress] Dependent type field is missing.', {
                    index,
                });
            }
            if (!internalTarget) {
                console.error('[ModPress] Internal dependent target is missing.', {
                    index,
                    expectedId: 'modpress-dependent-target-internal-' + index,
                });
            }
            if (!externalTarget) {
                console.error('[ModPress] External dependent target is missing.', {
                    index,
                    expectedId: 'modpress-dependent-target-external-' + index,
                });
            }

            if (internalTarget) {
                internalTarget.classList.toggle('d-none', type !== 'internal');
                internalTarget.querySelectorAll('input, select, textarea, button').forEach((field) => {
                    field.disabled = type !== 'internal';
                });
            }
            if (externalTarget) {
                externalTarget.classList.toggle('d-none', type !== 'external');
                externalTarget.querySelectorAll('input, select, textarea, button').forEach((field) => {
                    field.disabled = type !== 'external';
                });
            }
        };
        /**
         * Binds the dependent type select to its row targets.
         *
         * @param {HTMLElement} typeField The dependent type select.
         * @since 1.0.0
         */
        const bindDependentTypeTargets = (typeField) => {
            if (!typeField || typeField.dataset.modpressDependentTypeBound === 'true') {
                return;
            }

            typeField.dataset.modpressDependentTypeBound = 'true';
            const row = typeField.closest('.modpress-dependent-item');
            const handleChange = (event) => {
                console.info('[ModPress] Dependent type changed.', {
                    eventType: event?.type || 'unknown',
                    typeFieldId: typeField.id,
                    value: typeField.value,
                    rowIndex: row?.dataset.dependentIndex || null,
                });
                syncDependentTypeTargets(row);
            };

            typeField.addEventListener('change', handleChange);
            typeField.addEventListener('changed.bs.select', handleChange);
            syncDependentTypeTargets(row);
        };
        /**
         * Builds a dependent row and updates names and IDs for its fields.
         *
         * @param {HTMLElement} repeater The dependent repeater.
         * @param {Object} dependent Saved dependent values.
         * @param {number|null} rowIndex The row index.
         * @returns {HTMLElement|null} The created row.
         * @since 1.0.0
         */
        const buildDependentRow = (repeater, dependent = {}, rowIndex = null) => {
            const template = document.getElementById('modpress-dependent-template');
            if (!template || !template.content || !template.content.firstElementChild) {
                console.error('[ModPress] Dependent row template is missing or invalid.', {
                    templateId: 'modpress-dependent-template',
                });
                return null;
            }

            const row = template.content.firstElementChild.cloneNode(true);
            const index = Number.isInteger(rowIndex) ? rowIndex : getNextDependentIndex(repeater);
            row.dataset.dependentIndex = String(index);
            repeater.appendChild(row);

            const typeField = row.querySelector('select[id^="modpress-dependent-type-"]');
            if (typeField) {
                typeField.name = 'dependents[' + index + '][type]';
                typeField.id = 'modpress-dependent-type-' + index;
                typeField.value = dependent.type === 'external' ? 'external' : 'internal';
                row.querySelector('label[for="modpress-dependent-type-template"]')?.setAttribute('for', typeField.id);
                refreshBootstrapSelect(typeField);
            }

            const internalField = row.querySelector('.modpress-dependent-internal');
            if (internalField) {
                internalField.name = 'dependents[' + index + '][mod_id]';
                internalField.id = 'modpress-dependent-mod-' + index;
                internalField.value = dependent.mod_id ? String(dependent.mod_id) : '';
                row.querySelector('label[for="modpress-dependent-mod-template"]')?.setAttribute('for', internalField.id);
                refreshBootstrapSelect(internalField);
            }

            const externalField = row.querySelector('.modpress-dependent-external');
            if (externalField) {
                externalField.name = 'dependents[' + index + '][external_url]';
                externalField.id = 'modpress-dependent-url-' + index;
                externalField.value = typeof dependent.external_url === 'string' ? dependent.external_url : '';
                row.querySelector('label[for="modpress-dependent-url-template"]')?.setAttribute('for', externalField.id);
            }

            const internalTarget = row.querySelector('.modpress-dependent-target-internal');
            if (internalTarget) {
                internalTarget.id = 'modpress-dependent-target-internal-' + index;
                console.info('[ModPress] Assigned internal target ID.', {
                    index,
                    targetId: internalTarget.id,
                });
            }

            const externalTarget = row.querySelector('.modpress-dependent-target-external');
            if (externalTarget) {
                externalTarget.id = 'modpress-dependent-target-external-' + index;
                console.info('[ModPress] Assigned external target ID.', {
                    index,
                    targetId: externalTarget.id,
                });
            }

            const instructionsField = row.querySelector('.modpress-dependent-instructions');
            if (instructionsField) {
                instructionsField.name = 'dependents[' + index + '][instructions]';
                instructionsField.id = 'modpress-dependent-instructions-' + index;
                instructionsField.value = typeof dependent.instructions === 'string' ? dependent.instructions : '';
                row.querySelector('label[for="modpress-dependent-instructions-template"]')?.setAttribute('for', instructionsField.id);
            }

            bindDependentTypeTargets(typeField);
            console.info('[ModPress] Built dependent row.', {
                index,
                type: typeField?.value || 'internal',
                typeFieldId: typeField?.id || null,
            });

            return row;
        };
        /**
         * Hydrates saved dependents and adds a blank dependent row when none exist.
         *
         * @param {HTMLElement} repeater The repeater element containing dependent rows.
         * @returns {void}
         * @since 1.0.0
         */
        const hydrateDependentRows = () => {
            const repeater = document.getElementById('modpress-dependent-repeater');
            if (!repeater) {
                return;
            }

            let dependents = [];
            try {
                dependents = JSON.parse(repeater.dataset.modpressSavedDependents || '[]');
            } catch (error) {
                console.error('[ModPress] Could not parse saved dependent rows.', {
                    error: error instanceof Error ? error.message : String(error),
                });
                dependents = [];
            }

            if (Array.isArray(dependents) && dependents.length) {
                dependents.forEach((dependent, index) => buildDependentRow(repeater, dependent, index));
            }
        };
        /**
         * Adds a dependent row to the Mods page repeater.
         *
         * @param {Object} dependent The dependent data to populate the row with.
         * @param {number} index The index at which to add the dependent row.
         * @returns {HTMLElement|null} The newly added dependent row element if successful, otherwise null.
         * @since 1.0.0
         */
        const addDependentRow = () => {
            const repeater = document.getElementById('modpress-dependent-repeater');
            if (!repeater) {
                return null;
            }
            return buildDependentRow(repeater, { type: 'internal' }, getNextDependentIndex(repeater));
        };
        /**
         * Initializes and handles the actions modal for mod management, including delete confirmations.
         * @since 1.0.0
         */
        const modal = modsPage.querySelector('#modpress-actions-modal');
        if (modal) {
            const form = modal.querySelector('#modpress-actions-form');
            const actionTitle = modal.querySelector('[data-actions-modal-title]');
            const actionBody = modal.querySelector('[data-actions-modal-body]');
            const actionInput = form?.querySelector('input[name="action"]');
            const nonceInput = form?.querySelector('input[name="_wpnonce"]');
            const modIdInput = form?.querySelector('input[name="mod_id"]');

            form?.addEventListener('submit', (event) => {
                if (actionInput?.value !== 'modpress_delete_mod') {
                    return;
                }
                console.info('[ModPress] delete mod form submit', {
                    action: actionInput?.value || '',
                    modId: modIdInput?.value || '',
                    nonceName: '_wpnonce',
                    noncePresent: Boolean(nonceInput?.value),
                });
            });

        }
        /**
         * Handles the click event for various buttons on the Mods page.
         *
         * @event {Event} event The click event object.
         * @returns {void}
         * @since 1.0.0
         */
        document.addEventListener('click', (event) => {
            const deleteModButton = event.target.closest('[data-role="delete-mod"]');
            if (deleteModButton) {
                event.preventDefault();
                if (!window.confirm('Delete this mod?')) {
                    return;
                }
                const form = deleteModButton.closest('form');
                if (form) {
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                }
                return;
            }

            const dependentAddButton = event.target.closest('[data-modpress-dependent-add]');
            if (dependentAddButton) {
                event.preventDefault();
                addDependentRow(dependentAddButton);
                return;
            }

            const dependentRemoveButton = event.target.closest('.modpress-dependent-remove');
            if (dependentRemoveButton) {
                event.preventDefault();
                dependentRemoveButton.closest('.modpress-dependent-item')?.remove();
                return;
            }

        });
        /**
         * Hydrates the dependent rows by initializing any necessary event listeners or state.
         *
         * @since 1.0.0
         * @returns {void}
         */
        document.addEventListener('changed.bs.select', (event) => {
            console.info('[ModPress] document changed.bs.select event', {
                targetId: event.target?.id || null,
                targetName: event.target?.name || null,
                targetValue: event.target?.value || null,
            });
            const typeField = event.target?.matches('select[id^="modpress-dependent-type-"]')
                ? event.target
                : null;
            if (typeField) {
                console.info('[ModPress] Bootstrap select change event.', {
                    typeFieldId: typeField.id,
                    value: typeField.value,
                    rowIndex: typeField.closest('.modpress-dependent-item')?.dataset.dependentIndex || null,
                });
                syncDependentTypeTargets(typeField.closest('.modpress-dependent-item'));
            }
            syncModGroupVisibility();
        });
        /**
         * Synchronizes the visibility of mod group fields when the document changes.
         *
         * @since 1.0.0
         * @returns {void}
         */
        document.addEventListener('change', (event) => {
            console.info('[ModPress] document change event', {
                targetId: event.target?.id || null,
                targetName: event.target?.name || null,
                targetValue: event.target?.value || null,
            });
            const typeField = event.target?.matches('select[id^="modpress-dependent-type-"]')
                ? event.target
                : null;
            if (typeField) {
                console.info('[ModPress] Native change event.', {
                    typeFieldId: typeField.id,
                    value: typeField.value,
                    rowIndex: typeField.closest('.modpress-dependent-item')?.dataset.dependentIndex || null,
                });
                syncDependentTypeTargets(typeField.closest('.modpress-dependent-item'));
            }
            syncModGroupVisibility();
        });
        console.info('[ModPress] Mods page initialization: start', {
            modsPageFound: Boolean(modsPage),
            dynamicFieldCount: document.querySelectorAll('.modpress-dynamic-group-field').length,
            modTypeControl: document.getElementById('modpress-mod-type') ? {
                id: document.getElementById('modpress-mod-type').id,
                name: document.getElementById('modpress-mod-type').name,
                value: document.getElementById('modpress-mod-type').value,
            } : null,
        });
        bindModGroupVisibilityControls();
        syncModGroupVisibility();
        console.info('[ModPress] Mods page initialization: complete');
        hydrateDependentRows();
    })();
    /**
     * Groups Page
     *
     * @since 1.0.0
     */
    const modGroups = document.querySelectorAll('.modpress-groups-page');
    modGroups && (() => {
        /**
         * Collects the selected rows for bulk deletion.
         *
         * @param {HTMLElement} button The button that triggered the bulk delete action.
         * @returns {string[]} An array of selected row values.
         * @since 1.0.0
         */
        const collectBulkDeleteSelection = (button) => {
            const form = button.form || button.closest('form');
            const panel = button.closest('.tab-pane') || form?.closest('.tab-pane');
            const scope = panel || form || document;
            return Array.from(scope.querySelectorAll('.modpress-row-checkbox:checked'))
                .map((checkbox) => String(checkbox.value || '').trim())
                .filter((value) => value !== '');
        };
        /**
         * Resolves the name attribute for bulk delete arrays.
         *
         * @param {HTMLFormElement} form The form element containing the checkboxes.
         * @param {string} fallbackName The fallback name to use if no match is found.
         * @returns {string} The resolved name attribute.
         * @since 1.0.0
         */
        const resolveBulkDeleteArrayName = (form, fallbackName = 'group_entry_ids[]') => {
            if (!form) {
                return fallbackName;
            }
            const checkedRows = Array.from(form.querySelectorAll('.modpress-row-checkbox:checked'))
                .filter((row) => Boolean(row.name));
            const matchedRowName = checkedRows.find((row) => /(group|file_type|file_host)_.*ids\[\]$/.test(row.name))?.name;
            if (matchedRowName) {
                return matchedRowName;
            }
            const hiddenInputs = Array.from(form.querySelectorAll('input[type="hidden"][name]'));
            const matchedHiddenName = hiddenInputs.find((input) => /(group|file_type|file_host)_.*ids\[\]$/.test(input.name))?.name;
            if (matchedHiddenName) {
                return matchedHiddenName;
            }
            return form.querySelector('.modpress-row-checkbox')?.name || fallbackName;
        };
        /**
         * Removes a custom field row.
         *
         * @param {HTMLElement} button The button that triggered the removal.
         * @returns {void}
         * @since 1.0.0
         */
        const removeFieldRow = (button) => {
            button.closest('.modpress-custom-field-row')?.remove();
        };
        /**
         * Normalize Field Name
         *
         * @param {string} name The base name of the field.
         * @param {string} fieldKey The key to append to the field name.
         * @return {string} The normalized field name.
         * @since 1.0.0
         */
        const normalizeFieldName = (name = '', fieldKey = '') => {
            if (!name) {
                return name;
            }

            const trimmedName = String(name).trim();
            if (!trimmedName || !fieldKey) {
                return trimmedName;
            }

            const sanitizedFieldKey = String(fieldKey).trim();
            if (!sanitizedFieldKey) {
                return trimmedName;
            }

            if (trimmedName.endsWith('[]')) {
                return trimmedName.slice(0, -2) + '[' + sanitizedFieldKey + ']';
            }

            if (trimmedName.endsWith(']')) {
                return trimmedName.replace(/\]$/, '[' + sanitizedFieldKey + ']');
            }

            return trimmedName + '[' + sanitizedFieldKey + ']';
        };
        /**
         * Sync Custom Field Row Names
         * 
         * @param {HTMLElement} row The custom field row element to sync.
         * @return {void}
         * @since 1.0.0
         */
        const syncCustomFieldRowNames = (row) => {
            if (!row) {
                return;
            }

            const fieldId = String(row.dataset.fieldId || row.querySelector('[name^="custom_field_id"]')?.value || '').trim();
            const slugInput = row.querySelector('[name^="custom_field_slug"]');
            const fieldKey = String(slugInput?.value || row.dataset.fieldSlug || fieldId || '').trim();
            if (!fieldKey) {
                return;
            }

            row.dataset.fieldSlug = fieldKey;

            const keyedNames = [
                'custom_field_id',
                'custom_field_label',
                'custom_field_slug',
                'custom_field_description',
                'custom_field_type',
                'custom_field_type_textarea_rows',
                'custom_field_type_switch',
                'custom_field_type_switch_custom',
                'custom_field_type_color',
                'custom_field_show_in_table',
                'custom_field_type_radio',
                'custom_field_type_select',
                'custom_field_type_image_type',
                'custom_field_type_image_type_image',
                'custom_field_type_image_type_icon',
                'custom_field_type_image_type_url',
            ];

            row.querySelectorAll('input, select, textarea').forEach((element) => {
                const currentName = element.getAttribute('name');
                if (!currentName) {
                    return;
                }

                const matchedName = keyedNames.find((name) => currentName === name + '[]' || currentName.startsWith(name + '[') || currentName === name);
                if (!matchedName) {
                    return;
                }

                const nextName = normalizeFieldName(matchedName + '[]', fieldKey);
                if (nextName !== currentName) {
                    element.setAttribute('name', nextName);
                }
            });
        };
        /**
         * Sync Custom Field Label
         *
         * @param {HTMLElement} row The custom field row element to sync.
         * @return {void}
         * @since 1.0.0
         */
        const syncCustomFieldLabel = (row) => {
            if (!row) {
                return;
            }

            const labelInput = row.querySelector('[name^="custom_field_label"]');
            const title = row.querySelector('[data-custom-field-title]');
            const triggerButton = row.querySelector('.accordion-button');
            if (!title && !triggerButton) {
                return;
            }

            const labelText = labelInput && labelInput.value ? String(labelInput.value).trim() : 'Field';
            if (title) {
                title.textContent = labelText;
            }

            if (triggerButton) {
                const prefix = triggerButton.querySelector('[data-custom-field-prefix]');
                if (prefix) {
                    prefix.textContent = 'Field:';
                }
            }
        };
        /**
         * Populate Custom Field Rows
         *
         * @param {Object} groupData The group data containing custom fields.
         * @param {HTMLElement} modal The modal element containing the custom fields container.
         * @return {void}
         * @since 1.0.0
         */
        const populateCustomFieldRows = (groupData = {}, modal = document.getElementById('modpress-group-modal')) => {
            if (!modal) {
                return;
            }

            const container = modal.querySelector('[id$="-custom-fields-container"]');
            if (!container) {
                return;
            }

            const template = getCustomFieldTemplate(container, modal);
            if (!template) {
                return;
            }

            const accordion = container.querySelector('[id$="-custom-fields-accordion"]') || container;
            accordion.innerHTML = '';
            if (!accordion.contains(template)) {
                accordion.appendChild(template);
            }
            const fields = getGroupFields(groupData);

            if (!fields.length) {
                accordion.innerHTML = '';
                if (template && !accordion.contains(template)) {
                    accordion.appendChild(template);
                }

                const emptyState = container.querySelector('.modpress-custom-fields-empty');
                if (!emptyState) {
                    const placeholder = document.createElement('div');
                    placeholder.className = 'text-muted small modpress-custom-fields-empty';
                    placeholder.textContent = 'No custom fields configured for this group.';
                    container.appendChild(placeholder);
                }
                return;
            }

            fields.forEach((field, fieldIndex) => {
                const row = template.content && template.content.firstElementChild ? template.content.firstElementChild.cloneNode(true) : template.firstElementChild.cloneNode(true);
                row.removeAttribute('id');
                row.classList.remove('d-none');
                row.classList.add('modpress-custom-field-row');
                row.dataset.fieldIndex = String(fieldIndex);

                const headingId = 'modpress-custom-field-heading-' + fieldIndex + '-' + Math.random().toString(16).slice(2, 8);
                const collapseId = 'modpress-custom-field-content-' + fieldIndex + '-' + Math.random().toString(16).slice(2, 8);
                const header = row.querySelector('.accordion-header');
                const trigger = row.querySelector('.accordion-button');
                const collapse = row.querySelector('.accordion-collapse');

                if (header) {
                    header.id = headingId;
                }
                if (trigger) {
                    trigger.setAttribute('data-bs-target', '#' + collapseId);
                    trigger.setAttribute('aria-controls', collapseId);
                    trigger.setAttribute('aria-labelledby', headingId);
                    trigger.classList.remove('collapsed');
                    trigger.setAttribute('aria-expanded', 'false');
                }
                if (collapse) {
                    collapse.id = collapseId;
                    collapse.setAttribute('aria-labelledby', headingId);
                    collapse.setAttribute('data-bs-parent', '#' + accordion.id);
                    collapse.classList.remove('show');
                    collapse.classList.add('collapse');
                }

                const fieldId = field.id || field.field_id || field.slug || String(fieldIndex + 1);
                const hiddenFieldId = row.querySelector('[name^="custom_field_id"]');
                if (hiddenFieldId) {
                    hiddenFieldId.value = String(fieldId);
                }
                const removeButton = row.querySelector('.modpress-remove-custom-field');
                if (removeButton) {
                    removeButton.removeAttribute('id');
                }
                row.dataset.fieldId = String(fieldId);
                syncCustomFieldRowNames(row);

                const labelInput = row.querySelector('[name^="custom_field_label"]');
                if (labelInput) {
                    labelInput.value = field.name || field.label || '';
                }
                syncCustomFieldLabel(row);

                const slugInput = row.querySelector('[name^="custom_field_slug"]');
                if (slugInput) {
                    slugInput.value = field.slug || '';
                }

                const descriptionInput = row.querySelector('[name^="custom_field_description"]');
                if (descriptionInput) {
                    descriptionInput.value = field.description || '';
                }

                const typeInput = row.querySelector('[name^="custom_field_type"][name$=""]') || row.querySelector('[name^="custom_field_type"]');
                if (typeInput) {
                    typeInput.value = field.type || 'text';
                }

                const textareaRowsInput = row.querySelector('[name^="custom_field_type_textarea_rows"]');
                if (textareaRowsInput) {
                    textareaRowsInput.value = field.rows || 4;
                }

                const switchDefaultInput = Array.from(row.querySelectorAll('select[name^="custom_field_type_switch"]')).find((selectField) => {
                    const name = String(selectField.getAttribute('name') || '');
                    return name === 'custom_field_type_switch[]' || name.startsWith('custom_field_type_switch[');
                }) || row.querySelector('select[name^="custom_field_type_switch"]');
                if (switchDefaultInput) {
                    const switchValue = field.switch || field.switch_default || field.switch_value || 'true';
                    switchDefaultInput.value = String(switchValue).trim() || 'true';
                }

                const switchCustomInput = row.querySelector('input[name^="custom_field_type_switch_custom"]');
                if (switchCustomInput) {
                    const switchCustomValue = Array.isArray(field.switch_custom)
                        ? field.switch_custom.join(', ')
                        : (field.switch_custom || '');
                    switchCustomInput.value = String(switchCustomValue || '').trim();
                }

                syncCustomFieldVisibility(row);

                const colorInput = getNamedCheckbox(row, 'custom_field_type_color');
                if (colorInput) {
                    const colorValue = field.custom_color_use ?? field.color ?? field.apply_color ?? field.color_value ?? false;
                    colorInput.checked = normalizeBooleanValue(colorValue);
                }

                const showInTableInput = getNamedCheckbox(row, 'custom_field_show_in_table');
                if (showInTableInput) {
                    const shouldShowInTable = normalizeBooleanValue(field.show_in_table ?? field.showInTable ?? false);
                    showInTableInput.checked = shouldShowInTable;
                }

                const fieldType = String(field.type || 'text').toLowerCase();
                row.querySelectorAll('.modpress-option-repeater').forEach((optionRepeater) => {
                    const optionItems = optionRepeater.querySelector('.modpress-option-repeater-items');
                    const optionTemplate = optionRepeater.querySelector('.modpress-option-row-template');
                    if (!optionItems || !optionTemplate) {
                        return;
                    }

                    const repeaterType = String(optionRepeater.dataset.optionType || 'radio').toLowerCase();
                    const supportsOptions = ['radio', 'select'].includes(repeaterType);
                    const shouldPopulate = supportsOptions && repeaterType === fieldType;
                    optionItems.innerHTML = '';

                    if (!shouldPopulate) {
                        syncOptionRepeaterNames(optionRepeater, fieldIndex);
                        return;
                    }

                    const options = normalizeFieldOptions(field.options || []);
                    if (!options.length) {
                        const emptyRow = optionTemplate.cloneNode(true);
                        emptyRow.classList.remove('d-none');
                        emptyRow.classList.remove('modpress-option-row-template');
                        emptyRow.classList.add('modpress-option-row');
                        optionItems.appendChild(emptyRow);
                        syncOptionRepeaterNames(optionRepeater, fieldIndex);
                        return;
                    }

                    options.forEach((option) => {
                        const optionRow = optionTemplate.cloneNode(true);
                        optionRow.classList.remove('d-none');
                        optionRow.classList.remove('modpress-option-row-template');
                        optionRow.classList.add('modpress-option-row');

                        const labelInputField = optionRow.querySelector('[data-option-role="label"]');
                        const optionInputField = optionRow.querySelector('[data-option-role="value"]');

                        if (labelInputField) {
                            labelInputField.value = option.label || option.value || '';
                        }

                        if (optionInputField) {
                            optionInputField.value = option.value || option.label || '';
                        }

                        optionItems.appendChild(optionRow);
                    });

                    syncOptionRepeaterNames(optionRepeater, fieldIndex);
                });

                const imageTypeInputs = row.querySelectorAll('[name^="custom_field_type_image_type_"]');
                if (imageTypeInputs.length) {
                    const imageTypes = Array.isArray(field.image_types) ? field.image_types : [];
                    imageTypeInputs.forEach((input) => {
                        const value = String(input.getAttribute('value') || input.value || '').trim();
                        input.checked = imageTypes.includes(value);
                    });
                }

                accordion.appendChild(row);
                syncCustomFieldRepeaterNames(row);
                syncCustomFieldVisibility(row);
            });
        };
        /**
         * Add a new custom field row to the container.
         * 
         * This function adds a new custom field row to the specified container.
         * It handles cloning the template, assigning unique IDs and indexes, 
         * and appending the new row to the container.
         * 
         * @param {HTMLElement|null} button - The button that triggered the action, if any.
         * @since 1.0.0
         */
        const addCustomFieldRow = (button = null) => {
            const scope = button ? button.closest('.modal') : null;
            const container = getCustomFieldContainer(button, scope);
            if (!container) {
                console.error('[ModPress] Missing custom fields container for Add Custom Field action.', {
                    button: button ? button.outerHTML : null,
                    modal: scope ? scope.id : null,
                });
                return;
            }

            const accordion = container.querySelector('[id$="-custom-fields-accordion"], .accordion') || container;
            const placeholder = container.querySelector('.text-muted.small');
            if (placeholder) {
                placeholder.remove();
            }

            const template = getCustomFieldTemplate(container, scope);
            if (!template) {
                console.error('[ModPress] Missing custom field template for Add Custom Field action.', {
                    containerId: container.id || null,
                    modalId: scope ? scope.id : null,
                });
                return;
            }

            let row = null;
            try {
                if (template.content && template.content.firstElementChild) {
                    row = template.content.firstElementChild.cloneNode(true);
                } else if (template.firstElementChild) {
                    row = template.firstElementChild.cloneNode(true);
                }
            } catch (error) {
                console.error('[ModPress] Failed to clone custom field template.', {
                    templateId: template.id || null,
                    error,
                });
                return;
            }

            if (!row) {
                console.error('[ModPress] Custom field template does not contain a valid row to clone.', {
                    templateId: template.id || null,
                });
                return;
            }

            const fieldIndex = getNextCustomFieldIndex(container);
            const fieldId = getNextCustomFieldId(container);
            row.classList.remove('d-none');
            row.classList.add('modpress-custom-field-row');
            row.dataset.fieldIndex = String(fieldIndex);
            row.dataset.fieldId = fieldId;

            const hiddenFieldId = row.querySelector('[name^="custom_field_id"]');
            if (hiddenFieldId) {
                hiddenFieldId.value = fieldId;
            }
            row.dataset.fieldId = fieldId;
            syncCustomFieldRowNames(row);

            const headingId = 'modpress-custom-field-heading-' + fieldIndex;
            const collapseId = 'modpress-custom-field-content-' + fieldIndex;
            const header = row.querySelector('.accordion-header');
            const trigger = row.querySelector('.accordion-button');
            const collapse = row.querySelector('.accordion-collapse');

            if (header) {
                header.id = headingId;
            }
            if (trigger) {
                trigger.setAttribute('data-bs-target', '#' + collapseId);
                trigger.setAttribute('aria-controls', collapseId);
                trigger.setAttribute('aria-labelledby', headingId);
                trigger.querySelector('[data-custom-field-title]')?.setAttribute('data-custom-field-title', '');
            }
            if (collapse) {
                collapse.id = collapseId;
                collapse.setAttribute('aria-labelledby', headingId);
                collapse.setAttribute('data-bs-parent', '#' + accordion.id);
            }

            const repeater = row.querySelector('.modpress-option-repeater');
            if (repeater) {
                repeater.dataset.optionType = 'radio';
                createOptionRow(repeater, fieldIndex, 0);
            }

            accordion.appendChild(row);
            syncCustomFieldRepeaterNames(row);
            syncCustomFieldVisibility(row);
            syncCustomFieldLabel(row);
            syncOptionRepeaterType(row);
        };

        /**
         * Bind custom field buttons
         * 
         * This function attaches click event listeners to all buttons with the data-role "add-custom-field".
         * It ensures that each button is only bound once to prevent duplicate event handlers.
         * When clicked, it attempts to add a new custom field row.
         * If an error occurs, it logs the error to the console.
         *
         * @returns {void}
         * @since 1.0.0
         */
        const bindCustomFieldButtons = () => {
            document.querySelectorAll('[data-role="add-custom-field"]').forEach((button) => {
                if (button.dataset.modpressCustomFieldBound === 'true') {
                    return;
                }

                button.dataset.modpressCustomFieldBound = 'true';
                button.addEventListener('click', (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    try {
                        addCustomFieldRow(button);
                    } catch (error) {
                        console.error('[ModPress] Failed to add custom field row.', error);
                    }
                });
            });
        };

        /**
         * Synchronize the state of delete buttons based on row selection.
         *
         * This function checks all relevant delete buttons and enables or disables them
         * depending on whether any rows are selected.
         *
         * @returns {void}
         * @since 1.0.0
         */
        const syncDeleteButtons = () => {
            const buttons = document.querySelectorAll('[data-role="bulk-delete-group-entry"], .btn-delete-selected');
            buttons.forEach((button) => {
                const form = button.form || button.closest('form');
                const panel = button.closest('.tab-pane') || form?.closest('.tab-pane');
                const scope = panel || form || document;
                const rows = scope.querySelectorAll ? scope.querySelectorAll('.modpress-row-checkbox') : [];
                const hasSelection = Array.from(rows).some((checkbox) => checkbox.checked);

                button.disabled = !hasSelection;
                if (button instanceof HTMLElement) {
                    button.setAttribute('aria-disabled', String(button.disabled));
                }
            });
        };

        /**
         * Synchronize the visibility of custom fields based on their conditions.
         *
         * This function checks the conditions specified in the `data-custom-field-condition`
         * attributes of the target fields within a row and toggles their visibility accordingly.
         *
         * @param {HTMLElement} row - The row containing the custom fields to synchronize.
         * @since 1.0.0
         */
        const syncCustomFieldVisibility = (row) => {
            if (!row) {
                return;
            }

            const typeField = getCustomFieldTypeControl(row);
            const targetFields = row.querySelectorAll('[data-custom-field-condition]');
            if (!typeField && !targetFields.length) {
                return;
            }

            const currentType = normalizeConditionValue(typeField ? (typeField.value || '') : '');
            row.querySelectorAll('[data-custom-field-condition]').forEach((group) => {
                const rawCondition = group.dataset.customFieldCondition || '';
                let conditionValues = [];

                try {
                    const parsed = JSON.parse(rawCondition);
                    conditionValues = Array.isArray(parsed) ? parsed : [parsed];
                } catch (error) {
                    conditionValues = String(rawCondition).split(',').map((value) => value.trim()).filter(Boolean);
                }

                const normalizedCondition = conditionValues.map((value) => normalizeConditionValue(value));
                const targetName = group.dataset.customFieldConditionTarget || '';
                const targetTypeHint = targetName
                    ? String(targetName)
                        .replace(/^custom_field_type_/, '')
                        .replace(/\[\]$/, '')
                        .replace(/\[[^\]]*\]$/, '')
                    : '';
                const effectiveCurrentType = currentType || (targetTypeHint ? normalizeConditionValue(targetTypeHint) : '');
                let shouldShow = false;

                if (targetName && normalizedCondition.length > 1) {
                    const targetField = row.querySelector('[name="' + targetName + '"]') || (targetName ? row.querySelector('[name^="' + targetName.replace(/\[\]$/, '') + '"]') : null);
                    const targetValue = targetField ? normalizeConditionValue(targetField.value || (targetField.checked ? 'true' : '')) : '';
                    shouldShow = effectiveCurrentType === normalizedCondition[0] && targetValue === normalizedCondition[1];
                } else {
                    shouldShow = normalizedCondition.includes(effectiveCurrentType);
                }

                group.classList.toggle('d-none', !shouldShow);
            });
        };
        /**
         * Normalize a condition value for comparison.
         *
         * This function converts various representations of boolean and string values
         * into a standardized format for consistent comparison.
         *
         * @param {string|null|undefined} value - The value to normalize.
         * @returns {string} The normalized value.
         * @since 1.0.0
         */
        const normalizeConditionValue = (value) => {
            if (value === null || value === undefined) {
                return '';
            }

            const normalized = String(value).trim().toLowerCase();
            if (['on', 'yes', 'true', 'checked', '1'].includes(normalized)) {
                return 'true';
            }

            if (['off', 'no', 'false', 'unchecked', '0'].includes(normalized)) {
                return 'false';
            }

            return normalized;
        };
        /**
         * Normalize a value to a boolean.
         *
         * This function converts various representations of boolean, number, and string values
         * into a standardized boolean format.
         *
         * @param {any} value - The value to normalize.
         * @returns {boolean} The normalized boolean value.
         * @since 1.0.0
         */
        const normalizeBooleanValue = (value) => {
            if (typeof value === 'boolean') {
                return value;
            }

            if (typeof value === 'number') {
                return value !== 0;
            }

            if (typeof value === 'string') {
                const normalized = value.trim().toLowerCase();
                if (['1', 'true', 'yes', 'on', 'checked'].includes(normalized)) {
                    return true;
                }

                if (['0', 'false', 'no', 'off', 'unchecked', ''].includes(normalized)) {
                    return false;
                }
            }

            return Boolean(value);
        };
        /**
         * Get a named checkbox input within a given scope.
         *
         * @param {Element} scope - The scope to search within.
         * @param {string} namePrefix - The name prefix to match.
         * @returns {HTMLInputElement|null} The found checkbox input or null if not found.
         * @since 1.0.0
         */
        const getNamedCheckbox = (scope, namePrefix = '') => {
            if (!scope || !namePrefix) {
                return null;
            }

            const inputs = Array.from(scope.querySelectorAll('input[type="checkbox"]'));
            return inputs.find((input) => {
                const name = String(input.getAttribute('name') || '');
                return name === namePrefix
                    || name.startsWith(namePrefix + '[')
                    || name.startsWith(namePrefix + '[]')
                    || name.startsWith(namePrefix);
            }) || null;
        };
        /**
         * Get the custom field type control within a given row.
         *
         * @param {Element} row - The row element to search within.
         * @returns {Element|null} The found custom field type control or null if not found.
         * @since 1.0.0
         */
        const getCustomFieldTypeControl = (row) => {
            if (!row) {
                return null;
            }

            return Array.from(row.querySelectorAll('[name^="custom_field_type"]')).find((field) => {
                const name = String(field.getAttribute('name') || '');
                if (name === 'custom_field_type' || name.startsWith('custom_field_type[')) {
                    return true;
                }

                if (name.startsWith('custom_field_type_')) {
                    return !name.startsWith('custom_field_type_switch')
                        && !name.startsWith('custom_field_type_switch_custom')
                        && !name.startsWith('custom_field_type_color')
                        && !name.startsWith('custom_field_type_radio')
                        && !name.startsWith('custom_field_type_select')
                        && !name.startsWith('custom_field_type_image_type')
                        && !name.startsWith('custom_field_type_textarea_rows');
                }

                return false;
            }) || null;
        };
        /**
         * Get the selected values from a select element.
         *
         * @param {HTMLSelectElement} select - The select element to retrieve values from.
         * @returns {string[]} An array of selected values.
         * @since 1.0.0
         */
        const getSelectedValues = (select) => {
            if (!select) {
                return [];
            }

            if (select.multiple) {
                return Array.from(select.selectedOptions || []).map((option) => String(option.value || '')).filter((value) => value !== '');
            }

            const value = String(select.value || '').trim();
            return value !== '' ? [value] : [];
        };
        /**
         * Set the selected values for a select element.
         *
         * @param {HTMLSelectElement} select - The select element to set values for.
         * @param {string[]} values - The values to select.
         * @returns {void}
         * @since 1.0.0
         */
        const setSelectedValues = (select, values = []) => {
            if (!select) {
                return;
            }

            const normalized = Array.isArray(values) ? values : [values];
            const selectedValues = normalized
                .map((value) => String(value ?? ''))
                .filter((value) => value !== '' && value !== '0');

            if (select.multiple) {
                Array.from(select.options || []).forEach((option) => {
                    option.selected = selectedValues.includes(String(option.value || ''));
                });
                return;
            }

            select.value = selectedValues[0] || '';
        };
        /**
         * Synchronize the group parent field and its dependent parent entry field.
         *
         * @param {string} groupKey - The key of the group.
         * @param {HTMLElement} modal - The modal element containing the fields.
         * @param {string[]} selectedParentEntries - The selected parent entries.
         * @returns {void}
         * @since 1.0.0
         */
        const syncGroupParentField = (groupKey = '', modal = document.getElementById('modpress-group-modal'), selectedParentEntries = []) => {
            const row = modal ? (modal.querySelector('.modpress-group-parent-row') || modal.querySelector('[id$="-group-parent-row"]')) : document.querySelector('.modpress-group-parent-row');
            const select = modal ? (modal.querySelector('[name="group_parent[]"]') || modal.querySelector('[name="group_parent"]')) : document.querySelector('[name="group_parent[]"]') || document.querySelector('[name="group_parent"]');
            const parentEntryRow = modal ? (modal.querySelector('[id$="-group-parent-entry-row"]') || modal.querySelector('.modpress-group-parent-entry-row')) : document.querySelector('[id$="-group-parent-entry-row"]') || document.querySelector('.modpress-group-parent-entry-row');
            const parentEntrySelect = modal ? (modal.querySelector('[name="group_parent_entry[]"]') || modal.querySelector('[name="group_parent_entry"]')) : document.querySelector('[name="group_parent_entry[]"]') || document.querySelector('[name="group_parent_entry"]');
            if (!row || !select) {
                return;
            }

            const isReserved = String(groupKey || '').trim() === 'modpress_type';
            row.classList.toggle('d-none', isReserved);
            if (isReserved) {
                setSelectedValues(select, []);
                if (parentEntrySelect) {
                    setSelectedValues(parentEntrySelect, []);
                }
            }

            const parentValues = getSelectedValues(select);
            if (parentEntryRow && parentEntrySelect) {
                const hasParent = parentValues.length > 0 && !isReserved;
                parentEntryRow.classList.toggle('d-none', !hasParent);
            }

            if (parentEntrySelect) {
                const defaultParentEntries = Array.isArray(selectedParentEntries)
                    ? selectedParentEntries
                    : (selectedParentEntries ? [String(selectedParentEntries)] : getSelectedValues(parentEntrySelect));
                const entries = getGroupParentEntries(parentValues[0] || '', modal);
                populateParentEntryOptions(entries, defaultParentEntries, modal);
                refreshBootstrapSelect(parentEntrySelect);
            }

            if (window.Selectpicker && typeof window.Selectpicker.getOrCreateInstance === 'function') {
                const instance = window.Selectpicker.getOrCreateInstance(select);
                if (instance) {
                    instance.refresh();
                }
            }
        };
        /**
         * Reset the group modal to its default state.
         *
         * @param {HTMLElement} modal - The modal element to reset.
         * @returns {void}
         * @since 1.0.0
         */
        const resetGroupModal = (modal = document.getElementById('modpress-group-modal')) => {
            if (!modal) {
                return;
            }

            const fields = [
                'group_edit_key',
                'group_name',
                'group_singular_name',
                'group_slug',
                'group_description',
                'group_parent[]',
                'group_parent_entry[]',
            ];

            fields.forEach((fieldName) => {
                const input = modal.querySelector('[name="' + fieldName + '"]');
                if (input) {
                    if (input.multiple) {
                        setSelectedValues(input, []);
                    } else {
                        input.value = '';
                    }
                }
            });

            const customFieldsContainer = modal.querySelector('[id$="-custom-fields-container"]');
            if (customFieldsContainer) {
                const customFieldTemplate = getCustomFieldTemplate(customFieldsContainer, modal);
                customFieldsContainer.innerHTML = '';
                if (customFieldTemplate && !customFieldsContainer.contains(customFieldTemplate)) {
                    customFieldsContainer.appendChild(customFieldTemplate);
                }
            }

            const hierarchicalInput = getNamedCheckbox(modal, 'group_hierarchical');
            if (hierarchicalInput) {
                hierarchicalInput.checked = false;
            }

            const deleteForm = modal.querySelector('[data-role="group-delete-form"]');
            if (deleteForm) {
                const groupIdInput = deleteForm.querySelector('[name="group_id"]');
                const groupKeyInput = deleteForm.querySelector('[name="group_edit_key"]');
                if (groupIdInput) {
                    groupIdInput.value = '';
                }
                if (groupKeyInput) {
                    groupKeyInput.value = '';
                }
            }

            const modalTitle = modal.querySelector('.modal-title');
            if (modalTitle) {
                modalTitle.textContent = 'Add Group';
            }

            syncGroupParentField('');
            syncGroupDeleteState();
        };
        /**
         * Get parent entries for a given group key.
         *
         * @param {string} parentKey - The key of the parent group.
         * @param {HTMLElement} modal - The modal element containing group entries.
         * @returns {Object} The parent entries for the specified group key.
         * @since 1.0.0
         */
        const getGroupParentEntries = (parentKey = '', modal = document.getElementById('modpress-group-modal')) => {
            const globalEntries = (window.modpressManager && window.modpressManager.groupEntries) || {};
            const modalEntries = modal && modal.dataset && modal.dataset.groupEntries ? (() => {
                try {
                    return JSON.parse(modal.dataset.groupEntries || '{}');
                } catch (error) {
                    return {};
                }
            })() : {};
            const groups = Object.keys(modalEntries).length ? modalEntries : globalEntries;
            const lookupKey = String(parentKey || '').trim();

            if (!lookupKey) {
                return {};
            }

            if (groups && groups[lookupKey] && typeof groups[lookupKey] === 'object') {
                return groups[lookupKey];
            }

            const matchedGroup = Object.entries(groups || {}).find(([groupKey, entries]) => {
                if (!entries || typeof entries !== 'object') {
                    return false;
                }

                const normalizedGroupKey = String(groupKey || '').trim();
                return normalizedGroupKey === lookupKey || String(lookupKey).replace(/^modpress_/, '') === String(normalizedGroupKey).replace(/^modpress_/, '');
            });

            return matchedGroup ? matchedGroup[1] : {};
        };
        /**
         * Refresh a Bootstrap select element using the Selectpicker instance.
         *
         * @param {HTMLElement} select - The select element to refresh.
         * @returns {void}
         * @since 1.0.0
         */
        const refreshBootstrapSelect = (select) => {
            if (!select || typeof window === 'undefined') {
                return;
            }

            if (window.Selectpicker && typeof window.Selectpicker.getOrCreateInstance === 'function') {
                const instance = window.Selectpicker.getOrCreateInstance(select);
                if (instance) {
                    instance.refresh();
                    return;
                }

                try {
                    new window.Selectpicker(select);
                } catch (error) {
                    // Ignore initialization errors for non-selectpicker elements.
                }
            }
        };
        /**
         * Load the entries for a specific group page via AJAX.
         *
         * @param {HTMLElement} link - The link element that triggers the page load.
         * @returns {Promise<boolean>} - Returns true if the page was successfully loaded, false otherwise.
         * @since 1.0.0
         */
        const loadGroupEntriesPage = async (link) => {
            if (!link) {
                return false;
            }

            const taxonomyKey = link.dataset.modpressTaxonomyKey || '';
            const pane = taxonomyKey ? document.getElementById('modpress-taxonomy-pane-' + taxonomyKey) : null;
            if (!pane || !link.href) {
                return false;
            }

            try {
                const nextUrl = new URL(link.href, window.location.href);
                const response = await fetch(nextUrl.toString(), {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return false;
                }

                const html = await response.text();
                const parser = new DOMParser();
                const documentFragment = parser.parseFromString(html, 'text/html');
                const nextPane = documentFragment.getElementById('modpress-taxonomy-pane-' + taxonomyKey);
                if (!nextPane) {
                    return false;
                }

                pane.innerHTML = nextPane.innerHTML;
                syncDeleteButtons();
                return true;
            } catch (error) {
                return false;
            }
        };
        /**
         * Get the group fields from the provided group data.
         *
         * @param {Object} groupData - The group data object.
         * @returns {Array} - Returns an array of group fields.
         * @since 1.0.0
         */
        const getGroupFields = (groupData = {}) => {
            if (Array.isArray(groupData.group_fields)) {
                return groupData.group_fields;
            }

            if (typeof groupData.group_fields === 'string') {
                try {
                    const decoded = JSON.parse(groupData.group_fields);
                    return Array.isArray(decoded) ? decoded : [];
                } catch (error) {
                    return [];
                }
            }

            return [];
        };
        /**
         * Get the group fields from the modal's dataset.
         *
         * @param {HTMLElement} modal - The modal element.
         * @returns {Array} - Returns an array of group fields.
         * @since 1.0.0
         */
        const getModalGroupFields = (modal = document.getElementById('modpress-group-modal')) => {
            if (!modal || !modal.dataset) {
                return [];
            }

            const rawValue = String(modal.dataset.groupFields || '').trim();
            if (!rawValue) {
                return [];
            }

            try {
                const parsedValue = JSON.parse(rawValue);
                return Array.isArray(parsedValue) ? parsedValue : [];
            } catch (error) {
                console.error('[ModPress] Failed to parse saved group fields for modal hydration.', {
                    modalId: modal.id || null,
                    rawValue,
                    error,
                });
                return [];
            }
        };
        /**
         * Hydrate the custom fields within the group modal.
         *
         * @param {HTMLElement} modal - The modal element.
         * @returns {void}
         * @since 1.0.0
         */
        const hydrateGroupModalCustomFields = (modal = document.getElementById('modpress-group-modal')) => {
            if (!modal) {
                return;
            }

            const container = modal.querySelector('[id$="-custom-fields-container"]');
            if (!container) {
                return;
            }

            const template = getCustomFieldTemplate(container, modal);
            if (template && !container.contains(template)) {
                container.appendChild(template);
            }

            populateCustomFieldRows({ group_fields: getModalGroupFields(modal) }, modal);
            syncGroupDeleteState(modal);
        };
        /**
         * Get the custom field container element.
         *
         * @param {HTMLElement|null} button - The button element that triggered the action.
         * @param {HTMLElement|null} modal - The modal element.
         * @returns {HTMLElement|null} The custom field container element.
         * @since 1.0.0
         */
        const getCustomFieldContainer = (button = null, modal = null) => {
            const explicitSelector = button && button.dataset && button.dataset.customFieldContainer
                ? String(button.dataset.customFieldContainer || '').trim()
                : '';

            if (explicitSelector) {
                const explicitContainer = document.querySelector(explicitSelector);
                if (explicitContainer) {
                    return explicitContainer;
                }
            }

            const modalScope = modal || (button ? button.closest('.modal') : null);
            if (modalScope) {
                return modalScope.querySelector('.modpress-custom-fields-container') || modalScope.querySelector('[id$="-custom-fields-container"]');
            }

            return document.querySelector('.modpress-custom-fields-container') || document.querySelector('[id$="-custom-fields-container"]');
        };
        /**
         * Get the custom field template element.
         *
         * @param {HTMLElement|null} container - The custom field container element.
         * @param {HTMLElement|null} modal - The modal element.
         * @returns {HTMLElement|null} The custom field template element.
         * @since 1.0.0
         */
        const getCustomFieldTemplate = (container = null, modal = null) => {
            const modalTemplate = modal ? modal.querySelector('[id$="-custom-field-template"]') : null;
            if (modalTemplate) {
                return modalTemplate;
            }

            if (container) {
                const containerTemplate = container.querySelector('[id$="-custom-field-template"]');
                if (containerTemplate) {
                    return containerTemplate;
                }
            }

            const globalTemplate = document.querySelector('[id$="-custom-field-template"]');
            if (globalTemplate) {
                if (container && !container.contains(globalTemplate)) {
                    container.appendChild(globalTemplate);
                }
                return globalTemplate;
            }

            return null;
        };
        /**
         * Normalize a single option entry.
         *
         * @param {Object|null} option - The option entry to normalize.
         * @returns {Object|null} The normalized option entry.
         * @since 1.0.0
         */
        const normalizeOptionEntry = (option = null) => {
            if (!option || typeof option !== 'object') {
                return null;
            }

            const label = String(option.label ?? option.name ?? option.text ?? '').trim();
            const value = String(option.value ?? option.option ?? option.id ?? label).trim();
            if (label === '' && value === '') {
                return null;
            }

            return {
                label: label || value,
                value: value || label,
            };
        };
        /**
         * Normalize an array of field options.
         *
         * @param {Array|Object|string} options - The field options to normalize.
         * @returns {Array} The normalized field options.
         * @since 1.0.0
         */
        const normalizeFieldOptions = (options) => {
            if (Array.isArray(options)) {
                return options
                    .map((option) => {
                        if (option && typeof option === 'object') {
                            return normalizeOptionEntry(option);
                        }

                        if (typeof option === 'string') {
                            const trimmed = option.trim();
                            return trimmed ? { label: trimmed, value: trimmed } : null;
                        }

                        return null;
                    })
                    .filter(Boolean);
            }

            if (typeof options === 'string') {
                try {
                    const decoded = JSON.parse(options);
                    return normalizeFieldOptions(decoded);
                } catch (error) {
                    return [];
                }
            }

            if (options && typeof options === 'object') {
                const entries = Array.isArray(options) ? options : Object.values(options);
                return entries
                    .map((entry) => {
                        if (entry && typeof entry === 'object') {
                            return normalizeOptionEntry(entry);
                        }

                        if (typeof entry === 'string') {
                            const trimmed = entry.trim();
                            return trimmed ? { label: trimmed, value: trimmed } : null;
                        }

                        return null;
                    })
                    .filter(Boolean);
            }

            return [];
        };
        /**
         * Synchronize the delete state of a group modal.
         *
         * @param {HTMLElement|null} modal - The group modal element.
         * @returns {void}
         * @since 1.0.0
         */
        const syncGroupDeleteState = (modal = document.getElementById('modpress-group-modal')) => {
            if (!modal) {
                return;
            }

            const deleteWrap = modal.querySelector('.modpress-group-delete-wrap');
            const deleteButton = modal.querySelector('[data-role="delete-group"]');
            const editKeyInput = modal.querySelector('[name="group_edit_key"]');
            const deleteForm = modal.querySelector('[data-role="group-delete-form"]');
            const deleteGroupIdInput = deleteForm ? deleteForm.querySelector('[name="group_id"]') : null;
            const deleteGroupKeyInput = deleteForm ? deleteForm.querySelector('[name="group_edit_key"]') : null;
            const groupKey = String(editKeyInput ? editKeyInput.value : '').trim();
            const shouldShowDelete = Boolean(groupKey) && groupKey !== 'modpress_type';

            if (deleteWrap) {
                deleteWrap.classList.toggle('d-none', !shouldShowDelete);
            }

            if (deleteButton) {
                deleteButton.disabled = !shouldShowDelete;
            }

            if (deleteForm) {
                if (deleteGroupIdInput) {
                    deleteGroupIdInput.value = deleteForm.dataset.groupId || '';
                }
                if (deleteGroupKeyInput) {
                    deleteGroupKeyInput.value = groupKey;
                }
            }
        };
        /**
         * Get the next available custom field index within a given scope.
         *
         * @param {HTMLElement|Document} [scope=document] - The scope to search for custom field rows.
         * @returns {number} The next available custom field index.
         * @since 1.0.0
         */
        const getNextCustomFieldIndex = (scope = document) => {
            const rows = scope && scope.querySelectorAll ? scope.querySelectorAll('.modpress-custom-field-row') : document.querySelectorAll('.modpress-custom-field-row');
            let maxIndex = -1;

            rows.forEach((row) => {
                const current = Number(row.dataset.fieldIndex || 0);
                if (!Number.isNaN(current) && current > maxIndex) {
                    maxIndex = current;
                }
            });

            return maxIndex + 1;
        };
        /**
         * Get the next available custom field ID within a given scope.
         *
         * @param {HTMLElement|Document} [scope=document] - The scope to search for custom field rows.
         * @returns {string} The next available custom field ID.
         * @since 1.0.0
         */
        const getNextCustomFieldId = (scope = document) => {
            const rows = scope && scope.querySelectorAll ? scope.querySelectorAll('.modpress-custom-field-row') : document.querySelectorAll('.modpress-custom-field-row');
            let maxId = 0;

            rows.forEach((row) => {
                const hiddenInput = row.querySelector('[name="custom_field_id[]"]');
                const candidate = hiddenInput ? String(hiddenInput.value || row.dataset.fieldId || '') : String(row.dataset.fieldId || '');
                const numericId = Number(String(candidate).replace(/\D/g, ''));
                if (!Number.isNaN(numericId) && numericId > maxId) {
                    maxId = numericId;
                }
            });

            return String(maxId + 1);
        };
        /**
         * Sync the names of option repeater fields based on the row and field index.
         *
         * @param {HTMLElement} repeater - The option repeater element.
         * @param {string|number} fieldIndex - The index of the custom field row.
         * @since 1.0.0
         */
        const syncOptionRepeaterNames = (repeater, fieldIndex) => {
            if (!repeater) {
                return;
            }

            const row = repeater.closest('.modpress-custom-field-row');
            const rowFieldKey = row ? (String(row.dataset.fieldSlug || row.querySelector('[name^="custom_field_slug"]')?.value || row.dataset.fieldId || fieldIndex || '').trim()) : String(fieldIndex || '').trim();
            const type = repeater.dataset.optionType || 'radio';
            const optionRows = Array.from(repeater.querySelectorAll('.modpress-option-row')).filter((optionRow) => !optionRow.closest('.modpress-option-row-template'));
            optionRows.forEach((optionRow, optionIndex) => {
                const labelInput = optionRow.querySelector('[data-option-role="label"]');
                const valueInput = optionRow.querySelector('[data-option-role="value"]');
                const keyedFieldKey = rowFieldKey || String(fieldIndex || '');
                if (labelInput) {
                    labelInput.name = 'custom_field_type_' + type + '[' + keyedFieldKey + '][' + optionIndex + '][label]';
                }
                if (valueInput) {
                    valueInput.name = 'custom_field_type_' + type + '[' + keyedFieldKey + '][' + optionIndex + '][option]';
                }
            });
        };
        /**
         * Sync the names of custom field repeater fields based on the row.
         *
         * @param {*} row - The custom field row element.
         * @returns void
         * @since 1.0.0
         */
        const syncCustomFieldRepeaterNames = (row) => {
            if (!row) {
                return;
            }

            const fieldIndex = row.dataset.fieldIndex;
            if (!fieldIndex && fieldIndex !== '0') {
                return;
            }

            row.querySelectorAll('.modpress-option-repeater').forEach((repeater) => {
                syncOptionRepeaterNames(repeater, fieldIndex);
            });
        };
        /**
         * Create a new option row within the repeater.
         *
         * @param {*} repeater - The option repeater element.
         * @param {string|number} fieldIndex - The index of the custom field row.
         * @param {number|null} optionIndex - The index of the option row (optional).
         * @returns {HTMLElement|null} The newly created option row element or null if creation failed.
         * @since 1.0.0
         */
        const createOptionRow = (repeater, fieldIndex, optionIndex = null) => {
            if (!repeater) {
                return null;
            }

            const template = repeater.querySelector('.modpress-option-row-template');
            if (!template) {
                return null;
            }

            const items = repeater.querySelector('.modpress-option-repeater-items');
            if (!items) {
                return null;
            }

            const actualRows = Array.from(repeater.querySelectorAll('.modpress-option-row')).filter((row) => !row.closest('.modpress-option-row-template'));
            const resolvedIndex = optionIndex !== null && optionIndex !== undefined ? optionIndex : actualRows.length;

            const clone = template.cloneNode(true);
            clone.classList.remove('d-none');
            clone.classList.remove('modpress-option-row-template');
            clone.classList.add('modpress-option-row');

            if (fieldIndex !== null && fieldIndex !== undefined && fieldIndex !== '') {
                const labelInput = clone.querySelector('[data-option-role="label"]');
                const valueInput = clone.querySelector('[data-option-role="value"]');
                const type = repeater.dataset.optionType || 'radio';
                if (labelInput) {
                    labelInput.name = 'custom_field_type_' + type + '[' + fieldIndex + '][' + resolvedIndex + '][label]';
                }
                if (valueInput) {
                    valueInput.name = 'custom_field_type_' + type + '[' + fieldIndex + '][' + resolvedIndex + '][option]';
                }
            }

            items.appendChild(clone);
            return clone;
        };
        /**
         * Synchronize the type of option repeater rows based on the custom field type.
         *
         * @param {HTMLElement} row - The custom field row element.
         * @returns {void}
         * @since 1.0.0
         */
        const syncOptionRepeaterType = (row) => {
            if (!row) {
                return;
            }

            const typeField = getCustomFieldTypeControl(row);
            const repeaters = row.querySelectorAll('.modpress-option-repeater');
            if (!typeField || !repeaters.length) {
                return;
            }

            const nextType = String(typeField.value || 'text').toLowerCase();
            const optionTypes = ['radio', 'select'];
            repeaters.forEach((repeater) => {
                const repeaterType = String(repeater.dataset.optionType || 'radio').toLowerCase();
                const shouldShow = optionTypes.includes(repeaterType) && repeaterType === nextType;
                repeater.classList.toggle('d-none', !shouldShow);
                const repeatableGroup = repeater.closest('tr');
                if (repeatableGroup) {
                    repeatableGroup.classList.toggle('d-none', !shouldShow);
                }
                syncOptionRepeaterNames(repeater, row.dataset.fieldIndex);
            });
        };
        /**
         * Add a new option row to the repeater.
         *
         * @param {HTMLElement} button - The button element that triggered the addition.
         * @returns {void}
         * @since 1.0.0
         */
        const addOptionRow = (button) => {
            if (!button || button.dataset.modpressOptionAddPending === 'true') {
                return;
            }

            const repeater = button.closest('.modpress-option-repeater');
            if (!repeater) {
                return;
            }

            button.dataset.modpressOptionAddPending = 'true';

            try {
                const fieldRow = button.closest('.modpress-custom-field-row');
                const fieldIndex = fieldRow ? fieldRow.dataset.fieldIndex : null;
                const optionIndex = Array.from(repeater.querySelectorAll('.modpress-option-row')).filter((row) => !row.closest('.modpress-option-row-template')).length;
                const clone = createOptionRow(repeater, fieldIndex, optionIndex);
                if (clone) {
                    syncOptionRepeaterNames(repeater, fieldIndex);
                }
            } finally {
                window.setTimeout(() => {
                    delete button.dataset.modpressOptionAddPending;
                }, 0);
            }
        };
        /**
         * Initializes and handles the actions modal for wiki management, including delete confirmations.
         * 
         * @param {HTMLElement} modal - The actions modal element.
         * @since 1.0.0
         */
        const initActionsModal = (modal = document.getElementById('modpress-actions-modal')) => {
            if (!modal) {
                return;
            }

            const form = modal.querySelector('#modpress-actions-form');
            const actionTitle = modal.querySelector('[data-actions-modal-title]');
            const actionBody = modal.querySelector('[data-actions-modal-body]');
            const actionInput = form?.querySelector('input[name="action"]');
            const nonceInput = form?.querySelector('input[name="modpress_mod_group_nonce"], input[name="modpress_group_nonce"]');
            const modGroupIdInput = form?.querySelector('input[name="modpress_mod_group_id"]');
            const modGroupEntryIdInput = form?.querySelector('input[name="modpress_mod_group_entry_id"]');
            const modGroupKeyInput = form?.querySelector('input[name="modpress_mod_group_key"]');
            const modGroupEntryConfirmationWrap = modal.querySelector('[data-actions-group-entry-confirmation]');
            const modGroupEntryConfirmation = modal.querySelector('#confirm_delete_mod_group_entries');

            modal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger || !trigger.dataset) {
                    return;
                }

                const action = trigger.dataset.modpressAction;
                const modGroupId = trigger.dataset.modpressModGroupId ?? '';
                const modGroupKey = trigger.dataset.modpressModGroupKey ?? '';
                const modGroupEntryId = trigger.dataset.modpressModGroupEntryId ?? '';
                const modGroupTitle = trigger.dataset.modpressModGroupTitle ?? '';
                const modGroupEntryTitle = trigger.dataset.modpressModGroupEntryTitle ?? '';
                const modGroupEntryCount = Number.parseInt(trigger.dataset.modpressModGroupCount ?? '0', 10);

                if (modGroupEntryConfirmation) {
                    modGroupEntryConfirmation.checked = true;
                }

                modGroupIdInput && (modGroupIdInput.value = modGroupId);
                modGroupEntryIdInput && (modGroupEntryIdInput.value = modGroupEntryId);
                modGroupKeyInput && (modGroupKeyInput.value = modGroupKey);

                if ('delete-mod-group' === action) {
                    actionInput && (actionInput.value = 'modpress_delete_group');
                    actionTitle && (actionTitle.textContent = `Delete Mod Group: ${modGroupTitle ? ` ${modGroupTitle}` : ''}`);
                    actionBody && (actionBody.textContent = 'Are you sure you want to delete this mod group?');
                    modGroupEntryConfirmationWrap && (modGroupEntryConfirmationWrap.hidden = !(modGroupEntryCount > 0));
                    modal.querySelector('[data-actions-mod-group-entry-confirmation]')?.removeAttribute('hidden');
                } else if ('delete-mod-group-entry' === action) {
                    actionInput && (actionInput.value = 'modpress_delete_group_entry');
                    actionTitle && (actionTitle.textContent = `Delete Mod Group Entry: ${modGroupEntryTitle ? ` ${modGroupEntryTitle}` : ''}`);
                    actionBody && (actionBody.textContent = 'Are you sure you want to delete this mod group entry?');
                    modGroupEntryConfirmationWrap && (modGroupEntryConfirmationWrap.hidden = true);
                    modal.querySelector('[data-actions-mod-group-entry-confirmation]')?.setAttribute('hidden', '');
                }
            });

            form?.addEventListener('submit', (event) => {
                const action = actionInput?.value || '';
                if ('modpress_delete_mod' === action) {
                    return;
                }
                let nonceInput = form.querySelector('input[name="_wpnonce"]');
                if (!nonceInput) {
                    nonceInput = document.createElement('input');
                    nonceInput.type = 'hidden';
                    nonceInput.name = '_wpnonce';
                    form.appendChild(nonceInput);
                }

                if ('modpress_delete_group' === action) {
                    const groupId = modGroupIdInput?.value || '0';
                    const groupKey = modGroupKeyInput?.value || '';
                    let serverGroupId = form.querySelector('input[name="group_id"]');
                    let serverGroupKey = form.querySelector('input[name="group_edit_key"]');
                    let serverTaxonomy = form.querySelector('input[name="group_slug"]');
                    if (!serverGroupId) {
                        serverGroupId = document.createElement('input');
                        serverGroupId.type = 'hidden';
                        serverGroupId.name = 'group_id';
                        form.appendChild(serverGroupId);
                    }
                    if (!serverGroupKey) {
                        serverGroupKey = document.createElement('input');
                        serverGroupKey.type = 'hidden';
                        serverGroupKey.name = 'group_edit_key';
                        form.appendChild(serverGroupKey);
                    }
                    if (!serverTaxonomy) {
                        serverTaxonomy = document.createElement('input');
                        serverTaxonomy.type = 'hidden';
                        serverTaxonomy.name = 'group_slug';
                        form.appendChild(serverTaxonomy);
                    }
                    serverGroupId.value = groupId;
                    serverGroupKey.value = groupKey;
                    serverTaxonomy.value = groupKey;
                    nonceInput.value = form.querySelector('input[name="modpress_mod_group_nonce"], input[name="modpress_group_nonce"]')?.value || '';
                } else if ('modpress_delete_group_entry' === action) {
                    const entryId = modGroupEntryIdInput?.value || '0';
                    form.querySelectorAll('input[name="group_entry_ids[]"]').forEach((input) => input.remove());
                    let serverEntryId = form.querySelector('input[name="group_entry_id"]');
                    let serverTaxonomy = form.querySelector('input[name="group_slug"]');
                    if (!serverEntryId) {
                        serverEntryId = document.createElement('input');
                        serverEntryId.type = 'hidden';
                        serverEntryId.name = 'group_entry_id';
                        form.appendChild(serverEntryId);
                    }
                    if (!serverTaxonomy) {
                        serverTaxonomy = document.createElement('input');
                        serverTaxonomy.type = 'hidden';
                        serverTaxonomy.name = 'group_slug';
                        form.appendChild(serverTaxonomy);
                    }
                    serverEntryId.value = entryId;
                    serverTaxonomy.value = modGroupKeyInput?.value || '';
                    if ((Number.parseInt(entryId, 10) || 0) <= 0) {
                        const panel = modGroupKeyInput?.value
                            ? document.querySelector('#modpress-taxonomy-pane-' + CSS.escape(modGroupKeyInput.value))
                            : null;
                        const scope = panel || document;
                        scope.querySelectorAll('.modpress-row-checkbox:checked').forEach((checkbox) => {
                            const selectedId = String(checkbox.value || '').trim();
                            if (selectedId === '') {
                                return;
                            }
                            const hiddenInput = document.createElement('input');
                            hiddenInput.type = 'hidden';
                            hiddenInput.name = 'group_entry_ids[]';
                            hiddenInput.value = selectedId;
                            form.appendChild(hiddenInput);
                        });
                    }
                    nonceInput.value = form.querySelector('input[name="modpress_mod_group_entry_nonce"], input[name="modpress_group_entry_nonce"]')?.value || '';
                } else if ('modpress_delete_mod' === action) {
                    return;
                } else {
                    event.preventDefault();
                    console.error('[ModPress] Unknown or missing Mod Group modal action.');
                }
            });
        };
        initActionsModal();
        const syncImagePickerMode = (target) => {
            const fieldWrapper = target?.closest('.modpress-image-field');
            if (!fieldWrapper) {
                return;
            }

            const mode = String(target.value || '').trim();
            const modeConfig = [
                ['.modpress-image-entry-mode-image', 'image'],
                ['.modpress-image-entry-mode-icon', 'icon'],
                ['.modpress-image-entry-mode-url', 'url'],
            ];

            modeConfig.forEach(([selector, expectedMode]) => {
                const modeWrapper = fieldWrapper.querySelector(selector);
                if (!modeWrapper) {
                    return;
                }

                const isActive = mode === expectedMode;
                modeWrapper.style.display = isActive ? '' : 'none';
                modeWrapper.querySelectorAll('input, select, textarea, button').forEach((input) => {
                    input.disabled = !isActive;
                });
            });

            if (mode === 'icon') {
                const iconHidden = fieldWrapper.querySelector('.modpress-fa-picker-container input[type="hidden"]');
                if (iconHidden && (!iconHidden.value || !String(iconHidden.value).includes('fa-'))) {
                    iconHidden.value = 'fas fa-image';
                }
            }
        };

        document.querySelectorAll('.modpress-image-field').forEach((fieldWrapper) => {
            const modeControl = fieldWrapper.querySelector('input[name$="_mode"]:checked')
                || fieldWrapper.querySelector('.modpress-image-picker-mode-input');
            if (modeControl) {
                syncImagePickerMode(modeControl);
            }
        });

        /**
         * Handle change events for various elements on the groups page.
         *
         * This section listens for change events on the document and triggers
         * appropriate synchronization functions based on the target element.
         *
         * @returns {void}
         * @since 1.0.0
         */
        document.addEventListener('change', (event) => {
            const target = event.target;
            if (target.matches('.modpress-row-checkbox')) {
                syncDeleteButtons();
            }

            if (target.matches('.modpress-select-all')) {
                const taxonomy = target.dataset.taxonomy;
                const rows = document.querySelectorAll('.modpress-row-checkbox[data-taxonomy="' + taxonomy + '"]');
                rows.forEach((checkbox) => {
                    checkbox.checked = target.checked;
                }
                );
                syncDeleteButtons();
            }

            if (target.matches('[name^="custom_field_label"]')) {
                syncCustomFieldLabel(target.closest('.modpress-custom-field-row'));
            }

            if (target.matches('[name^="custom_field_slug"]')) {
                const fieldRow = target.closest('.modpress-custom-field-row');
                if (fieldRow) {
                    syncCustomFieldRowNames(fieldRow);
                    syncCustomFieldRepeaterNames(fieldRow);
                }
            }

            if (target.matches('[name^="custom_field_type"]')) {
                const fieldRow = target.closest('.modpress-custom-field-row');
                syncCustomFieldVisibility(fieldRow);
                syncOptionRepeaterType(fieldRow);
            }

            if (target.matches('[name^="custom_field_type_switch"]')) {
                const fieldRow = target.closest('.modpress-custom-field-row');
                syncCustomFieldVisibility(fieldRow);
            }

            if (target.matches('[name="group_parent[]"]')) {
                const modal = target.closest('.modal');
                const parentValues = getSelectedValues(target);
                const parentValue = parentValues[0] || '';
                const parentEntryRow = modal ? modal.querySelector('[id$="-group-parent-entry-row"]') : document.querySelector('[id$="-group-parent-entry-row"]');
                const parentEntrySelect = modal ? modal.querySelector('[name="group_parent_entry[]"]') : document.getElementById('group_parent_entry');
                if (parentEntryRow && parentEntrySelect) {
                    parentEntryRow.classList.toggle('d-none', '' === parentValue);
                }

                if (parentEntrySelect) {
                    setSelectedValues(parentEntrySelect, []);
                    populateParentEntryOptions(getGroupParentEntries(parentValue, modal), [], modal);
                    refreshBootstrapSelect(parentEntrySelect);
                }
            }

            if (target.matches('[name$="_mode"]') || target.matches('.modpress-image-picker-mode-input')) {
                syncImagePickerMode(target);
            }

        });
        /**
         * Hydrate group modal custom fields when a modal is shown.
         *
         * @since 1.0.0
         */
        document.addEventListener('shown.bs.modal', (event) => {
            const modal = event && event.target && event.target.closest ? event.target.closest('.modal') : null;
            if (!modal) {
                return;
            }

            hydrateGroupModalCustomFields(modal);
            modal.querySelectorAll('.modpress-image-field').forEach((fieldWrapper) => {
                const modeControl = fieldWrapper.querySelector('input[name$="_mode"]:checked')
                    || fieldWrapper.querySelector('.modpress-image-picker-mode-input');
                if (modeControl) {
                    syncImagePickerMode(modeControl);
                }
            });
        });
        /**
         * Handle click events for various elements.
         *
         * This section listens for click events on the document and triggers
         * appropriate functions based on the target element.
         * 
         * @returns {void}
         * @since 1.0.0
         */
        document.addEventListener('click', (event) => {
            const groupPageLink = event.target.closest('.modpress-group-page-link');
            if (groupPageLink) {
                event.preventDefault();
                loadGroupEntriesPage(groupPageLink);
                return;
            }

            const deleteRowButton = event.target.closest('[data-role="delete-group-entry"]');
            if (deleteRowButton) {
                return;
            }

            const bulkDeleteButton = event.target.closest('[data-role="bulk-delete-group-entry"], .btn-delete-selected');
            if (bulkDeleteButton) {
                return;
            }

            const button = event.target.closest('[data-role="add-custom-field"]');
            if (button) {
                event.preventDefault();
                try {
                    addCustomFieldRow(button);
                } catch (error) {
                    console.error('[ModPress] Failed to add custom field row.', error);
                }
                return;
            }

            const optionButton = event.target.closest('[data-role="add-option-row"]');
            if (optionButton) {
                event.preventDefault();
                event.stopPropagation();
                addOptionRow(optionButton);
                return;
            }

            const removeOptionButton = event.target.closest('[data-role="remove-option-row"]');
            if (removeOptionButton) {
                event.preventDefault();
                event.stopPropagation();
                const optionRow = removeOptionButton.closest('.modpress-option-row');
                if (optionRow) {
                    optionRow.remove();
                }
                return;
            }

            const deleteGroupButton = event.target.closest('[data-role="delete-group"]');
            if (deleteGroupButton) {
                return;
            }

            const removeButton = event.target.closest('[data-role="remove-custom-field"]');
            if (removeButton) {
                removeFieldRow(removeButton);
            }

            const groupEditButton = event.target.closest('.modpress-tab-edit-btn');
            if (groupEditButton) {
                return;
            }
        });
        bindCustomFieldButtons();
    })();
    /**
     * Changelog Page
     *
     * Builds file and version accordions from the ModPress changelog hierarchy.
     * @since 1.0.0
     */
    const changelogPage = document.querySelector('.modpress-changelog-page');
    changelogPage && (() => {
        const modal = changelogPage.querySelector('#modpress-changelog-modal');
        if (!modal) {
            return;
        }
        const refreshSelect = (select) => {
            if (!select) {
                return;
            }
            if (window.Selectpicker && typeof window.Selectpicker.getOrCreateInstance === 'function') {
                window.Selectpicker.getOrCreateInstance(select)?.refresh();
            }
        };
        const setChangeTypeValue = (select, value) => {
            if (!select) {
                return;
            }
            const values = Array.isArray(value)
                ? value
                : [value];
            const rawValues = values
                .map((item) => {
                    if (item && typeof item === 'object') {
                        return item.type ?? item.term_id ?? item.value ?? '';
                    }
                    return item;
                })
                .map((item) => String(item ?? '').trim())
                .filter((item) => item !== '');
            const rawValue = rawValues[0] || '';
            select.dataset.modpressChangeType = rawValue;

            const optionExists = Array.from(select.options || []).some(
                (option) => String(option.value || '').trim() === rawValue,
            );
            const nextValue = optionExists ? rawValue : '';
            select.value = nextValue;

            if (window.Selectpicker
                && typeof window.Selectpicker.getInstance === 'function') {
                const picker = window.Selectpicker.getInstance(select);
                if (picker && typeof picker.val === 'function') {
                    picker.val(nextValue);
                }
                if (picker && typeof picker.render === 'function') {
                    picker.render();
                }
            }
            refreshSelect(select);
        };

        const registerDeletedId = (name, postId) => {
            const id = Number.parseInt(String(postId || 0), 10);
            if (!Number.isInteger(id) || id <= 0) {
                return;
            }
            const form = modal.querySelector('form');
            if (!form) {
                return;
            }
            const exists = Array.from(form.querySelectorAll('input[name="' + name + '"]'))
                .some((input) => String(input.value) === String(id));
            if (exists) {
                return;
            }
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = String(id);
            form.appendChild(input);
        };

        const getNextIndex = (container, itemClass, indexClass) => {
            if (!container) {
                return 0;
            }
            let highest = -1;
            container.querySelectorAll(itemClass).forEach((item) => {
                const index = Number.parseInt(String(item.dataset[indexClass] || ''), 10);
                if (Number.isInteger(index) && index > highest) {
                    highest = index;
                }
            });
            return highest + 1;
        };

        const buildVersionRow = (fileItem, fileIndex, version = {}, versionIndex = null) => {
            const accordion = fileItem.querySelector('[data-modpress-changelog-file-versions]');
            const template = fileItem.querySelector('#modpress-changelog-file-version-template');
            if (!accordion || !template?.content?.firstElementChild) {
                return null;
            }

            const rowIndex = Number.isInteger(versionIndex)
                ? versionIndex
                : getNextIndex(accordion, '.modpress-changelog-file-version-item', 'changelogVersionIndex');
            const item = template.content.firstElementChild.cloneNode(true);
            item.dataset.changelogVersionIndex = String(rowIndex);

            const collapseId = 'modpress-changelog-file-version-collapse-' + fileIndex + '-' + rowIndex;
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

            const postId = item.querySelector('input[name="changelog-files[template][versions][template][post_id]"]');
            if (postId) {
                postId.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][post_id]';
                postId.value = String(version.post_id || 0);
            }
            const fileVersionId = item.querySelector('input[name="changelog-files[template][versions][template][file_version_id]"]');
            if (fileVersionId) {
                fileVersionId.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][file_version_id]';
                fileVersionId.value = String(version.file_version_id || 0);
            }
            const attached = item.querySelector('input[name="changelog-files[template][versions][template][attached]"]');
            if (attached) {
                attached.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][attached]';
                attached.value = version.attached ? '1' : '0';
            }
            const versionField = item.querySelector('.modpress-changelog-file-version-value');
            if (versionField) {
                versionField.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][version]';
                versionField.value = typeof version.version === 'string' ? version.version : '';
            }
            const descriptionField = item.querySelector('.modpress-changelog-file-version-description');
            if (descriptionField) {
                descriptionField.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][description]';
                descriptionField.value = typeof version.description === 'string' ? version.description : '';
            }

            const changeRepeater = item.querySelector('[data-modpress-changelog-changes]');
            const changeTemplate = item.querySelector('#modpress-changelog-file-version-changes-template');
            const buildChangeRow = (change = {}, changeIndex = null) => {
                if (!changeRepeater || !changeTemplate?.content?.firstElementChild) {
                    return null;
                }
                const index = Number.isInteger(changeIndex)
                    ? changeIndex
                    : changeRepeater.querySelectorAll('.modpress-changelog-file-version-change').length;
                const changeItem = changeTemplate.content.firstElementChild.cloneNode(true);
                const typeField = changeItem.querySelector('.modpress-changelog-file-version-change-select');
                if (typeField) {
                    typeField.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][changes][' + index + '][type]';
                    setChangeTypeValue(typeField, change.type);
                }
                const textField = changeItem.querySelector('.modpress-changelog-file-version-change-change');
                if (textField) {
                    textField.name = 'changelog_files[' + fileIndex + '][versions][' + rowIndex + '][changes][' + index + '][text]';
                    textField.value = typeof change.text === 'string'
                        ? change.text
                        : (typeof change.description === 'string' ? change.description : '');
                }
                changeItem.querySelector('[data-modpress-changelog-change-remove]')?.addEventListener('click', (event) => {
                    event.preventDefault();
                    changeItem.remove();
                });
                changeRepeater.appendChild(changeItem);
                if (typeField) {
                    setChangeTypeValue(typeField, change.type);
                    window.requestAnimationFrame(() => setChangeTypeValue(typeField, change.type));
                }
                return changeItem;
            };
            const addChange = item.querySelector('[data-modpress-changelog-change-add]');
            if (addChange) {
                addChange.addEventListener('click', (event) => {
                    event.preventDefault();
                    buildChangeRow();
                });
            }
            (Array.isArray(version.changes) ? version.changes : []).forEach((change, changeIndex) => {
                buildChangeRow(change, changeIndex);
            });

            const title = item.querySelector('[data-modpress-file-version-title]');
            if (title) {
                title.textContent = version.version ? String(version.version) : 'New Version';
            }

            const removeButton = item.querySelector('.modpress-changelog-file-version-remove');
            if (removeButton) {
                if (version.attached) {
                    removeButton.classList.add('d-none');
                    removeButton.disabled = true;
                } else {
                    removeButton.addEventListener('click', (event) => {
                        event.preventDefault();
                        registerDeletedId('deleted_changelog_version_ids[]', postId?.value);
                        item.remove();
                    });
                }
            }

            accordion.appendChild(item);
            return item;
        };

        const buildFileRow = (file = {}, fileIndex = null) => {
            const accordion = modal.querySelector('#modpress-changelog-file-accordion');
            const template = modal.querySelector('#modpress-changelog-file-template');
            if (!accordion || !template?.content?.firstElementChild) {
                return null;
            }

            const index = Number.isInteger(fileIndex)
                ? fileIndex
                : getNextIndex(accordion, '.modpress-changelog-file-item', 'changelogFileIndex');
            const item = template.content.firstElementChild.cloneNode(true);
            item.dataset.changelogFileIndex = String(index);
            const collapseId = 'modpress-changelog-file-collapse-' + index;
            const headerButton = item.querySelector('.accordion-button');
            const collapse = item.querySelector('.accordion-collapse');
            if (headerButton) {
                headerButton.setAttribute('data-bs-target', '#' + collapseId);
                headerButton.setAttribute('aria-controls', collapseId);
            }
            if (collapse) {
                collapse.id = collapseId;
                collapse.setAttribute('data-bs-parent', '#modpress-changelog-file-accordion');
            }

            const postId = item.querySelector('input[name="changelog_files[template][post_id]"]');
            if (postId) {
                postId.name = 'changelog_files[' + index + '][post_id]';
                postId.value = String(file.post_id || 0);
            }
            const logicalId = item.querySelector('input[name="changelog_files[template][logical_file_id]"]');
            if (logicalId) {
                logicalId.name = 'changelog_files[' + index + '][logical_file_id]';
                logicalId.value = String(file.logical_file_id || 0);
            }
            const hiddenNameField = item.querySelector('input[name="changelog_files[template][name]"]');
            if (hiddenNameField) {
                hiddenNameField.name = 'changelog_files[' + index + '][name]';
                hiddenNameField.value = typeof file.name === 'string' ? file.name : '';
            }
            const title = item.querySelector('[data-modpress-file-title]');
            if (title) {
                title.textContent = typeof file.name === 'string' ? file.name : 'File';
            }

            const nameField = item.querySelector('[data-modpress-changelog-file-name-field]');
            if (nameField) {
                const text = nameField.querySelector('p');
                if (text) {
                    text.textContent = typeof file.name === 'string' ? file.name : '';
                }
            }

            const addVersion = item.querySelector('[data-modpress-changelog-version-add]');
            if (addVersion) {
                addVersion.addEventListener('click', (event) => {
                    event.preventDefault();
                    buildVersionRow(item, index, { attached: false }, null);
                });
            }

            const versions = Array.isArray(file.versions) ? file.versions : [];
            versions.forEach((version, versionIndex) => {
                buildVersionRow(item, index, version, versionIndex);
            });

            accordion.appendChild(item);
            return item;
        };

        modal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger?.matches('[data-modpress-changelog-mod-id]')) {
                return;
            }
            const modId = String(trigger.dataset.modpressChangelogModId || '0');
            const changelogId = String(trigger.dataset.modpressChangelogId || '0');
            let files = [];
            try {
                files = JSON.parse(trigger.dataset.modpressChangelogFiles || '[]');
            } catch (error) {
                files = [];
            }

            const modIdField = modal.querySelector('[name="modpress-changelog-mod-id"]');
            if (modIdField) {
                modIdField.setAttribute('value', modId);
                modIdField.value = modId;
            }
            const changelogIdField = modal.querySelector('[name="modpress-changelog-id"]');
            if (changelogIdField) {
                changelogIdField.setAttribute('value', changelogId);
                changelogIdField.value = changelogId;
            }

            modal.querySelectorAll(
                'input[name="deleted_changelog_file_ids[]"], input[name="deleted_changelog_version_ids[]"]',
            ).forEach((input) => input.remove());

            const accordion = modal.querySelector('#modpress-changelog-file-accordion');
            if (!accordion) {
                return;
            }
            accordion.innerHTML = '';
            files.forEach((file, index) => buildFileRow(file, index));
        });

        modal.addEventListener('shown.bs.modal', () => {
            modal.querySelectorAll('.modpress-changelog-file-version-change-select').forEach((select) => {
                const savedValue = String(select.dataset.modpressChangeType || '').trim();
                if (savedValue !== '') {
                    setChangeTypeValue(select, savedValue);
                }
            });
        });
    })();

    /**
     * Files Page
     *
     * @since 1.0.0
     */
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