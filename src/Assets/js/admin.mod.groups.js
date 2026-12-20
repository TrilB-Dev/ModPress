/**
 * Mod Groups Manager JS
 *
 * @package: ModPress
 * @subpackage: Admin\Manager\Mods
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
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
})();
