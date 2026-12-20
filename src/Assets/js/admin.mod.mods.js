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
})();
