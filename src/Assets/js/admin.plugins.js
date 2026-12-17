const initializePluginSettings = () => {
    const root = document;
    const config = window.modpressSettingsTabs || window.modpressManager || {};

    //
    // --- MODAL HANDLING (Bootstrap-native) ---
    //

    const cleanupModalArtifacts = () => {
        document.body.classList.remove('modal-open');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');

        root.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());

        root.querySelectorAll('.modal.show').forEach((shownModal) => {
            shownModal.classList.remove('show');
            shownModal.style.removeProperty('display');
            shownModal.removeAttribute('aria-modal');
            shownModal.removeAttribute('role');
        });
    };

    const closePluginModal = (modal) => {
        if (!modal) {
            return Promise.resolve();
        }

        const instance = bootstrap.Modal.getInstance(modal) || new bootstrap.Modal(modal);
        return new Promise((resolve) => {
            let finished = false;
            const finish = () => {
                if (finished) {
                    return;
                }
                finished = true;
                root.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('overflow');
                document.body.style.removeProperty('padding-right');
                modal.classList.remove('show');
                modal.style.removeProperty('display');
                modal.removeAttribute('aria-modal');
                modal.removeAttribute('role');
                modal.setAttribute('aria-hidden', 'true');
                instance.dispose();
                resolve();
            };

            modal.addEventListener('hidden.bs.modal', finish, { once: true });
            instance.hide();

            setTimeout(() => {
                finish();
            }, 300);
        });
    };

    const showPluginNotice = (alertMarkup) => {
        const container = root.querySelector('#modpress-settings-panel .modpress-settings-tab-content');
        if (!container || !alertMarkup) return;

        container.querySelectorAll('[data-modpress-alert]').forEach((notice) => notice.remove());
        container.insertAdjacentHTML('afterbegin', alertMarkup);
    };

    const setButtonSaving = (button) => {
        if (!button) {
            return;
        }

        if (!button.dataset.originalHtml) {
            button.dataset.originalHtml = button.innerHTML;
        }

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (button.dataset.savingText || 'Saving...');
    };

    const resetSavingButton = (button) => {
        if (!button || !button.dataset.originalHtml) {
            return;
        }

        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = button.dataset.originalHtml;
    };

    //
    // --- PLUGIN TOGGLE ---
    //

    const togglePlugin = (toggle) => {
        const enabled = toggle.checked;
        toggle.disabled = true;

        window.ModPressAjax.request({
            route: 'plugins/toggle',
            nonce: config.restNonce || config.pluginNonce || config.nonce || '',
            slug: toggle.dataset.pluginSlug || '',
            enabled: enabled ? '1' : '0',
            method: 'POST',
        })
            .catch(() => {
                toggle.checked = !enabled;
            })
            .finally(() => {
                toggle.disabled = false;
            });
    };

    //
    // --- SAVE PLUGIN SETTINGS ---
    //

    const debugLog = (...args) => {
        if (typeof console !== 'undefined') {
            console.log('[ModPress]', ...args);
        }
    };

    const savePluginSettings = (source) => {
        const button = source instanceof HTMLElement ? source : null;
        const modal = button ? button.closest('.modpress-plugin-settings-modal') : source?.closest?.('.modpress-plugin-settings-modal');
        const form = button ? button.form || modal?.querySelector('[data-plugin-settings-form]') : source instanceof HTMLFormElement ? source : modal?.querySelector('[data-plugin-settings-form]');

        if (!modal || !form) {
            debugLog('savePluginSettings: missing modal or form', { source, modal: !!modal, form: !!form });
            return;
        }
        if (!window.ModPressAjax || typeof window.ModPressAjax.request !== 'function') {
            console.error('[ModPress] savePluginSettings: ModPressAjax is not loaded');
            showPluginNotice('Plugin settings could not be submitted because the request client was not loaded.');
            return;
        }

        const saveButton = button || modal.querySelector('[data-plugin-settings-save]');
        if (saveButton) {
            setButtonSaving(saveButton);
        }

        debugLog('savePluginSettings: starting save', {
            slug: form.dataset.pluginSlug || '',
            action: 'modpress_save_plugin_settings',
        });

        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        const settings = {};

        for (const [key, value] of formData.entries()) {
            if (!key.startsWith('settings[') && !key.startsWith('plugin_settings[')) {
                continue;
            }

            const match = key.match(/^settings\[([^\]]+)\](?:\[\])?$|^plugin_settings\[([^\]]+)\](?:\[\])?$/);
            if (!match) {
                continue;
            }

            const fieldName = (match[1] || match[2] || '').trim();
            if (!fieldName) {
                continue;
            }

            if (key.endsWith('[]')) {
                if (!Array.isArray(settings[fieldName])) {
                    settings[fieldName] = [];
                }
                settings[fieldName].push(value);
            } else if (Object.prototype.hasOwnProperty.call(settings, fieldName)) {
                const existing = settings[fieldName];
                const isBooleanDuplicate =
                    (existing === '0' || existing === '1' || existing === true || existing === false)
                    && (value === '0' || value === '1');
                if (isBooleanDuplicate) {
                    settings[fieldName] = existing === '1' || existing === true || value === '1' ? '1' : '0';
                } else if (!Array.isArray(existing)) {
                    settings[fieldName] = [existing, value];
                } else {
                    existing.push(value);
                }
            } else {
                settings[fieldName] = value;
            }
        }

        debugLog('savePluginSettings: parsed payload', { formDataKeys: Object.keys(payload), settings });

        debugLog('savePluginSettings: sending request', {
            route: 'plugins/settings',
            slug: form.dataset.pluginSlug || '',
            settings
        });

        window.ModPressAjax.request({
            route: 'plugins/settings',
            nonce: config.restNonce || config.pluginSettingsNonce || config.nonce || '',
            slug: form.dataset.pluginSlug || '',
            settings,
            plugin_settings: settings,
            method: 'POST',
        })
            .then(() => {
                debugLog('savePluginSettings: response received');
                return closePluginModal(modal).then(() => {
                    window.location.reload();
                });
            })
            .catch((error) => {
                console.error('[ModPress] savePluginSettings: failed', error);
                if (saveButton) {
                    resetSavingButton(saveButton);
                }
                if (error && error.message) {
                    showPluginNotice(error.message);
                }
            })
            .finally(() => {
                if (saveButton) {
                    resetSavingButton(saveButton);
                }
            });
    };

    const getScopeControl = (field, key) => {
        const scopes = [field.closest('form'), document];
        for (const scope of scopes) {
            if (!scope) continue;
            const candidates = scope.querySelectorAll('[name]');
            for (const candidate of candidates) {
                const name = candidate.getAttribute('name') || '';
                if (name === key || name === `settings[${key}]`) {
                    return candidate;
                }
            }
        }

        return null;
    };

    const getFormControlValue = (control) => {
        if (!control) {
            return '';
        }

        if (control.type === 'checkbox') {
            return control.checked ? '1' : '0';
        }

        if (control.type === 'radio') {
            const checked = control.form?.querySelector(`input[name="${control.name}"]:checked`);
            return checked ? String(checked.value ?? '') : '';
        }

        return String(control.value ?? '');
    };

    const matchesSingleRule = (field, key, expected) => {
        const input = getScopeControl(field, key);
        const actual = getFormControlValue(input);

        if (Array.isArray(expected)) {
            return expected.some((candidate) => String(candidate) === actual);
        }

        return String(expected ?? '') === actual;
    };

    const matchesCondition = (field, ruleSet) => {
        if (!ruleSet || typeof ruleSet !== 'object') {
            return true;
        }

        if (Array.isArray(ruleSet)) {
            if (ruleSet.length === 0) {
                return true;
            }

            return ruleSet.some((item) => matchesCondition(field, item));
        }

        return Object.entries(ruleSet).every(([key, expected]) => matchesSingleRule(field, key, expected));
    };

    const applyConditionalFieldVisibility = () => {
        root.querySelectorAll('[data-modpress-visible-when], [data-modpress-required-when]').forEach((field) => {
            const visibleRule = field.dataset.modpressVisibleWhen ? JSON.parse(field.dataset.modpressVisibleWhen) : null;
            const requiredRule = field.dataset.modpressRequiredWhen ? JSON.parse(field.dataset.modpressRequiredWhen) : null;
            const visible = matchesCondition(field, visibleRule) || !visibleRule;
            const required = matchesCondition(field, requiredRule) || !requiredRule;
            const showField = visible && required;

            field.style.display = showField ? '' : 'none';
            field.hidden = !showField;

            field.querySelectorAll('input, select, textarea, button').forEach((input) => {
                input.disabled = !showField;
            });
        });
    };

    //
    // --- EVENT LISTENERS ---
    //

    root.addEventListener('submit', (event) => {
        const form = event.target.closest?.('[data-plugin-settings-form]');
        if (!form) {
            return;
        }

        event.preventDefault();
        savePluginSettings(form);
    }, true);

    root.addEventListener('click', (event) => {
        // Open modal
        const trigger = event.target.closest?.('[data-bs-toggle="modal"][data-bs-target]');
        if (trigger) {
            return; // Let Bootstrap handle native modal opening
        }

        // Close modal
        const dismiss = event.target.closest?.('.modpress-plugin-settings-modal [data-bs-dismiss="modal"]');
        if (dismiss) {
            event.preventDefault();
            const modal = dismiss.closest('.modpress-plugin-settings-modal');
            closePluginModal(modal);
            return;
        }

        // Save settings
        const save = event.target.closest?.('[data-plugin-settings-save]');
        if (save) {
            event.preventDefault();
            savePluginSettings(save);
        }
    }, true);

    root.addEventListener('change', (event) => {
        const toggle = event.target.closest?.('[data-modpress-plugin-toggle]');
        if (toggle) {
            togglePlugin(toggle);
        }

        const target = event.target;
        const fieldName = target && target.getAttribute ? target.getAttribute('name') : '';
        if (fieldName && (fieldName.startsWith('settings[') || fieldName === 'fontawesome_type')) {
            applyConditionalFieldVisibility();
        }
    }, true);

    root.addEventListener('input', (event) => {
        const target = event.target;
        const fieldName = target && target.getAttribute ? target.getAttribute('name') : '';
        if (fieldName && (fieldName.startsWith('settings[') || fieldName === 'fontawesome_type')) {
            applyConditionalFieldVisibility();
        }
    }, true);

    applyConditionalFieldVisibility();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePluginSettings, { once: true });
} else {
    initializePluginSettings();
}
