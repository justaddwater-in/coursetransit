<?php
namespace CourseTransit\Services;

use CourseTransit\Support\Logger;
use CourseTransit\Services\EmailTemplate;
use CourseTransit\Emails\Mailer;

class MoodleEnrollmentService
{
    public static function enroll(string $email, string $first, string $last, string $phone, string $city, string $country, string $address, int $product_id): bool
    {
        global $wpdb;

        Logger::log('ENROLL START', [
            'email' => $email,
            'product_id' => $product_id,
        ]);

        $settings = get_option('coursetransit_settings', []);
        if (empty($settings['moodle_url']) || empty($settings['moodle_token'])) {
            Logger::log('ENROLLMENT FAILED', 'Moodle settings missing');
            return false;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $course = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT moodle_id FROM " . esc_sql($wpdb->prefix . 'coursetransit_courses') . " WHERE wc_product_id = %d",
                $product_id
            )
        );

        if (!$course) {
            Logger::log('ENROLLMENT FAILED', 'No course mapping found');
            return false;
        }

        $moodle_url = rtrim($settings['moodle_url'], '/');
        $token = $settings['moodle_token'];

        $username = strtolower(trim($email));
        $password = null;

        // ---------------------------------
        // CHECK IF USER EXISTS FIRST
        // ---------------------------------
        $existing = self::call($moodle_url, $token, 'core_user_get_users_by_field', [
            'field' => 'email',
            'values' => [$email],
        ]);

        $user_id = null;

        if (isset($existing[0]['id'])) {

            $user_id = (int) $existing[0]['id'];

            Logger::log('USER FOUND (SKIP CREATE)', [
                'email' => $email,
                'user_id' => $user_id
            ]);

            $user_update = [
                'id' => $user_id,
            ];

            if (!empty($phone)) {
                $user_update['phone1'] = trim($phone);
            }

            if (!empty($city)) {
                $user_update['city'] = trim($city);
            }

            if (!empty($country)) {
                $user_update['country'] = strtoupper(trim($country));
            }

            if (!empty($address)) {
                $user_update['address'] = trim($address);
            }

            if (count($user_update) > 1) {
                self::call(
                    $moodle_url,
                    $token,
                    'core_user_update_users',
                    [
                        'users' => [$user_update]
                    ]
                );
            }

        } else {

            // ---------------------------------
            // CREATE USER
            // ---------------------------------
            $password = self::generateStrongPassword();

            $created = self::call($moodle_url, $token, 'core_user_create_users', [
                'users' => [
                    [
                        'username' => $username,
                        'password' => $password,
                        'email' => $email,
                        'firstname' => $first ?: 'Student',
                        'lastname' => $last ?: 'User',
                        'auth' => 'manual',
                        'phone1' => trim($phone),
                        'city' => trim($city),
                        'country' => strtoupper(trim($country)),
                        'address' => trim($address),
                    ]
                ]
            ]);

            if (isset($created[0]['id'])) {
                $user_id = (int) $created[0]['id'];
            } elseif (
                isset($created['success']) &&
                $created['success'] === true &&
                !empty($created['data'][0]['id'])
            ) {
                $user_id = (int) $created['data'][0]['id'];
            } else {
                Logger::log('USER CREATE FAILED RESPONSE', $created);
            }
        }

        // ---------------------------------
        // FALLBACK: Lookup
        // ---------------------------------
        if (!$user_id) {

            Logger::log('CREATE FAILED → LOOKUP', ['email' => $email]);

            $existing = self::call($moodle_url, $token, 'core_user_get_users_by_field', [
                'field' => 'email',
                'values' => [$email],
            ]);

            if (
                isset($existing['success']) &&
                $existing['success'] === true &&
                !empty($existing['data'][0]['id'])
            ) {
                $user_id = (int) $existing['data'][0]['id'];
            } elseif (isset($existing[0]['id'])) {
                $user_id = (int) $existing[0]['id'];
            } else {
                Logger::log('USER LOOKUP FAILED RESPONSE', $existing);
            }
        }

        if (!$user_id) {
            Logger::log('ENROLLMENT FAILED', 'User creation failed');
            return false;
        }

        // ---------------------------------
        // COURSE DURATION
        // ---------------------------------
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        $courseDates = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT start_date, end_date FROM " . esc_sql($wpdb->prefix . 'coursetransit_courses') . " WHERE moodle_id = %d",
                $course->moodle_id
            )
        );

        // ---------------------------------
        // ENROLLMENT PERIOD
        // ---------------------------------

        $product_enrollment = get_post_meta(
            $product_id,
            '_coursetransit_enrollment_period',
            true
        );

        $product_enrollment = $product_enrollment !== ''
            ? (int) $product_enrollment
            : null;

        $default_enrollment = (int) (
            $settings['default_enrollment_period']
            ?? 0
        );

        // Product setting takes priority
        $enrollment_days = $product_enrollment !== null
            ? $product_enrollment
            : $default_enrollment;

        $timestart = time();

        $enrolment = [
            'roleid' => 5,
            'userid' => $user_id,
            'courseid' => $course->moodle_id,
            'timestart' => $timestart,
        ];

        // Add timeend only when not lifetime
        if ($enrollment_days > 0) {

            $enrolment['timeend'] = strtotime(
                "+{$enrollment_days} days",
                $timestart
            );

        }

        $enrol_response = self::call(
            $moodle_url,
            $token,
            'enrol_manual_enrol_users',
            [
                'enrolments' => [
                    $enrolment
                ]
            ]
        );

        if (
            (isset($enrol_response['success']) && $enrol_response['success'] === true)
            || $enrol_response === null
            || $enrol_response === []
        ) {
            Logger::log('ENROLLMENT SUCCESS', [
                'user_id' => $user_id,
                'course_id' => $course->moodle_id,
            ]);
        } else {
            Logger::log('ENROLLMENT FAILED', [
                'response' => $enrol_response
            ]);
            return false;
        }

        // ---------------------------------
        // EMAIL
        // ---------------------------------
        $product = wc_get_product($product_id);
        $course_name = $product ? $product->get_name() : 'Your course';
        $is_new_user = !empty($password);

        self::sendEnrollmentEmail(
            $email,
            $first,
            $last,
            $username,
            $password ?? '',
            $course_name,
            $is_new_user
        );

        return true;
    }

    /**
     * Read Moodle's actual course roster for the CourseTransit Enrollments screen.
     * The course ID must be a Moodle ID from the synced CourseTransit mapping.
     */
    public static function getCourseEnrolledUsers(int $moodle_course_id, int $limit = 50, int $offset = 0): array
    {
        $settings = get_option('coursetransit_settings', []);
        $base = trim((string) ($settings['moodle_url'] ?? ''));
        $token = trim((string) ($settings['moodle_token'] ?? ''));
        if ($base === '' || $token === '' || $moodle_course_id < 2) {
            return ['success' => false, 'error' => __('Moodle connection or course mapping is missing.', 'coursetransit')];
        }

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $result = self::call($base, $token, 'core_enrol_get_enrolled_users', [
            'courseid' => $moodle_course_id,
            'options' => [
                ['name' => 'limitnumber', 'value' => $limit],
                ['name' => 'limitfrom', 'value' => $offset],
                ['name' => 'userfields', 'value' => 'id,fullname,email,firstname,lastname'],
            ],
        ]);
        if (is_array($result) && isset($result['success']) && $result['success'] === false) {
            return $result;
        }
        return is_array($result) ? $result : [];
    }

    /**
     * Return the Moodle course IDs for a learner with one Moodle API request.
     * This is used by the Enrollments drawer instead of downloading every course roster.
     */
    public static function getUserEnrolledCourses(int $user_id): array
    {
        $settings = get_option('coursetransit_settings', []);
        $base = trim((string) ($settings['moodle_url'] ?? ''));
        $token = trim((string) ($settings['moodle_token'] ?? ''));
        if ($base === '' || $token === '' || $user_id < 1) {
            return ['success' => false, 'error' => __('Moodle connection or learner is missing.', 'coursetransit')];
        }

        $courses = self::call($base, $token, 'core_enrol_get_users_courses', [
            'userid' => $user_id,
            'returnusercount' => 0,
        ]);
        if (is_array($courses) && isset($courses['success']) && $courses['success'] === false) {
            return $courses;
        }

        $course_ids = [];
        foreach ((array) $courses as $course) {
            if (!empty($course['id'])) {
                $course_ids[] = (int) $course['id'];
            }
        }
        return array_values(array_unique($course_ids));
    }

    /** Find an existing Moodle account by email for the enrollment manager. */
    public static function getMoodleUserByEmail(string $email): array
    {
        $settings = get_option('coursetransit_settings', []);
        $base = trim((string) ($settings['moodle_url'] ?? ''));
        $token = trim((string) ($settings['moodle_token'] ?? ''));
        if ($base === '' || $token === '') {
            return ['success' => false, 'error' => __('Moodle connection settings are missing.', 'coursetransit')];
        }
        $users = self::call($base, $token, 'core_user_get_users_by_field', [
            'field' => 'email', 'values' => [sanitize_email($email)],
        ]);
        if (is_array($users) && isset($users['success']) && $users['success'] === false) {
            return $users;
        }
        return is_array($users) && !empty($users[0]['id']) ? $users[0] : [];
    }

    /** Enrol an existing Moodle user by email into a mapped Moodle course. */
    public static function manualEnrolByEmail(string $email, int $course_mapping_id): array
    {
        global $wpdb;
        $email = sanitize_email($email);
        if (!$email || !is_email($email)) {
            return ['success' => false, 'error' => __('Enter a valid learner email address.', 'coursetransit')];
        }

        $course = $wpdb->get_row($wpdb->prepare(
            "SELECT moodle_id FROM {$wpdb->prefix}coursetransit_courses WHERE id = %d AND moodle_id > 1 AND last_sync_status = %s",
            $course_mapping_id,
            'success'
        ));
        if (!$course) {
            return ['success' => false, 'error' => __('Select a valid synced course.', 'coursetransit')];
        }

        $settings = get_option('coursetransit_settings', []);
        $base = trim((string) ($settings['moodle_url'] ?? ''));
        $token = trim((string) ($settings['moodle_token'] ?? ''));
        if ($base === '' || $token === '') {
            return ['success' => false, 'error' => __('Moodle connection settings are missing.', 'coursetransit')];
        }

        $users = self::call($base, $token, 'core_user_get_users_by_field', [
            'field' => 'email', 'values' => [$email],
        ]);
        if (is_array($users) && isset($users['success']) && $users['success'] === false) {
            return $users;
        }
        if (empty($users[0]['id'])) {
            return ['success' => false, 'error' => __('No Moodle learner was found with that email. Create the learner in Moodle first.', 'coursetransit')];
        }

        $user_id = (int) $users[0]['id'];
        $enrolled_course_ids = self::getUserEnrolledCourses($user_id);
        if (isset($enrolled_course_ids['success']) && $enrolled_course_ids['success'] === false) {
            return $enrolled_course_ids;
        }
        if (in_array((int) $course->moodle_id, (array) $enrolled_course_ids, true)) {
            return ['success' => false, 'error' => __('This learner is already enrolled in the selected course.', 'coursetransit')];
        }

        $response = self::call($base, $token, 'enrol_manual_enrol_users', [
            'enrolments' => [[
                'roleid' => 5,
                'userid' => $user_id,
                'courseid' => (int) $course->moodle_id,
                'timestart' => time(),
            ]],
        ]);
        if (is_array($response) && isset($response['success']) && $response['success'] === false) {
            return $response;
        }
        return ['success' => true, 'message' => __('Learner enrolled successfully.', 'coursetransit')];
    }

    /** Unenrol a Moodle learner from one mapped CourseTransit course only. */
    public static function manualUnenrol(int $user_id, int $course_mapping_id): array
    {
        global $wpdb;
        if ($user_id < 1) {
            return ['success' => false, 'error' => __('Invalid learner.', 'coursetransit')];
        }
        $course = $wpdb->get_row($wpdb->prepare(
            "SELECT moodle_id FROM {$wpdb->prefix}coursetransit_courses WHERE id = %d AND moodle_id > 1 AND last_sync_status = %s",
            $course_mapping_id,
            'success'
        ));
        if (!$course) {
            return ['success' => false, 'error' => __('Select a valid synced course.', 'coursetransit')];
        }
        $settings = get_option('coursetransit_settings', []);
        $base = trim((string) ($settings['moodle_url'] ?? ''));
        $token = trim((string) ($settings['moodle_token'] ?? ''));
        if ($base === '' || $token === '') {
            return ['success' => false, 'error' => __('Moodle connection settings are missing.', 'coursetransit')];
        }

        $response = self::call($base, $token, 'enrol_manual_unenrol_users', [
            'enrolments' => [[
                'userid' => $user_id,
                'courseid' => (int) $course->moodle_id,
            ]],
        ]);
        if (is_array($response) && isset($response['success']) && $response['success'] === false) {
            return $response;
        }
        return ['success' => true, 'message' => __('Learner unenrolled from this course.', 'coursetransit')];
    }


    protected static function call(
        string $base,
        string $token,
        string $function,
        array $params = []
    ) {

        $endpoint =
            rtrim(
                $base,
                '/'
            ) .
            '/webservice/rest/server.php';

        $payload =
            array_merge(
                [
                    'siteurl' =>
                        site_url(),
                ],
                $params
            );

        $response =
            wp_remote_post(
                $endpoint,
                [
                    'timeout' => 90,
                    'sslverify' => true,

                    'headers' => [
                        'Accept' =>
                            'application/json',

                        'Origin' =>
                            site_url(),

                        'Referer' =>
                            site_url(),
                    ],

                    'body' => [
                        'wstoken' =>
                            $token,

                        'wsfunction' =>
                            'auth_coursetransit_execute_action',

                        'moodlewsrestformat' =>
                            'json',

                        'function' =>
                            $function,

                        'payload' =>
                            wp_json_encode(
                                $payload
                            ),
                    ],
                ]
            );

        if (
            is_wp_error(
                $response
            )
        ) {
            return [
                'success' => false,
                'error' =>
                    $response
                        ->get_error_message(),
            ];
        }

        $status =
            wp_remote_retrieve_response_code(
                $response
            );

        $body =
            wp_remote_retrieve_body(
                $response
            );

        if ($status !== 200) {
            return [
                'success' => false,
                'error' =>
                    'Connection failed',
                'raw' =>
                    $body,
            ];
        }

        $json =
            json_decode(
                $body,
                true
            );

        if (
            !is_array(
                $json
            )
        ) {
            return [
                'success' => false,
                'error' =>
                    'Invalid JSON response',
                'raw' =>
                    $body,
            ];
        }

        // Native Moodle exception.
        if (
            !empty(
            $json['exception']
        )
        ) {
            return [
                'success' => false,
                'error' =>
                    $json['message']
                    ?? 'Moodle error',
            ];
        }

        // CourseTransit wrapper failure.
        if (
            empty(
            $json['success']
        )
        ) {

            $errordata = [];

            if (
                !empty(
                $json['data']
            )
            ) {
                $errordata =
                    json_decode(
                        $json['data'],
                        true
                    );
            }

            return [
                'success' => false,
                'error' =>
                    $errordata['message']
                    ?? $errordata['error']
                    ?? 'Request failed',
            ];
        }

        // Decode wrapped Moodle response.
        $decoded = null;

        if (
            !empty(
            $json['data']
        )
        ) {
            $decoded =
                json_decode(
                    $json['data'],
                    true
                );
        }

        // Moodle sometimes returns null on success
        // (manual enrol/unenrol etc.)
        if (
            $json['data'] === 'null'
            || $decoded === null
        ) {
            return null;
        }

        return $decoded;
    }

    protected static function sendEnrollmentEmail(
        string $email,
        string $first,
        string $last,
        string $username,
        ?string $password,
        string $course_name,
        bool $is_new_user
    ): void {

        $templates = get_option('coursetransit_email_templates', []);

        /*
        |--------------------------------------------------------------------------
        | Default Templates
        |--------------------------------------------------------------------------
        |
        | Use the same Core/extension template registry as the admin editor.
        */
        $defaultTemplates = EmailTemplate::getDefaultTemplates();

        /*
        |--------------------------------------------------------------------------
        | Select Template
        |--------------------------------------------------------------------------
        */
        $templateKey = $is_new_user
            ? 'enrollment'
            : 'enrollment_existing';

        /*
        |--------------------------------------------------------------------------
        | Merge Saved Template With Defaults
        |--------------------------------------------------------------------------
        */
        $template = wp_parse_args(
            $templates[$templateKey] ?? [],
            $defaultTemplates[$templateKey]
        );

        /*
        |--------------------------------------------------------------------------
        | Moodle Login URL
        |--------------------------------------------------------------------------
        */
        $settings = get_option('coursetransit_settings', []);

        $moodle_base = rtrim(
            (string) ($settings['moodle_url'] ?? ''),
            '/'
        );

        $login_url = $moodle_base . '/login/index.php';

        /*
        |--------------------------------------------------------------------------
        | Placeholder Replacements
        |--------------------------------------------------------------------------
        */
        $replacements = [
            '{first_name}' => $first,
            '{last_name}' => $last,
            '{email}' => $email,
            '{username}' => $username,
            '{password}' => $password ?? '',
            '{course_name}' => $course_name,
            '{site_name}' => get_bloginfo('name'),
            '{login_url}' => $login_url,
        ];

        /*
        |--------------------------------------------------------------------------
        | Final Templates
        |--------------------------------------------------------------------------
        */
        $subjectTemplate = trim(
            (string) ($template['subject'] ?? '')
        );

        $bodyTemplate = trim(
            (string) ($template['body'] ?? '')
        );

        /*
        |--------------------------------------------------------------------------
        | Replace Variables
        |--------------------------------------------------------------------------
        */
        $subject = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $subjectTemplate
        );

        $body = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $bodyTemplate
        );

        /*
        |--------------------------------------------------------------------------
        | Send Email
        |--------------------------------------------------------------------------
        */
        Mailer::send(
            $email,
            $subject,
            EmailTemplate::wrap($body)
        );
    }

    /**
     * Fires after Core completes the standard learner enrollment workflow.
     * Add-ons can react without replacing MoodleEnrollmentService.
     */
    protected static function fireEnrollmentCompleted(array $context): void
    {
        do_action('coursetransit_enrollment_completed', $context);
    }


    protected static function generateStrongPassword(): string
    {
        $lower = 'abcdefghijklmnopqrstuvwxyz';
        $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        $special = '*-#@!$%^&';

        // Ensure at least one of each
        $password = [
            $lower[wp_rand(0, strlen($lower) - 1)],
            $upper[wp_rand(0, strlen($upper) - 1)],
            $numbers[wp_rand(0, strlen($numbers) - 1)],
            $special[wp_rand(0, strlen($special) - 1)],
        ];

        // Fill remaining length
        $all = $lower . $upper . $numbers . $special;

        for ($i = 0; $i < 8; $i++) {
            $password[] = $all[wp_rand(0, strlen($all) - 1)];
        }

        // Secure shuffle
        usort($password, static function () {
            return wp_rand(-1, 1);
        });

        return implode('', $password);
    }
}