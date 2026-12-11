(function (window, document) {
    'use strict';

    /**
     * Shared CourseTransit course picker.
     * The native select remains authoritative for form serialization and saves.
     */
    window.CourseTransitCoursePicker = window.CourseTransitCoursePicker || {};

    window.CourseTransitCoursePicker.init = function (select, options) {
        if (!select) return;
        if (select.dataset.ctPickerInitialized === '1') {
            if (typeof select._ctCoursePickerRender === 'function') select._ctCoursePickerRender();
            return select.parentElement.querySelector('.ct-course-picker');
        }
        options = options || {};

        const wrapper = document.createElement('div');
        wrapper.className = 'ct-course-picker';
        wrapper.innerHTML = `
            <div class="ct-course-picker-toolbar">
                <input type="search" class="form-control ct-course-picker-search" placeholder="Search courses..." aria-label="Search courses">
                <select class="ct-course-picker-visibility" aria-label="Course visibility filter">
                    <option value="all">All courses</option>
                </select>
            </div>
            <div class="ct-course-picker-tabs">
                <button type="button" class="is-active" data-filter="all">All courses</button>
                <button type="button" data-filter="selected">Show selected <span class="ct-course-picker-selected-tab-count"></span></button>
            </div>
            <div class="ct-course-picker-select-row">
                <label class="ct-course-picker-select-all"><input type="checkbox" class="ct-course-picker-select-all-checkbox"> Select all filtered</label>
                <button type="button" class="ct-course-picker-clear">Clear</button>
            </div>
            <div class="ct-course-picker-list"></div>`;

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);
        select.classList.add('ct-course-picker-source');
        select.dataset.ctPickerInitialized = '1';
        wrapper.dataset.filter = 'all';

        const search = wrapper.querySelector('.ct-course-picker-search');
        const selectedTabCount = wrapper.querySelector('.ct-course-picker-selected-tab-count');
        const selectAllCheckbox = wrapper.querySelector('.ct-course-picker-select-all-checkbox');
        const visibilityFilter = wrapper.querySelector('.ct-course-picker-visibility');
        const list = wrapper.querySelector('.ct-course-picker-list');

        function render() {
            const term = search.value.trim().toLowerCase();
            const selectedOnly = wrapper.dataset.filter === 'selected';
            const optionsList = Array.from(select.options).filter(option => option.value);
            const selectedCount = optionsList.filter(option => option.selected).length;
            selectedTabCount.textContent = selectedCount ? '(' + selectedCount + ')' : '';
            list.innerHTML = '';

            const visible = optionsList.filter(option =>
                (!term || option.text.toLowerCase().includes(term)) && (!selectedOnly || option.selected)
            );
            selectAllCheckbox.checked = visible.length > 0 && visible.every(option => option.selected);
            selectAllCheckbox.indeterminate = visible.some(option => option.selected) && !selectAllCheckbox.checked;

            if (!visible.length) {
                const empty = document.createElement('div');
                empty.className = 'ct-course-picker-empty';
                empty.textContent = selectedOnly ? 'No courses selected.' : 'No courses found.';
                list.appendChild(empty);
                return;
            }

            visible.forEach(option => {
                const label = document.createElement('label');
                label.className = 'ct-course-picker-item' + (option.selected ? ' is-selected' : '');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = option.selected;
                const copy = document.createElement('span');
                copy.className = 'ct-course-picker-copy';
                const name = document.createElement('span');
                name.className = 'ct-course-picker-name';
                name.textContent = option.text;
                copy.appendChild(name);
                label.append(checkbox, copy);
                checkbox.addEventListener('change', function () {
                    option.selected = checkbox.checked;
                    if (window.jQuery) window.jQuery(select).trigger('change');
                    render();
                });
                list.appendChild(label);
            });
        }

        search.addEventListener('input', render);
        visibilityFilter.addEventListener('change', render);
        selectAllCheckbox.addEventListener('change', function () {
            const term = search.value.trim().toLowerCase();
            const selectedOnly = wrapper.dataset.filter === 'selected';
            Array.from(select.options).forEach(option => {
                if (!option.value) return;
                const matches = (!term || option.text.toLowerCase().includes(term)) && (!selectedOnly || option.selected);
                if (matches) option.selected = selectAllCheckbox.checked;
            });
            if (window.jQuery) window.jQuery(select).trigger('change');
            render();
        });
        wrapper.querySelectorAll('[data-filter]').forEach(button => {
            button.addEventListener('click', function () {
                wrapper.dataset.filter = button.dataset.filter;
                wrapper.querySelectorAll('[data-filter]').forEach(tab => tab.classList.toggle('is-active', tab === button));
                render();
            });
        });

        wrapper.querySelector('.ct-course-picker-clear').addEventListener('click', function () {
            Array.from(select.options).forEach(option => { if (option.value) option.selected = false; });
            if (window.jQuery) window.jQuery(select).trigger('change');
            render();
        });

        select.addEventListener('change', render);
        select._ctCoursePickerRender = render;
        render();
        if (typeof options.onReady === 'function') options.onReady(wrapper);
        return wrapper;
    };
})(window, document);
