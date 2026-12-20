/**
 * Mod Changelog Manager JS
 *
 * @package: ModPress
 * @subpackage: Admin\Manager\Mods
 * @version 1.0.0
 * @since 1.0.0
 */
(() => {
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
})();
