jQuery(function ($) {
    const config = window.CourseTransitEnrollments || {};
    const $table = $('#coursetransit-enrollments-table');
    const $drawer = $('#coursetransitEnrollmentManageModal');
    let activeLearner = { id: 0, email: '', name: '' };
    let viewOnlyCourses = false;
    let refreshPending = false;

    function finishSyncRefresh() {
        if (!refreshPending) return;
        refreshPending = false;
        if (window.Swal && Swal.close) Swal.close();
        $('#ct-enrollment-sync').prop('disabled', false).text('Sync Enrollments');
    }

    function notice(message, success) {
        if (window.Swal && Swal.fire) {
            Swal.fire({ icon: success ? 'success' : 'error', text: message });
        } else {
            window.alert(message);
        }
    }

    function request(data, method) {
        return $.ajax({
            url: config.ajax_url,
            method: method || 'POST',
            data: $.extend({ _ajax_nonce: config.nonce }, data)
        });
    }

    const table = $table.DataTable({
        processing: false,
        serverSide: true,
        pageLength: 10,
        lengthChange: false,
        searching: true,
        ordering: false,
        autoWidth: false,
        ajax: {
            url: config.ajax_url,
            type: 'POST',
            data: function (d) {
                d.action = 'coursetransit_enrollments_table';
                d._ajax_nonce = config.nonce;
            },
            dataSrc: 'data',
            error: function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                notice(message || 'Could not load the learner index. Please run Sync Enrollments if this is the first use.', false);
                finishSyncRefresh();
            }
        },
        language: {
            search: '',
            emptyTable: 'No learners found.',
            processing: ''
        },
        columns: [
            { data: null, defaultContent: '', render: function (data, type, row, meta) {
                return meta.settings._iDisplayStart + meta.row + 1;
            }, searchable: false },
            { data: 'learner', defaultContent: '' },
            { data: 'email', defaultContent: '' },
            { data: 'courses', defaultContent: '—', searchable: false },
            { data: 'actions', defaultContent: '', orderable: false, searchable: false }
        ],
        columnDefs: [{ targets: [0, 3, 4], className: 'text-center' }]
    });

    function styleTableSearch() {
        $table.closest('.dataTables_wrapper').find('.dataTables_filter input')
            .addClass('form-control')
            .attr('placeholder', 'Search learners…');
    }
    styleTableSearch();
    $table.on('init.dt draw.dt', styleTableSearch);
    table.on('draw', function () { table.columns.adjust(); });

    $('#ct-enrollment-sync').on('click', function () {
        const $button = $(this);
        let cursor = { course_index: 0, course_offset: 0, sync_token: '' };
        let running = true;
        $button.prop('disabled', true).text('Syncing…');
        if (window.Swal && Swal.fire) {
            Swal.fire({
                title: 'Syncing enrollments…',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => Swal.showLoading()
            });
        }

        function nextBatch() {
            if (!running) return;
            request($.extend({ action: 'coursetransit_enrollments_sync_batch' }, cursor), 'POST')
                .done(function (res) {
                    if (!res || !res.success) {
                        running = false;
                        if (window.Swal && Swal.close) Swal.close();
                        notice(res && res.data && res.data.message ? res.data.message : 'Learner sync failed.', false);
                        return;
                    }
                    const data = res.data || {};
                    cursor = {
                        course_index: parseInt(data.course_index || 0, 10),
                        course_offset: parseInt(data.course_offset || 0, 10),
                        sync_token: String(data.sync_token || cursor.sync_token || '')
                    };
                    if (data.done) {
                        running = false;
                        // Keep the Courses-style SweetAlert loader visible while the refreshed
                        // learner table completes its AJAX request, preventing empty/loading
                        // table text from flashing behind the loader.
                        refreshPending = true;
                        table.ajax.reload(function () {
                            finishSyncRefresh();
                        }, false);
                        return;
                    }
                    nextBatch();
                })
                .fail(function (xhr) {
                    running = false;
                    const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                    if (window.Swal && Swal.close) Swal.close();
                    notice(message || 'Learner sync failed. Please try again.', false);
                })
                .always(function () {
                    if (!running && !refreshPending) $button.prop('disabled', false).text('Sync Enrollments');
                });
        }
        nextBatch();
    });

    function loadLearnerCourses(viewOnly) {
        viewOnlyCourses = !!viewOnly;
        $('#ct-enrollment-course-action-heading').text(viewOnlyCourses ? 'Status' : 'Action');
        $('#ct-enrollment-course-loading').removeClass('d-none').text('Loading courses…');
        $('#ct-enrollment-course-error').addClass('d-none').text('');
        $('#ct-enrollment-course-table-wrap').addClass('d-none');
        $('#ct-enrollment-course-empty').addClass('d-none');

        request({
            action: 'coursetransit_enrollment_user_courses',
            user_id: activeLearner.id,
            email: activeLearner.email,
            view_only: viewOnlyCourses ? 1 : 0
        }).done(function (res) {
            $('#ct-enrollment-course-loading').addClass('d-none');
            if (!res || !res.success) {
                $('#ct-enrollment-course-error').removeClass('d-none').text(
                    res && res.data && res.data.message ? res.data.message : 'Could not load learner courses.'
                );
                return;
            }

            if (res.data && res.data.user_id) {
                activeLearner.id = parseInt(res.data.user_id, 10) || activeLearner.id;
            }
            const courses = (res.data && res.data.data) || [];
            const $tbody = $('#ct-enrollment-course-table tbody').empty();
            if (!courses.length) {
                $('#ct-enrollment-course-empty').removeClass('d-none');
                return;
            }

            courses.forEach(function (course) {
                const action = course.enrolled ? 'unenrol' : 'enrol';
                const label = course.enrolled ? 'Unenrol' : 'Enrol';
                const $row = $('<tr>');
                $('<td>').text(course.course_name || '').appendTo($row);
                if (viewOnlyCourses) {
                    $('<td class="text-center">').html('<span class="badge badge-success">Enrolled</span>').appendTo($row);
                } else {
                    const $button = $('<button type="button" class="button button-small button-secondary ct-enrollment-course-action">')
                        .text(label)
                        .attr('data-action', action)
                        .attr('data-course', course.course_id)
                        .attr('data-user', activeLearner.id)
                        .attr('data-email', activeLearner.email);
                    $('<td class="text-center">').append($button).appendTo($row);
                }
                $tbody.append($row);
            });
            $('#ct-enrollment-course-table-wrap').removeClass('d-none');
        }).fail(function (xhr) {
            $('#ct-enrollment-course-loading').addClass('d-none');
            const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
            $('#ct-enrollment-course-error').removeClass('d-none').text(message || 'Could not connect to Moodle.');
        });
    }

    $(document).on('click', '.ct-enrollment-view-courses', function (e) {
        e.preventDefault();
        const $link = $(this);
        activeLearner = {
            id: parseInt($link.data('user'), 10) || 0,
            email: String($link.data('email') || ''),
            name: String($link.data('name') || '')
        };
        $('#ct-enrollment-manage-learner').text(activeLearner.name + (activeLearner.email ? ' · ' + activeLearner.email : ''));
        $drawer.find('.modal-title').text('Learner Courses');
        bootstrap.Modal.getOrCreateInstance($drawer[0]).show();
        loadLearnerCourses(true);
    });

    $(document).on('click', '.ct-enrollment-manage', function () {
        const $button = $(this);
        activeLearner = {
            id: parseInt($button.data('user'), 10) || 0,
            email: String($button.data('email') || ''),
            name: String($button.data('name') || '')
        };
        $('#ct-enrollment-manage-learner').text(
            activeLearner.name + (activeLearner.email ? ' · ' + activeLearner.email : '')
        );
        $drawer.find('.modal-title').text('Manage Enrollments');
        bootstrap.Modal.getOrCreateInstance($drawer[0]).show();
        loadLearnerCourses(false);
    });

    // Match the existing Instructor drawer's right-side slide animation.
    $drawer.on('shown.bs.modal', function () {
        $(this).find('.modal-dialog').css('transform', 'translateX(0)');
    });
    $drawer.on('hide.bs.modal', function () {
        $(this).find('.modal-dialog').css('transform', 'translateX(100%)');
    });

    $(document).on('click', '.ct-enrollment-course-action', function () {
        const $button = $(this);
        const action = String($button.data('action') || '');
        const send = function () {
            $button.prop('disabled', true).text(action === 'enrol' ? 'Enrolling…' : 'Unenrolling…');
            request({
                action: 'coursetransit_enrollment_action',
                enrollment_action: action,
                user_id: activeLearner.id,
                email: activeLearner.email,
                course_id: $button.data('course')
            }, 'POST').done(function (res) {
                notice(
                    res && res.success
                        ? (res.data.message || 'Enrollment updated.')
                        : (res && res.data && res.data.message || 'Enrollment update failed.'),
                    !!(res && res.success)
                );
                if (res && res.success) loadLearnerCourses();
            }).fail(function (xhr) {
                const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                notice(message || 'Enrollment update failed.', false);
            }).always(function () {
                $button.prop('disabled', false).text(action === 'enrol' ? 'Enrol' : 'Unenrol');
            });
        };

        const courseName = String($button.closest('tr').children('td').first().text() || 'this course').trim();
        const learnerName = String(activeLearner.name || 'this learner').trim();
        const isUnenrol = action === 'unenrol';
        const confirmation = {
            icon: isUnenrol ? 'warning' : 'question',
            title: isUnenrol ? 'Unenrol learner?' : 'Enrol learner?',
            text: isUnenrol
                ? 'Are you sure you want to unenrol ' + learnerName + ' from “' + courseName + '”? The Moodle account and WooCommerce order will remain.'
                : 'Are you sure you want to enrol ' + learnerName + ' in “' + courseName + '”?',
            showCancelButton: true,
            confirmButtonText: isUnenrol ? 'Unenrol' : 'Enrol',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        };

        if (window.Swal && Swal.fire) {
            Swal.fire(confirmation).then(function (result) {
                if (result.isConfirmed) send();
            });
        } else {
            const fallbackMessage = isUnenrol
                ? 'Unenrol ' + learnerName + ' from “' + courseName + '”?'
                : 'Enrol ' + learnerName + ' in “' + courseName + '”?';
            if (window.confirm(fallbackMessage)) send();
        }
    });
});
