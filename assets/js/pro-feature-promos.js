(function ($, window) {
    'use strict';

    // Delegated listener: the sidebar is rendered by the CourseTransit router.
    $(document).on('click.ctCohortPromo', 'a.coursetransit-pro-feature-trigger[data-pro-feature="cohorts"]', function (event) {
        event.preventDefault();
        event.stopImmediatePropagation();

        if (!window.Swal || typeof window.Swal.fire !== 'function') {
            window.alert('Programs are available in CourseTransit Pro.');
            return;
        }

        window.Swal.fire({
            icon: 'info',
            title: 'Unlock Programs',
            html: '<div class="ct-pro-promo-content"><p><strong>Programs</strong> are available in <strong>CourseTransit Pro</strong>.</p><p>Upgrade to Pro to:</p><ul><li>Create and manage Programs linked to Moodle cohorts</li><li>Connect multiple courses to a Program</li><li>Link Programs with WooCommerce products</li><li>Manage learner access through purchases and subscriptions</li></ul></div>',
            showCancelButton: true,
            confirmButtonText: 'Upgrade to Pro',
            cancelButtonText: 'Maybe Later',
            confirmButtonColor: '#2271b1',
            reverseButtons: true,
            customClass: { popup: 'ct-pro-promo' },
            buttonsStyling: true
        }).then(function (result) {
            if (result.isConfirmed) {
                window.open('https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/#pricing', '_blank', 'noopener');
            }
        });
    });
})(jQuery, window);
