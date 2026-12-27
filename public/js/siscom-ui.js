(function () {
    'use strict';

    const storageKey = 'siscom-theme';
    const body = document.body;
    const toggle = document.querySelector('[data-theme-toggle]');
    const icon = document.querySelector('[data-theme-icon]');

    function setTheme(theme) {
        const dark = theme === 'dark';
        body.classList.toggle('dark-mode', dark);

        if (icon) {
            icon.classList.toggle('fa-moon', !dark);
            icon.classList.toggle('fa-sun', dark);
        }

        if (toggle) {
            toggle.setAttribute('aria-label', dark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
            toggle.setAttribute('title', dark ? 'Tema terang' : 'Tema gelap');
        }
    }

    setTheme(localStorage.getItem(storageKey) || 'light');

    if (toggle) {
        toggle.addEventListener('click', function () {
            const nextTheme = body.classList.contains('dark-mode') ? 'light' : 'dark';
            localStorage.setItem(storageKey, nextTheme);
            setTheme(nextTheme);
        });
    }

    document.querySelectorAll('[data-module-picker]').forEach(function (picker) {
        const inputs = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
        const minimum = Number(picker.dataset.moduleMin || 0);
        const maximum = Number(picker.dataset.moduleMax);
        const allowFullSet = picker.dataset.moduleAllowFull === 'true';
        const counter = picker.querySelector('[data-module-count]');
        const minimumMessage = picker.dataset.moduleMinMessage || 'Pilih minimal ' + minimum + ' modul.';

        function updateModulePicker() {
            const selected = inputs.filter(function (input) { return input.checked; }).length;
            const fullSetSelected = allowFullSet && selected === inputs.length;
            inputs.forEach(function (input) {
                if (input.dataset.moduleLocked === 'true') {
                    input.disabled = true;
                    return;
                }
                input.disabled = !allowFullSet && selected >= maximum && !input.checked;
            });
            if (counter) {
                counter.textContent = allowFullSet
                    ? (fullSetSelected
                        ? selected + ' modul lengkap'
                        : selected + ' dari ' + maximum + ' dipilih')
                    : selected + ' dari ' + maximum + ' dipilih';
            }
            if (inputs[0] && minimum > 0) {
                const invalidPartialSet = allowFullSet && selected > maximum && !fullSetSelected;
                const fullSetMessage = 'Pilih maksimal ' + maximum + ' modul atau seluruh ' + inputs.length + ' modul untuk paket lengkap.';
                inputs[0].setCustomValidity(selected < minimum
                    ? minimumMessage
                    : (invalidPartialSet ? fullSetMessage : ''));
            }
        }

        picker.addEventListener('change', updateModulePicker);
        updateModulePicker();
    });

    const schoolCode = document.getElementById('school-portal-code');
    const newSchoolSettings = document.getElementById('school-new-settings');
    if (schoolCode && newSchoolSettings) {
        function updateLinkMode() {
            const existingSchool = schoolCode.value.trim() !== '';
            newSchoolSettings.disabled = existingSchool;
            newSchoolSettings.classList.toggle('d-none', existingSchool);
        }

        schoolCode.addEventListener('input', updateLinkMode);
        updateLinkMode();
    }

    const submittingForms = new Map();
    document.addEventListener('submit', function (event) {
        const form = event.target;
        const submitter = event.submitter;
        const target = submitter?.getAttribute('formtarget') || form.target;

        if (event.defaultPrevented || form.dataset.noSubmitLock !== undefined || (target && target !== '_self')) {
            return;
        }

        if (submittingForms.has(form)) {
            event.preventDefault();
            return;
        }

        sessionStorage.setItem('siscom-scroll:' + location.pathname, String(window.scrollY));
        if ((submitter?.getAttribute('formmethod') || form.method).toLowerCase() !== 'get') {
            submittingForms.set(form, submitter);
            form.setAttribute('aria-busy', 'true');
            submitter?.setAttribute('aria-disabled', 'true');
        }
    });

    window.addEventListener('pageshow', function () {
        submittingForms.forEach(function (submitter, form) {
            form.removeAttribute('aria-busy');
            submitter?.removeAttribute('aria-disabled');
        });
        submittingForms.clear();
    });

    const scrollKey = 'siscom-scroll:' + location.pathname;
    const storedScroll = sessionStorage.getItem(scrollKey);
    if (storedScroll !== null) {
        sessionStorage.removeItem(scrollKey);
        window.requestAnimationFrame(function () {
            window.scrollTo({ top: Number(storedScroll), behavior: 'auto' });
        });
    }

    document.querySelectorAll('.sis-page-content table.table').forEach(function (table) {
        let region = table.closest('.table-responsive');
        if (!region) {
            region = document.createElement('div');
            region.className = 'table-responsive';
            table.before(region);
            region.append(table);
        }

        const hint = document.createElement('p');
        hint.className = 'sis-table-hint';
        hint.textContent = 'Geser tabel untuk melihat kolom lainnya.';
        hint.hidden = true;
        region.before(hint);

        function updateScrollRegion() {
            const scrollable = region.scrollWidth > region.clientWidth + 1;
            hint.hidden = !scrollable;
            if (scrollable) {
                region.setAttribute('tabindex', '0');
                region.setAttribute('role', 'region');
                region.setAttribute('aria-label', table.caption?.textContent.trim() || 'Tabel data, dapat digulir ke samping');
            } else {
                region.removeAttribute('tabindex');
                region.removeAttribute('role');
                region.removeAttribute('aria-label');
            }
        }

        updateScrollRegion();
        if (typeof ResizeObserver !== 'undefined') {
            const observer = new ResizeObserver(updateScrollRegion);
            observer.observe(region);
            observer.observe(table);
        }
    });

    const alertMessages = new Set();
    document.querySelectorAll('.alert').forEach(function (alert) {
        const message = alert.textContent.replace('×', '').replace(/\s+/g, ' ').trim();

        if (message && alertMessages.has(message)) {
            alert.remove();
            return;
        }

        alertMessages.add(message);
    });

    window.setTimeout(function () {
        if (window.jQuery) {
            window.jQuery('.sis-alert.alert-success, .sis-alert.alert-info').alert('close');
        }
    }, 6000);
})();
