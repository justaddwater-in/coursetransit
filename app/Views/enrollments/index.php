<style>
    #coursetransit-enrollments-table_wrapper .dataTables_processing { display:none !important; }
    #coursetransit-enrollments-table_wrapper .dataTables_filter input { min-width:220px; margin-left:8px; }
    #coursetransit-enrollments-table thead th { vertical-align:middle; white-space:nowrap; }
    #coursetransit-enrollments-table tbody td { vertical-align:middle; }
    #coursetransit-enrollments-table .ct-enrollment-manage { min-width:82px; border-radius:4px; padding:2px 10px; display:inline-flex; align-items:center; gap:4px; }
    #coursetransit-enrollments-table .ct-enrollment-view-courses { font-weight:600; text-decoration:none; }
    #ct-enrollment-course-table tbody td { vertical-align:middle; }
    #ct-enrollment-course-table .ct-enrollment-course-action {
        width:88px !important;
        min-width:88px !important;
        height:30px;
        min-height:30px;
        padding:4px 10px !important;
        display:inline-flex;
        align-items:center;
        justify-content:center;
        box-sizing:border-box;
        border:1px solid #2271b1 !important;
        border-radius:4px !important;
        background:#fff !important;
        color:#2271b1 !important;
        font-size:12px;
        font-weight:500;
        line-height:1.2;
        white-space:nowrap;
    }
    #ct-enrollment-course-table .ct-enrollment-course-action:hover,
    #ct-enrollment-course-table .ct-enrollment-course-action:focus {
        background:#f0f6fc !important;
        color:#135e96 !important;
    }
    @media (max-width:600px) {
        #coursetransitEnrollmentManageModal .modal-dialog { width:100% !important; }
        #coursetransit-enrollments-table_wrapper .dataTables_filter input { min-width:150px; }
    }
</style>
<?php
if (!defined('ABSPATH')) { exit; }
$coursetransit_enrollment_nonce = wp_create_nonce('coursetransit_nonce');
?>
<div class="page-header row no-gutters py-4" style="padding-top:0!important;padding-bottom:0!important;">
    <div class="col-6 text-sm-left mb-4 mb-sm-0">
        <h3 class="page-title"><?php esc_html_e('Enrollments', 'coursetransit'); ?></h3>
    </div>
    <div class="col-6 d-flex align-items-center">
        <div class="d-inline-flex mb-sm-0 mx-auto ms-sm-auto me-sm-0" role="group" aria-label="Page actions">
            <button type="button" id="ct-enrollment-sync" class="button button-secondary">
                <?php esc_html_e('Sync Enrollments', 'coursetransit'); ?>
            </button>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card" style="max-width:100%!important;">
            <div class="card-body p-0 mt-2 table-responsive">
            <table id="coursetransit-enrollments-table" class="table table-striped table-bordered w-100 mb-0">
                <thead><tr>
                    <th style="width:65px;text-align:center;"><?php esc_html_e('Sr. No.', 'coursetransit'); ?></th>
                    <th><?php esc_html_e('Learner', 'coursetransit'); ?></th>
                    <th><?php esc_html_e('Email', 'coursetransit'); ?></th>
                    <th style="width:130px;text-align:center;"><?php esc_html_e('Courses', 'coursetransit'); ?></th>
                    <th style="width:110px;text-align:center;"><?php esc_html_e('Actions', 'coursetransit'); ?></th>
                </tr></thead>
                <tbody></tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<!-- Learner enrollment drawer; matches the existing CourseTransit instructor side modal. -->
<div class="modal fade" id="coursetransitEnrollmentManageModal" tabindex="-1" role="dialog" aria-hidden="true" style="pointer-events:auto;">
    <div class="modal-dialog" style="position:fixed;top:0;right:0;margin:0;height:100vh;width:500px;max-width:100%;transform:translateX(100%);transition:transform .3s ease-out;">
        <div class="modal-content" style="height:100%;border-radius:0;border-left:1px solid #e5e7eb;">
            <div class="modal-header" style="border-bottom:1px solid #e5e7eb;">
                <div>
                    <h5 class="modal-title mb-1"><?php esc_html_e('Manage Enrollments', 'coursetransit'); ?></h5>
                    <div class="small text-muted" id="ct-enrollment-manage-learner"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'coursetransit'); ?>"></button>
            </div>
            <div class="modal-body" style="overflow-y:auto;padding:20px;">
                <div id="ct-enrollment-course-loading" class="text-center py-5"><?php esc_html_e('Loading courses…', 'coursetransit'); ?></div>
                <div id="ct-enrollment-course-error" class="alert alert-danger d-none"></div>
                <div class="table-responsive d-none" id="ct-enrollment-course-table-wrap">
                    <table class="table table-striped table-bordered w-100 mb-0" id="ct-enrollment-course-table">
                        <thead><tr>
                            <th><?php esc_html_e('Course', 'coursetransit'); ?></th>
                            <th style="width:125px;text-align:center;" id="ct-enrollment-course-action-heading"><?php esc_html_e('Action', 'coursetransit'); ?></th>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
                <div id="ct-enrollment-course-empty" class="text-center text-muted py-5 d-none"><?php esc_html_e('No synced courses found.', 'coursetransit'); ?></div>
            </div>
        </div>
    </div>
</div>

<script>window.CourseTransitEnrollments = <?php echo wp_json_encode(['ajax_url' => admin_url('admin-ajax.php'), 'nonce' => $coursetransit_enrollment_nonce]); ?>;</script>
