=== Quentn WP ===
Contributors: quentn
Tags: Quentn, countdown, page restriction, email, marketing automation
Requires at least: 4.6.0
Tested up to: 7.2
Stable tag: 1.2.19
Requires PHP: 7.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Restrict access to specific pages, create access links and display countdowns. Connect your wordpress installation with your Quentn account.

== Description ==

Quentn plugin allows you to restrict access to specific pages, create custom access links and create dynamic page countdowns. Optionally, you can connect your Quentn account to your WordPress installation to share contacts and manage access restrictions through Quentn.

The Quentn WordPress plugin offers a variety of functions:

*   **Membership** With the creation of access-restricted pages, only selected contacts will get access to the landing page - this creates exclusivity. For these contacts, for example, selected offers can be offered, webinars or downloads can be made available - this exclusivity strengthens customer loyalty
*   **Personalization**  By using placeholders, you can address contacts by name. Even unknown contacts can be addressed individually (but not by name)
*   **Countdown** The various countdown options can contribute to lead generation and increase the conversion rate
*   **Integration and tagging in Quentn**  Quentn contacts can easily be sent to your Wordpress page via a link. Wordpress users (e.g. forum members, employees, etc.) can also be sent and tagged in Quentn - without having to rely on third-party providers such as Zapier
*   **Elementor Integration**  If you are using Elementor Pro, You can send contacts from Elementor forms to your Quentn account. You can apply tags and can easily map Elementor form fields to contact fields in the Quentn.
*   **LearnDash Integration** You can set default courses for all user roles which will be assigned when user gets that role.

For more info, visit the [Quentn WordPress plugin documentation](https://help.quentn.com/hc/de/articles/4534869973265).

== Installation ==

### INSTALL QUENTN WP FROM WITHIN WORDPRESS

1. Go to WordPress Dashboard. Locate Plugins -> Add New
2. Search 'Quentn' using the search option
3. Find the plugin and click Install Now button
4. After installation, click on Activate Plugin link to activate the plugin.

### INSTALL QUENTN WP MANUALLY

1. Download the plugin quentn-wp.zip
2. Go to WordPress Dashboard. Locate Plugins -> Add New
3. Click on Upload Plugin link from the top
4. Upload the downloaded quentn-wp.zip file and click on Install Now
5. After installation, click on Activate Plugin link to activate the plugin.

### Connect plugin with Quentn

*   After installing the Pugin, click on the Quentn icon in the left bar
*   To connect to your Quentn account, click on the green button
*   Log in to Quentn and select your host (Note: at least one Quentn Basic Account is required, as the connection uses the API)

== Frequently Asked Questions ==

= Do I need a Quentn account? =

Page restrictions, access links and countdowns can be used without connecting a Quentn account. An account is required for everything that exchanges data with Quentn: user role tagging, web tracking, the Elementor Pro form integration and autologin links.

= Where can I find the documentation? =

The documentation (in German) is available in the [Quentn help center](https://help.quentn.com/hc/de/articles/4534869973265).

== External services ==

This plugin can connect your website to Quentn, a marketing automation service provided by Quentn.com GmbH. No data is sent to Quentn until an administrator connects a Quentn account or enters Quentn API credentials in the Elementor settings.

**Connecting an account (my.quentn.com).** When an administrator clicks "Connect to Quentn" or "Update Quentn account", the browser is redirected to my.quentn.com. The plugin then exchanges the address of the website and temporary authorization tokens with my.quentn.com and receives the API key and the address of your Quentn system.

**Quentn API (the address of your own Quentn system).** Once connected, the plugin verifies the API key and loads your tags, custom fields and web tracking settings when the related settings are opened. In addition, the following personal data is sent:

* If you enable a user role under "Roles": first name, last name, email address and the selected tags of users with this role, when they are created or when their role changes.
* If you add the Quentn action to an Elementor Pro form: the mapped form fields, the selected tags and the IP address of the visitor, each time the form is submitted.

**Quentn web tracking.** If you enable web tracking, a tracking script is loaded from your Quentn system in the browser of your visitors and reports page views to Quentn. You can require the consent of the visitor in the settings.

The service is provided by Quentn.com GmbH: [terms of service](https://quentn.com/en/terms-and-conditions), [privacy policy](https://quentn.com/en/privacy-policy).

== Screenshots ==

1. Countdown
2. Page restrictions settings
3. Select Quentn Tags for User roles
4. Integration Elementor PRO forms with Quentn

== Changelog ==

= 1.2.19 =
* Security: Updated the bundled JavaScript libraries Select2 (4.2.0) and js-cookie (3.0.8) to versions without known vulnerabilities.
* Security: Placeholder values in page content are now escaped in every notation, including {{{name}}} and {{&name}}.
* Fix: Pages containing text that looks like a template, e.g. a code sample with {{#if}}, caused a fatal error.
* Fix: The REST endpoints for page access and page restriction settings failed if optional values were missing or the page was not restricted.
* Fix: Wrong characters in the messages of the tag selection.
* Updated Bootstrap (4.6.2) and Popper (1.16.1), removed the unused jQuery Timepicker Addon.

= 1.2.18 =
* Security: Added missing nonce and capability checks to the bulk deletion of page accesses, the removal of the Quentn account, the dismissal of admin notices and the validation of the Elementor API key.
* Security: Updated the bundled libraries Guzzle (7.19.2) and Mustache (2.14.2) to versions without known vulnerabilities.
* Security: Stricter validation and escaping of request data in the admin area.
* Change: The plugin now requires PHP 7.2.5 or higher.
* Removed an unused copy of moment.js, the version shipped with WordPress is used.
* Documented the external services used by the plugin.
* Tested with WordPress 7.2.

= 1.2.17 =
* Security Fix: Patched an unauthenticated account takeover in the Quentn autologin links (CVE-2026-126719). The link signature did not bind the boundaries between its fields, so a single valid link could be altered to log in as a different user. Thanks to Mohamed Amgad Khater (mamgad) for responsible disclosure!
* Security: The signed requests from Quentn to the plugin's REST API are now validated just as strictly.
* Fix: Expired or already used autologin links caused a fatal error on PHP 8 instead of showing the login page with an error message.

= 1.2.16 =
* Fix: The Quentn section in Elementor Pro forms failed to load on sites where Elementor initialises before the plugin's editor script, leaving Field Mapping empty or unusable.

= 1.2.15 =
* Security Fix: Patched two SQL Injection vulnerabilities, one unauthenticated in the page access logging (CVE-2026-84068) and one requiring administrator access in the sorting of the Access Overview page (CVE-2026-84113). Thanks to Yaswanth Reddy Sunkara for responsible disclosure!
* Security: Hardened the remaining dynamic database queries with prepared statements and allow-listed sorting values.
* Fix: Restored the Elementor Pro form Field Mapping control, which stopped rendering after updating Elementor Pro.

= 1.2.14 =
* Fix: Moved FontAwesome assets to the correct admin directory to ensure icons display properly in the backend.

= 1.2.13 =
* Security Fix: Patched an Unauthenticated SQL Injection vulnerability (CVE-2026-2468). Thanks to Nabil Irawan from Wordfence for responsible disclosure!
* Security: Vastly improved data sanitization and escaping across the plugin to meet strict WordPress coding standards.
* Fix: Resolved an issue where clicking the "Copy URL" button caused the page to refresh instead of copying the link.
* Fix: Fixed a JavaScript dependency issue that prevented the datetime picker and other interface scripts from loading correctly.
* Fix: Corrected double-escaping issues with translations that affected the Elementor integration.
* Improvement: Added dynamic versioning to all loaded scripts to prevent browser caching issues when updating the plugin.
* Improvement: Improved database query compatibility with multilingual plugins like WPML.

= 1.2.12 =
* Fix: Fixed access links count for list of restricted pages.

= 1.2.11 =
* Fix: Fixed pagination and screen options for list of restricted pages and access overview.

= 1.2.10 =
* Fix: Update user messages

= 1.2.9.1 =
* Meta: Fixed plugin version header (was incorrectly still 1.2.8 in previous release).

= 1.2.9 =
* Security Fix: Fixed SQL injection vulnerabilities
* Security Fix: Hardened input validation for all admin operations
* Security Fix: Improved data sanitization and escaping

= 1.2.8 =
* Add: Log option to trace different user quentn related activities.
* Fix: Prefix psr/http-message and psr/log libraries namespaces to avoid conflict with other plugins.

= 1.2.7 =
* Fix: Reduce number of API calls.

= 1.2.6 =
* Fix: Guzzle files were not autoloaded due to duplicated hash value.

= 1.2.5 =
* Fix: Learndash issue when new user is registered.

= 1.2.4 =
* Test with new wordpress ( 6.1.1 ), Elementor ( 3.9.0 ) and Elemnetor PRO ( 3.9.0 ) versions.

= 1.2.3 =
* Fix: Field mapping issues in Form widget of Elementor PRO

= 1.2.2 =
* Fix: Make compatible for Elementor versions >= 3.5

= 1.2.1 =
* Fix: Error handling while getting password reset key.

= 1.2.0 =
* Fix: The thrive theme bug for user restriction pages.

= 1.1.9 =
* Fix: The styling bug when using the Form widget of Elementor PRO.
* Tweak: Improved method of loading field mapping in Form widget of Elementor PRO.

= 1.1.8 =
* Fixed minor issue how ternary operators used in Elementor integration.

= 1.1.7 =
* Prefix Guzzle library namespace to avoid conflict with other plugins.

= 1.1.6 =
* Slash at start of the namespace of rest API route is removed.

= 1.1.5 =
* Improve the method of how cookie value is fetched to check page access permission.

= 1.1.4 =
* Fix: Elementor integration for WordPress version 5.6.

= 1.1.3 =
* Fix: Load elementor integration file after elementor instance has been initiated.

= 1.1.2 =
* Implements Quentn redirect, flood protection and spam protection in Elementor forms.

= 1.1.1 =
* Add: Web tracking code updated in WP when user updates settings in Quentn.

= 1.1.0 =
* Fix: Error when activate Elementor network wide in multisite.
* Add: Users can be logged-in automatically using a link generated by Quentn.

= 1.0.9 =
* Add support of Quentn datetime field with Elementor forms.

= 1.0.8 =
* Fixes issue with Elementor radio form fields mapping with Quentn custom fields.

= 1.0.7 =
* Fill Elementor PRO form fields automatically on page load.

= 1.0.6 =
* Integrate Elementor PRO forms with Quentn.

= 1.0.5 =
* Fix: Better data sanitation and validation.
* Add css files within the plugin.

= 1.0.4 =
* Fix: Better data sanitation and validation.
* Fix: Use the default timezone of the website for countdowns.
* Updated Bootstrap to Version 4.

= 1.0.3 =
* Fixes a bug with user account notification mail.

= 1.0.2 =
* Fixes issue with page restrictions on Nginx Webservers.
* Fixes a bug with page access url according to permalink settings.

= 1.0.1 =
* Cache restricted pages behave abnormally.
* Added support for LearnDash.

= 0.1.0 =
* Initial version.

== Upgrade Notice ==

= 1.2.19 - Security Update =
This release updates bundled JavaScript libraries with known vulnerabilities and hardens the placeholders in page content. It includes the fix for the vulnerability in the Quentn autologin links (CVE-2026-126719). Please update immediately.

= 1.2.18 - Security Update =
This release includes the fix for a vulnerability in the Quentn autologin links that can be exploited without logging in (CVE-2026-126719) and further security hardening. Please update immediately. Requires PHP 7.2.5 or higher.

= 1.2.17 - Security Update =
This release patches a vulnerability in the Quentn autologin links that can be exploited without logging in. Please update immediately to keep your site secure.

= 1.2.16 =
Thanks for using Quentn Plugin! Please update the plugin to fix the Quentn section in Elementor Pro forms, which could fail to load and leave Field Mapping empty.

= 1.2.15 - Security Update =
This release patches two SQL Injection vulnerabilities, one of which can be exploited without logging in. Please update immediately to keep your site secure.

= 1.2.13 - Critical Security Update =
This is a critical security update that patches an Unauthenticated SQL Injection vulnerability. Please update immediately to keep your site secure and running smoothly.

= 1.2.12 =
Thanks for using Quentn Plugin! Please update the plugin to fix access links count for list of restricted pages.

= 1.2.11 =
Thanks for using Quentn Plugin! Please update the plugin to fix pagination and screen options for list of restricted pages and access overview.

= 1.2.10 - Security Update =
This is a critical security update. It addresses potential SQL injection vulnerabilities found in previous versions. Please update immediately to ensure your site remains secure.

= 1.2.9.1 - Security Update =
This is a critical security update. It addresses potential SQL injection vulnerabilities found in previous versions. Please update immediately to ensure your site remains secure.

= 1.2.9 - Security Update =
This is a critical security update. It addresses potential SQL injection vulnerabilities found in previous versions. Please update immediately to ensure your site remains secure.

= 1.2.8 =
Thanks for using Quentn Plugin! Please update the plugin to add log quentn activities. It will also fix any namespace conflict with other plugins.

= 1.2.7 =
Thanks for using Quentn Plugin! Please update the plugin. It reduced the number of API calls and tested with new wordpress ( 6.3 )

= 1.2.6 =
Thanks for using Quentn Plugin! Please update the plugin to fix error when sometimes Guzzle files were not autoloaded.

= 1.2.5 =
Thanks for using Quentn Plugin! Please update the plugin to fix Learndash error when new user is registered.

= 1.2.4 =
Thanks for using Quentn Plugin! Please update the plugin. It is now tested with new wordpress ( 6.1.1 ), Elementor ( 3.9.0 ) and Elemnetor PRO ( 3.9.0 ) versions.

= 1.2.3 =
Thanks for using Quentn Plugin! Please update the plugin to fix field mapping issues in form widget of Elementor PRO.

= 1.2.2 =
Thanks for using Quentn Plugin! Please update the plugin to make compatible for Elementor versions >= 3.5.

= 1.2.1 =
Thanks for using Quentn Plugin! Please update the plugin to fix the error handling while getting password reset key.

= 1.2.0 =
Thanks for using Quentn Plugin! Please update the plugin to fix the thrive theme bug in user restriction pages.

= 1.1.9 =
Thanks for using Quentn Plugin! Please update the plugin to fix the styling bug when using the Form widget of Elementor PRO

= 1.1.8 =
Thanks for using Quentn Plugin! Please update the plugin to fix ternary operator error in Elementor integration.

= 1.1.7 =
Thanks for using Quentn Plugin! Please update the plugin to avoid conflict of Guzzle library with other plugins.

= 1.1.6 =
Thanks for using Quentn Plugin! Please update the plugin to improve the namespace of the rest API routes.

= 1.1.5 =
Thanks for using Quentn Plugin! Please update the plugin to improve handling of page access permission.

= 1.1.4 =
Thanks for using Quentn Plugin! Please update the plugin to fix elementor integration for WordPress version 5.6.

= 1.1.3 =
Thanks for using Quentn Plugin! Please update the plugin to fix issue with load elementor PRO forms integration file.

= 1.1.2 =
Thanks for using Quentn Plugin! Please update the plugin to implement Quentn redirect, flood protection and spam protection in Elementor forms.

= 1.1.1 =
Thanks for using Quentn Plugin! Please update the plugin to update web tracking code in WP when user updates settings in Quentn.

= 1.1.0 =
Thanks for using Quentn Plugin! Please update the plugin to add support of auto log-in links generated by Quentn.

= 1.0.9 =
Thanks for using Quentn Plugin! Please update the plugin to add support of Quentn datetime field with Elementor forms.

= 1.0.8 =
Thanks for using Quentn Plugin! Please update the plugin to fixes issue with Elementor radio form fields mapping with Quentn custom fields.

= 1.0.7 =
Thanks for using Quentn Plugin! Please update the plugin to fill Elementor PRO form fields automatically on page load.

= 1.0.6 =
Thanks for using Quentn Plugin! Please update the plugin to integrate Elementor PRO forms with Quentn.

= 1.0.5 =
Thanks for using Quentn Plugin! This version has some improvements in design and security. Please Upgrade immediately.