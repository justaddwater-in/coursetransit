<?php
namespace CourseTransit\Controllers;

use CourseTransit\Services\MoodleEnrollmentService;

class EnrollmentsController extends BaseController
{
    public function index()
    {
        $this->render('enrollments/index');
    }

    /** Server-side DataTables from the local learner index; no Moodle roster fetch on page load. */
    public function table()
    {
        check_ajax_referer('coursetransit_nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'coursetransit')], 403);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'coursetransit_learners';
        $draw = isset($_POST['draw']) ? absint($_POST['draw']) : 1;
        $start = isset($_POST['start']) ? absint($_POST['start']) : 0;
        $length = isset($_POST['length']) ? absint($_POST['length']) : 10;
        $length = max(1, min(100, $length));
        $search = isset($_POST['search']['value']) ? sanitize_text_field(wp_unslash($_POST['search']['value'])) : '';

        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
        $where = '';
        $args = [];
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where = ' WHERE learner_name LIKE %s OR email LIKE %s';
            $args = [$like, $like];
        }
        $filtered = $total;
        if ($where !== '') {
            $filtered = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table}{$where}", $args));
        }

        $sql = "SELECT moodle_user_id, learner_name, email, learner_metadata, course_count FROM {$table}{$where} ORDER BY learner_name ASC LIMIT %d OFFSET %d";
        $query_args = $args;
        $query_args[] = $length;
        $query_args[] = $start;
        $learners = $wpdb->get_results($wpdb->prepare($sql, $query_args), ARRAY_A);

        $rows = [];
        foreach ((array) $learners as $learner) {
            $user_id = (int) $learner['moodle_user_id'];
            $name = (string) $learner['learner_name'];
            $email = (string) $learner['email'];
            $course_count = isset($learner['course_count']) ? (int) $learner['course_count'] : 0;
            $metadata = json_decode((string) ($learner['learner_metadata'] ?? ''), true);
            $courses_link = '<a href="#" class="ct-enrollment-view-courses" data-user="' . $user_id . '" data-email="' . esc_attr($email) . '" data-name="' . esc_attr($name) . '" aria-label="' . esc_attr(sprintf(__('View courses for %s', 'coursetransit'), $name)) . '">' . $course_count . '</a>';
            $button = '<button type="button" class="button button-small ct-enrollment-manage" data-user="' . $user_id . '" data-email="' . esc_attr($email) . '" data-name="' . esc_attr($name) . '" style="border-radius:4px;padding:2px 10px;display:inline-flex;align-items:center;gap:4px;"><span class="material-icons" style="font-size:16px;">manage_accounts</span>' . esc_html__('Manage', 'coursetransit') . '</button>';
            $learner_data = ['id' => $user_id, 'name' => $name, 'email' => $email, 'course_count' => $course_count];
            $button = apply_filters('coursetransit_enrollments_manage_button', $button, $learner_data, $user_id);
            $rows[] = [
                'learner' => esc_html($name !== '' ? $name : __('Moodle learner', 'coursetransit')),
                'email' => esc_html($email),
                'courses' => $courses_link,
                'actions' => is_string($button) ? $button : '',
                'user_id' => $user_id,
            ];
        }
        $rows = apply_filters('coursetransit_enrollments_table_rows', $rows, $learners, []);
        wp_send_json([
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtered,
            'data' => array_values((array) $rows),
        ]);
    }

    /** Manual, cursor-based sync. One request processes one Moodle roster batch. */
    public function syncBatch()
    {
        check_ajax_referer('coursetransit_nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'coursetransit')], 403);
        }
        global $wpdb;
        $courses_table = $wpdb->prefix . 'coursetransit_courses';
        $courses = $wpdb->get_results(
            "SELECT moodle_id, fullname FROM {$courses_table} WHERE moodle_id > 1 AND visible = 1 AND last_sync_status = 'success' ORDER BY fullname ASC",
            ARRAY_A
        );
        if (!$courses) {
            wp_send_json_success(['done' => true, 'processed' => 0, 'message' => __('No successfully synced courses found.', 'coursetransit')]);
        }

        $course_index = isset($_POST['course_index']) ? absint($_POST['course_index']) : 0;
        $course_offset = isset($_POST['course_offset']) ? absint($_POST['course_offset']) : 0;
        $sync_token = isset($_POST['sync_token']) ? sanitize_key(wp_unslash($_POST['sync_token'])) : '';
        $new_sync = ($sync_token === '');
        if ($new_sync) {
            $wpdb->query("UPDATE {$wpdb->prefix}coursetransit_learners SET course_count = 0, sync_course_id = 0");
            $sync_token = str_replace('-', '', wp_generate_uuid4());
        }
        if ($course_index >= count($courses)) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}coursetransit_learners WHERE sync_token <> %s", $sync_token));
            $wpdb->query($wpdb->prepare("UPDATE {$wpdb->prefix}coursetransit_learners SET sync_course_id = 0 WHERE sync_token = %s", $sync_token));
            wp_send_json_success(['done' => true, 'processed' => 0, 'sync_token' => $sync_token]);
        }

        $course = $courses[$course_index];
        $batch_size = 50;
        $users = MoodleEnrollmentService::getCourseEnrolledUsers((int) $course['moodle_id'], $batch_size, $course_offset);
        if (isset($users['success']) && $users['success'] === false) {
            wp_send_json_error(['message' => (string) ($users['error'] ?? __('Unable to sync learners from Moodle.', 'coursetransit'))]);
        }

        $learner_table = $wpdb->prefix . 'coursetransit_learners';
        $processed = 0;

        // Fetch existing metadata in one query for the whole Moodle roster batch.
        $batch_user_ids = array_values(array_unique(array_filter(array_map(static function ($user) {
            return absint($user['id'] ?? 0);
        }, (array) $users))));
        $existing_metadata = [];
        if ($batch_user_ids) {
            $id_placeholders = implode(',', array_fill(0, count($batch_user_ids), '%d'));
            $metadata_rows = $wpdb->get_results($wpdb->prepare(
                "SELECT moodle_user_id, learner_metadata FROM {$learner_table} WHERE moodle_user_id IN ({$id_placeholders})",
                ...$batch_user_ids
            ), ARRAY_A);
            foreach ((array) $metadata_rows as $metadata_row) {
                $existing_metadata[absint($metadata_row['moodle_user_id'])] = json_decode((string) $metadata_row['learner_metadata'], true) ?: [];
            }
        }

        $upsert_rows = [];
        $upsert_args = [];
        foreach ((array) $users as $user) {
            if (empty($user['id'])) {
                continue;
            }
            $name = trim((string) ($user['fullname'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($user['firstname'] ?? '') . ' ' . (string) ($user['lastname'] ?? ''));
            }
            $email = sanitize_email((string) ($user['email'] ?? ''));
            $id = absint($user['id']);
            if (!$id) {
                continue;
            }
            // Enrollment indexing does not fetch, process, or refresh profile images.
            // Preserve an already cached local avatar for existing learners.
            $old_metadata = $existing_metadata[$id] ?? [];
            $profile_image = (string) ($old_metadata['profile_image'] ?? '');
            $metadata = wp_json_encode(array_filter([
                'source' => 'moodle_course_roster',
                'profile_image' => $profile_image,
            ], static function ($value) { return $value !== ''; }));
            $upsert_rows[] = '(%d, %s, %s, %s, %s, 1, %d, %s, %s)';
            array_push($upsert_args, $id, $name, $email, $metadata, $sync_token, (int) $course['moodle_id'], current_time('mysql'), current_time('mysql'));
            $processed++;
        }

        // One multi-row upsert replaces one database round-trip per learner.
        if ($upsert_rows) {
            $wpdb->query($wpdb->prepare(
                "INSERT INTO {$learner_table} (moodle_user_id, learner_name, email, learner_metadata, sync_token, course_count, sync_course_id, created_at, updated_at) VALUES " . implode(',', $upsert_rows) . "
                 ON DUPLICATE KEY UPDATE learner_name = VALUES(learner_name), email = VALUES(email), learner_metadata = VALUES(learner_metadata), course_count = course_count + IF(sync_course_id <> VALUES(sync_course_id), 1, 0), sync_course_id = VALUES(sync_course_id), sync_token = VALUES(sync_token), updated_at = VALUES(updated_at)",
                ...$upsert_args
            ));
        }



        $count = count((array) $users);
        if ($count < $batch_size) {
            $course_index++;
            $course_offset = 0;
        } else {
            $course_offset += $count;
        }
        $done = $course_index >= count($courses);
        if ($done) {
            $wpdb->query($wpdb->prepare("DELETE FROM {$learner_table} WHERE sync_token <> %s", $sync_token));
            $wpdb->query($wpdb->prepare("UPDATE {$learner_table} SET sync_course_id = 0 WHERE sync_token = %s", $sync_token));
        }
        wp_send_json_success([
            'done' => $done,
            'sync_token' => $sync_token,
            'course_index' => $course_index,
            'course_offset' => $course_offset,
            'processed' => $processed,
            'course_name' => (string) $course['fullname'],
        ]);
    }

    /** Fetch the selected learner's current course state only when Manage is opened. */
    public function userCourses()
    {
        check_ajax_referer('coursetransit_nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'coursetransit')], 403);
        }
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : (isset($_GET['user_id']) ? absint($_GET['user_id']) : 0);
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : (isset($_GET['email']) ? sanitize_email(wp_unslash($_GET['email'])) : '');
        $view_only = !empty($_POST['view_only']) || !empty($_GET['view_only']);
        global $wpdb;
        $learner_table = $wpdb->prefix . 'coursetransit_learners';

        // Resolve the authoritative Moodle user ID from the learner index. Some
        // DataTables/jQuery combinations can coerce a data-user attribute, so
        // use the indexed email as a fallback instead of failing the drawer.
        $indexed_learner = $user_id ? $wpdb->get_row(
            $wpdb->prepare("SELECT moodle_user_id, email FROM {$learner_table} WHERE moodle_user_id = %d", $user_id),
            ARRAY_A
        ) : null;
        if (!$indexed_learner && $email !== '') {
            $indexed_learner = $wpdb->get_row(
                $wpdb->prepare("SELECT moodle_user_id, email FROM {$learner_table} WHERE email = %s LIMIT 1", $email),
                ARRAY_A
            );
        }
        if (!$indexed_learner || empty($indexed_learner['moodle_user_id'])) {
            wp_send_json_error(['message' => __('Learner is not in the synced learner index. Please run Sync Enrollments.', 'coursetransit')]);
        }
        $user_id = absint($indexed_learner['moodle_user_id']);
        $enrolled_course_ids = MoodleEnrollmentService::getUserEnrolledCourses($user_id);
        if (isset($enrolled_course_ids['success']) && $enrolled_course_ids['success'] === false) {
            wp_send_json_error(['message' => (string) ($enrolled_course_ids['error'] ?? __('Unable to load learner courses.', 'coursetransit'))]);
        }
        $enrolled_course_ids = array_map('absint', (array) $enrolled_course_ids);
        $courses_table = $wpdb->prefix . 'coursetransit_courses';
        $courses = $wpdb->get_results(
            "SELECT id, moodle_id, fullname FROM {$courses_table} WHERE moodle_id > 1 AND visible = 1 AND last_sync_status = 'success' ORDER BY fullname ASC",
            ARRAY_A
        );
        $rows = [];
        foreach ((array) $courses as $course) {
            $is_enrolled = in_array((int) $course['moodle_id'], $enrolled_course_ids, true);
            if ($view_only && !$is_enrolled) {
                continue;
            }
            $rows[] = [
                'course_id' => (int) $course['id'],
                'course_name' => (string) $course['fullname'],
                'moodle_course_id' => (int) $course['moodle_id'],
                'enrolled' => $is_enrolled,
                'action' => $is_enrolled ? 'unenrol' : 'enrol',
                'action_label' => $is_enrolled ? __('Unenrol', 'coursetransit') : __('Enrol', 'coursetransit'),
            ];
        }
        $rows = apply_filters('coursetransit_enrollments_user_courses', $rows, $user_id);
        wp_send_json_success(['data' => array_values((array) $rows), 'user_id' => $user_id]);
    }

    public function action()
    {
        check_ajax_referer('coursetransit_nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'coursetransit')], 403);
        }
        $action = isset($_POST['enrollment_action']) ? sanitize_key(wp_unslash($_POST['enrollment_action'])) : '';
        $course_id = isset($_POST['course_id']) ? absint($_POST['course_id']) : 0;
        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        if (!in_array($action, ['enrol', 'unenrol'], true) || !$course_id || !$user_id) {
            wp_send_json_error(['message' => __('Invalid enrollment action.', 'coursetransit')]);
        }
        global $wpdb;
        $courses_table = $wpdb->prefix . 'coursetransit_courses';
        $learner_table = $wpdb->prefix . 'coursetransit_learners';
        $valid_course = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$courses_table} WHERE id = %d AND moodle_id > 1 AND visible = 1", $course_id));
        $indexed_learner = $wpdb->get_row($wpdb->prepare("SELECT moodle_user_id, email FROM {$learner_table} WHERE moodle_user_id = %d", $user_id), ARRAY_A);
        if (!$valid_course || !$indexed_learner) {
            wp_send_json_error(['message' => __('Invalid learner or synced course.', 'coursetransit')]);
        }
        $email = sanitize_email((string) $indexed_learner['email']);
        do_action('coursetransit_enrollment_before_action', $action, $user_id, $email, $course_id);
        if ($action === 'enrol') {
            if ($email === '') {
                wp_send_json_error(['message' => __('Learner email is required to enrol.', 'coursetransit')]);
            }
            $result = MoodleEnrollmentService::manualEnrolByEmail($email, $course_id);
        } else {
            $result = MoodleEnrollmentService::manualUnenrol($user_id, $course_id);
        }
        $result = apply_filters('coursetransit_enrollment_action_result', $result, $action, $user_id, $email, $course_id);
        do_action('coursetransit_enrollment_after_action', $result, $action, $user_id, $email, $course_id);
        if (empty($result['success'])) {
            wp_send_json_error(['message' => (string) ($result['error'] ?? __('Moodle enrollment action failed.', 'coursetransit'))]);
        }
        wp_send_json_success(['message' => (string) ($result['message'] ?? __('Enrollment updated.', 'coursetransit'))]);
    }


}
