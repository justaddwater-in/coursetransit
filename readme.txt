=== CourseTransit - Easy WordPress Moodle Integration ===
Contributors: justaddwater
Tags: moodle, woocommerce, lms, elearning, course enrollment
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.txt

Connect Moodle with WooCommerce. Sync courses, sell them as WooCommerce products, and automatically enroll students after purchase.

== Description ==

**CourseTransit** is a WordPress plugin that bridges Moodle LMS and WooCommerce, letting you sell Moodle courses directly from your WordPress site and automatically enroll students the moment a purchase is completed.

No manual enrollment. No toggling between platforms. Just a clean, reliable Moodle–WooCommerce integration that handles the whole workflow for you.

🔗 [Learn more about CourseTransit](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/)

**How It Works**

1. Connect your Moodle site to WordPress using a secure token.
2. Sync your Moodle course catalog to WordPress in one click.
3. WooCommerce products are created and linked to each course automatically.
4. When a student purchases a course, CourseTransit enrolls them in Moodle instantly.

**Key Features**

* 🔄 **One-click Moodle course sync** — import course titles, descriptions, categories, and instructor details directly into WordPress
* 🛒 **Automatic WooCommerce product creation** — each synced Moodle course becomes a purchasable WooCommerce product
* 👨‍🎓 **Automated student enrollment** — students are enrolled in Moodle as soon as their WooCommerce order is marked complete
* 📧 **Customizable enrollment emails** — personalize notification templates with dynamic tags
* 👨‍🏫 **Instructor management** — manage instructor profiles, expertise, and course assignments from WordPress
* 📊 **Unified dashboard** — view revenue, orders, courses, and enrollments in one place
* 🔍 **Activity logs & connection testing** — built-in tools to monitor sync activity and troubleshoot connectivity
* 🔒 **Secure token-based communication** — all data between WordPress and Moodle is transmitted via authenticated API tokens
* 📈 **Course completion progress** — display Moodle course completion progress to learners through WordPress
* 👥 **Learner and enrollment management** — synchronize learners from Moodle, view their enrolled courses, and manually enrol or unenrol learners
* ✨ **Clean admin UI** — purpose-built interface, not a generic settings dump

**Course and Learner Management**

CourseTransit keeps the main course-selling workflow connected across WordPress, WooCommerce, and Moodle:

* Import your existing Moodle course catalog instead of recreating courses in WordPress.
* Review synchronized courses and their linked WooCommerce products from the WordPress admin area.
* Run course synchronization again when course information changes in Moodle.
* Manage learner records synchronized from Moodle through the Enrollments screen.
* Open a learner record to review their enrolled Moodle courses.
* Use the available Enrol and Unenrol actions to manage an individual learner's course access.
* Display Moodle course completion progress to learners through supported CourseTransit blocks.

**Blocks**

CourseTransit includes four Gutenberg blocks to help you display courses and learner information on your WordPress site:

* **CT My Courses** — display courses enrolled by the current learner.
* **CT Courses** — display CourseTransit courses as responsive cards.
* **CT Course Overview** — display a single-course overview with its image, course details, price, learner progress, and course link.
* **CT Dashboard** — display a learner dashboard with course and account information.

Add these blocks through the WordPress block editor when building pages for your course catalog or learner area. The CT Courses block also provides settings for presenting course cards, including sorting, category and instructor filters, columns, and image options.

**CourseTransit Pro – Unlock Advanced Features**

Extend CourseTransit with advanced tools for managing Moodle courses, learner access, and WooCommerce sales.

* **Selective & Automatic Course Synchronization** — choose which Moodle courses to synchronize and keep them updated automatically.
* **Programs Management** — create and manage Moodle cohorts from WordPress.
* **Membership and Cohort Sync** — sync learner access with Moodle cohorts, view access status, activity history, and membership records, with support for renewals, cancellations, reactivation, and access removal.
* **Bulk Purchasing and License Management** — sell course seats in bulk, manage available licenses, and assign seats to learners.
* **Course Bundles** — combine multiple courses into WooCommerce bundle products.
* **Quote Requests** — manage quotation requests for course purchases.
* **Moodle Pro Integration and Single Sign-On (SSO)** — connect the Pro Moodle integration and enable single sign-on between WordPress and Moodle.
* **Pro Enrollment and Email Extensions** — extend enrollment workflows and email notifications.

CourseTransit Pro is designed for sites that need more control over course availability, purchasing, and learner access. For example, Programs can be connected to WooCommerce products, while bulk license tools support selling multiple learner seats and assigning those seats to learners. Subscription-based Program products can use WooCommerce Subscriptions to manage recurring payments and related access workflows.

[Explore CourseTransit Pro](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/#pricing)

**Who Is This For?**

CourseTransit is built for anyone running Moodle as their LMS and WooCommerce as their storefront:

* 🎓 Online academies and e-learning platforms
* 👨‍🏫 Independent coaches and corporate trainers
* 🏫 Schools, universities, and training centers
* 🤝 NGOs and non-profit organizations
* 📜 Professional certification and compliance training providers

If you are migrating from Edwiser or MooWoodle, feel free to reach support if you need any assistance.

**Requirements**

* WordPress 6.0 or later
* WooCommerce (installed and active)
* A self-hosted Moodle site (any recent version)
* The free [CourseTransit Moodle companion plugin](https://moodle.org/plugins/auth_coursetransit)
* CourseTransit Pro is an optional paid add-on for users who need its advanced features.
* WooCommerce Subscriptions is required only if you use subscription-based Program products with CourseTransit Pro.

== Installation ==

1. Upload the CourseTransit plugin to `/wp-content/plugins/` or install it directly from the WordPress plugin directory.
2. Activate the plugin from the **Plugins** menu in WordPress.
3. Make sure WooCommerce is installed and activated.
4. Install the free [CourseTransit Moodle plugin](https://moodle.org/plugins/auth_coursetransit) on your Moodle site.
5. Generate a secure connection token from within the Moodle plugin settings.
6. In WordPress, go to **CourseTransit → Settings** and enter your Moodle site URL and connection token.
7. Navigate to **Courses** and click **Sync Courses** to import your Moodle course catalog.
8. Review the imported courses and their linked WooCommerce products — you're ready to sell.

== Frequently Asked Questions ==

= What does CourseTransit do? =

CourseTransit integrates Moodle LMS with WooCommerce so you can sell Moodle courses from your WordPress site and automatically enroll students after purchase. It eliminates manual enrollment and keeps your course catalog in sync between both platforms.

= Do I need WooCommerce installed? =

Yes. CourseTransit uses WooCommerce to handle course sales and trigger automatic Moodle enrollments on successful orders.

= Do I need a companion Moodle plugin? =

Yes. CourseTransit requires the free [CourseTransit Moodle plugin](https://moodle.org/plugins/auth_coursetransit) for secure API communication and course synchronization. It's free and available on the Moodle plugin directory.

= Can I connect an existing Moodle site with existing courses? =

Yes. CourseTransit syncs courses from your existing Moodle installation — no need to recreate anything. Just connect, sync, and your courses are ready to sell.

= Do WordPress and Moodle need to be on the same server? =

No. They can run on the same server or on completely separate hosting environments, as long as both can communicate over HTTPS.

= How does automatic student enrollment work? =

When a WooCommerce order is marked complete, CourseTransit sends an enrollment request to your Moodle site via the API. The student receives access immediately — no manual intervention needed.

= What course data gets synchronized from Moodle? =

CourseTransit syncs course title, description, category, instructor information, and other supported course metadata from Moodle into WordPress.

= Can I re-sync courses after making changes in Moodle? =

Yes. You can run synchronization at any time to pull updated course information from Moodle into WordPress.

= Is any coding or technical setup required? =

No. CourseTransit provides a guided setup wizard and an intuitive admin interface. If you can configure a WooCommerce product, you can set up CourseTransit.

= Where can I find more information about CourseTransit? =

Visit the [CourseTransit product page](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/) for documentation, use cases, and support options.

= Can I manage learners and their course enrollments from WordPress? =

Yes. The Enrollments screen lets you synchronize the learner list from Moodle, view a learner's enrolled courses, and use the available Enrol or Unenrol actions for individual courses.

= Can learners see their course progress on my WordPress site? =

CourseTransit supports displaying Moodle course completion progress through its supported learner-facing blocks. The progress information is based on the data available from Moodle.

= Can I display my courses on WordPress pages? =

Yes. Use the CT Courses block to display course cards, or use the learner-focused blocks to show a logged-in learner's courses and dashboard information.

= Can I update course information after the initial synchronization? =

Yes. Run course synchronization again from the CourseTransit admin area to retrieve supported course information from Moodle.

= What are Programs in CourseTransit Pro? =

Programs use cohort sync to manage Moodle cohort-based access from WordPress and connect that access to WooCommerce products. See the [CourseTransit Pro product page](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/#pricing) for the available options.

= Can I sell multiple learner seats with CourseTransit? =

CourseTransit Pro includes bulk purchasing and license management features for selling seats and assigning them to learners.

= Do I need WooCommerce Subscriptions? =

Only if you plan to use subscription-based Program products with CourseTransit Pro. It is not required for ordinary one-time course purchases.

= What additional features does CourseTransit Pro provide? =

CourseTransit Pro adds advanced capabilities such as selective and automatic course synchronization, Programs and subscription-based access, bulk purchasing and license management, course bundles, quote requests, Moodle single sign-on, and extended enrollment workflows. See the [CourseTransit Pro product page](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/#pricing) for details.

= Do I need CourseTransit Pro to use CourseTransit? =

No. CourseTransit Free works independently with the required WooCommerce and Moodle companion plugin. CourseTransit Pro is an optional add-on for users who need its additional features.

== Screenshots ==

1. Dashboard with revenue, orders, course statistics, and recent activity.
2. Browse and manage synchronized Moodle courses with one-click actions.
3. Synchronize courses from Moodle with a single confirmation dialog.
4. View complete course details including curriculum and resources.
5. Quickly edit course information and linked WooCommerce product settings.
6. Manage instructors with profiles, expertise, and course assignments.
7. View WooCommerce orders and enrollment details in one unified view.
8. Customize enrollment email templates using dynamic tags.
9. Configure Moodle connection settings and test API connectivity.
10. Configure synchronization settings including enrollment period, product status, content sync, and missing course behaviour.
11. Add the CT Courses block to any page and configure sorting, category, instructor, columns, and image options from the block settings.
12. CourseTransit course cards rendered on the live site, showing pricing and a direct link to each course.
13. Manage learners synced from Moodle, view their enrolled courses, and enrol or unenrol individual learners from the Enrollments screen.
14. Pro: Create Programs and manage Moodle cohort sync from WordPress, linking learner access to WooCommerce products.
15. Pro: Combine multiple Moodle courses into WooCommerce bundle products from the Bundles screen.
16. Pro: Customers who buy seats in bulk can view their available licenses and assign course seats to learners from their account.

== Changelog ==

= 2.2.0 =
* Added Enrollments management with a learner index synced manually from Moodle.
* Added learner-level enrolled course counts.
* Added a Manage drawer to view a learner's current Moodle courses.
* Added individual Enrol and Unenrol actions with SweetAlert confirmation.
* Added learner ID lookup by email as a fallback and returned the authoritative Moodle user ID for course actions.
* Improved enrollment synchronization, learner lookup, and drawer interactions.
* Matched the Sync Enrollments button placement and styling to the Instructors screen.

= 2.1.2 =
* Improved admin asset loading and shared course-picker handling.
* Improved Orders and Email Templates screen presentation and navigation.
* Improved WooCommerce integration handling and compatibility.
* Refined logging to focus on warnings and errors, reducing routine log noise.

= 2.1.1 =

* Fixed: A single broken or unknown-type WooCommerce order no longer causes a fatal error on the Dashboard, Orders screen, or My Courses block.
* Fixed: "Sold individually", "Enroll Now" button text, checkout redirects, and auto-complete now apply only to CourseTransit course products, not to other WooCommerce products.
* Fixed: Orders without CourseTransit courses are ignored on order completion instead of being processed.
* Fixed: Order edit links now work with WooCommerce High-Performance Order Storage (HPOS).
* Show only published courses in Instructor selection.
* Keep course images consistent with WooCommerce product images.

= 2.1.0 =

* Added CT Courses, CT My Courses, CT Course Overview, and CT Dashboard blocks.
* Added Moodle course completion progress tracking.
* Improved block layouts, course selection, compatibility, and stability.

= 2.0 =

* Added support for the CourseTransit Pro extension add-on.
* Updated the Email Templates section with improved UI and UX.
* Improved admin UI and overall user experience.
* Added various compatibility, stability, and usability improvements.

= 1.5.7 =

* Maintenance release: packaging, documentation, and WordPress coding-standard cleanup.
* Stable tag aligned with the plugin version.

= 1.5.0 =

* Improved consistency across SweetAlert dialogs, buttons, and overall UI.
* Cleaned up messaging and error handling for a smoother user experience.

= 1.4.4 =

* Improved: Course synchronization reliability and overall plugin stability.
* Fixed: Minor compatibility, security, and performance issues.

= 1.4.3 =

* Added: WooCommerce billing phone, city, country, and address synchronization to Moodle user profiles.

= 1.4.2 =

* Added: Demo Mode notice to the Select & Sync Courses screen.
* Improved: Clarified that displayed courses are dummy data provided for demonstration and testing purposes.

= 1.4.1 =

* Added: Optional admin consent notice for receiving setup tips, changelog notifications, and license updates.
* Added: Consent preferences are only saved after an explicit admin action.
* Improved: Plugin stability and compatibility with the latest WordPress version.
* Improved: Code quality and WordPress Coding Standards compliance.
* Fixed: Minor bugs and performance improvements.

= 1.4.0 =
 
* Added dedicated Logs viewer in Settings with searchable DataTable and per-entry context viewer
* Added configurable log enable/disable toggle in Settings
* Added WooCommerce setup checklist modal — shown automatically when required account settings are not configured
* Added default enrollment period selector in Settings (Sync tab)
* Added individual course re-sync support
* Fixed enrollment email template body not loading when switching between New User and Existing User templates
* Fixed email template admin preview showing a generic stub body instead of the full default template
* Improved enrollment email default template with richer HTML — course name, login link, and account credentials formatted correctly
* Refactored dashboard view — removed duplicate WooCommerce checklist (now handled by the setup modal)
* Refactored Settings page into tabbed layout: General, Sync, and Logs
* Refactored CourseSyncService with chunked sync support and improved single-course sync
 
= 1.3.0 =

* Initial public release
* Moodle course synchronization
* WooCommerce product integration
* Automatic student enrollment after purchase
* Instructor management
* Enrollment email template customization
* Unified order and enrollment dashboard
* Activity logging and connection testing

== Upgrade Notice ==

= 2.2.0 =

Adds the Enrollments screen with manual Moodle learner synchronization, learner course counts, a Manage drawer, and individual Enrol/Unenrol actions with confirmation dialogs.


= 2.1.1 =

Stability fix: prevents fatal errors caused by a single broken order and stops CourseTransit from changing the behavior of non-course WooCommerce products.
Improves course selection and keeps course images consistent with WooCommerce product images.

= 2.1.0 =

Adds CT Courses, CT My Courses, CT Course Overview, and CT Dashboard blocks, along with Moodle course progress tracking and compatibility improvements.

= 2.0 =

CourseTransit 2.0 adds support for the CourseTransit Pro extension add-on, along with improved Email Templates UI/UX, admin interface improvements, and various stability and compatibility updates.

= 1.5.0 =

This release improves consistency across SweetAlert dialogs, buttons, and overall UI. It also includes cleaner messaging and improved error handling for a smoother user experience.

= 1.4.4 =

This release improves course synchronization reliability and overall plugin stability. It also includes minor compatibility, security, and performance improvements. Updating is recommended.

= 1.4.3 =

This release adds automatic synchronization of WooCommerce billing details to the corresponding Moodle user profile fields.

= 1.4.2 =

This release adds a Demo Mode notice to the Select & Sync Courses screen, making it clear that the displayed courses are dummy data intended for demonstration and testing purposes. Updating is recommended.

= 1.4.1 =

This release adds an optional admin consent notice, improves compatibility and stability, and includes several bug fixes and code quality improvements. Updating is recommended.

= 1.4.0 =
 
This update fixes enrollment email delivery issues and improves the email template editor. The Settings page has been reorganised into tabs. A WooCommerce setup checklist modal is now shown automatically if required account settings are not configured. Upgrade recommended for all users.

= 1.3.0 =

Initial public release of CourseTransit.

== External Services ==

This plugin communicates with a Moodle LMS website configured by the site administrator to synchronize courses, process enrollments, and exchange related learning data.

**Data sent to the external Moodle site:**

* Moodle REST API token (for authentication)
* Course synchronization requests
* Student enrollment requests

This data is only transmitted when the administrator has configured Moodle integration and explicitly initiates synchronization or when a WooCommerce order triggers an enrollment. The Moodle site URL is entered by the administrator during plugin setup.

**Optional: CourseTransit update service**

After activation, CourseTransit displays an optional consent notice asking whether you'd like to share your administrator email address, website domain and website URL, administrator name, and WordPress, PHP, and CourseTransit version information with the CourseTransit service. This information is used to provide product updates, setup guidance, compatibility notices, and licensing communications.

Nothing is shared unless you explicitly click **"Yes, I agree"**. If you choose **"Not now"** or dismiss the notice, no information is sent and the plugin continues to function normally.

For more information, please see the CourseTransit Privacy Policy:
https://justaddwater.in/privacy/

== Development ==

Source code is available on GitHub:
[https://github.com/justaddwater-in/coursetransit](https://github.com/justaddwater-in/coursetransit)

== Credits ==

Developed by [JustAddWater](https://justaddwater.in/) — a web agency specializing in Moodle LMS consulting, WooCommerce development, and e-learning integrations.

Learn more about CourseTransit: [https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/](https://justaddwater.in/products/coursetransit-wordpress-moodle-integration/)