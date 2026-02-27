I have added Freemius WordPress SDK to the Vendor folder.

Select a unique function name to easily access your plugin's Freemius instance:
enkypt_security_fs

Paid version slug:
enkypt-security-premium
The premium version's slug cannot be identical to the free version's slug.

Do you have a custom redirect after the plugin's activation? (e.g Getting Started) If so, what's the relative path? If not, move next.
Redirect to Dashboard page in the plugin.

Freemius now supports a multisite network level integration, allowing super-admins to execute network level actions such as network wide opt-in/skip and network wide license key activation. This feature is still in beta but you're welcome to give it a try:
Yes - activate the multisite network integration

Copy the code below AS IS and paste it into the top of your main plugin's PHP file, right after the plugin's header comment:

if ( ! function_exists( 'enkypt_security_fs' ) ) {
    // Create a helper function for easy SDK access.
    function enkypt_security_fs() {
        global $enkypt_security_fs;

        if ( ! isset( $enkypt_security_fs ) ) {
            // Activate multisite network integration.
            if ( ! defined( 'WP_FS__PRODUCT_24995_MULTISITE' ) ) {
                define( 'WP_FS__PRODUCT_24995_MULTISITE', true );
            }

            // Include Freemius SDK.
            require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

            $enkypt_security_fs = fs_dynamic_init( array(
                'id'                  => '24995',
                'slug'                => 'enkypt-security',
                'type'                => 'plugin',
                'public_key'          => 'pk_7db43b0129fe0d29efaa763ddad85',
                'is_premium'          => true,
                // If your plugin is a serviceware, set this option to false.
                'has_premium_version' => true,
                'has_addons'          => false,
                'has_paid_plans'      => true,
                'is_org_compliant'    => true,
                // Automatically removed in the free version. If you're not using the
                // auto-generated free version, delete this line before uploading to wp.org.
                'wp_org_gatekeeper'   => 'OA7#BoRiBNqdf52FvzEf!!074aRLPs8fspif$7K1#4u4Csys1fQlCecVcUTOs2mcpeVHi#C2j9d09fOTvbC0HloPT7fFee5WdS3G',
                'trial'               => array(
                    'days'               => 30,
                    'is_require_payment' => false,
                ),
                'menu'                => array(
                    'first-path'     => 'admin.php?page=enkyptsecurity',
                    'support'        => false,
                ),
            ) );
        }

        return $enkypt_security_fs;
    }

    // Init Freemius.
    enkypt_security_fs();
    // Signal that SDK was initiated.
    do_action( 'enkypt_security_fs_loaded' );
}

I have added the following three constants to the wp-config.php file of the local WordPress site.
define( 'WP_FS__DEV_MODE', true );
define( 'WP_FS__SKIP_EMAIL_ACTIVATION', true );
define( 'WP_FS__enkypt-security_SECRET_KEY', 'sk_M_bdx48J9kB<];F*V~Wiz^g~vve9F' );

/* That's all, stop editing! Happy blogging. */

The SDK comes with a special mechanism to auto deactivate the free version when activating the paid one. In order for this mechanism to work properly, you'd need to slightly adjust the code of the plugin's main file. It should look like that:
<?php
    /**
     * Plugin Name: Enkypt Security
     * .....
     */

    if ( ! defined( 'ABSPATH' ) ) {
        exit;
    }

    if ( function_exists( 'enkypt_security_fs' ) ) {
        enkypt_security_fs()->set_basename( true, __FILE__ );
    } else {
        /**
         * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE
         * `function_exists` CALL ABOVE TO PROPERLY WORK.
         */
        if ( ! function_exists( 'enkypt_security_fs' ) ) {

            // ... Freemius integration snippet ...

        }

        // ... Your plugin's main file logic ...
    }
?>

Using namespaces?
If you include the integration snippet outside the plugin's main file and that file is using a different namespace, since function_exists() is checking if the function exists relatively to the plugin main file's namespace, you'll need to include the namespace to the if condition as follows: if ( function_exists( '\Integration\Snippet\Namespace\enkypt_security_fs' ) ) {


---

# New Stuff:

Protecting paid logic from unauthorized use
If your plugin has a single paid plan, can_use_premium_code__premium_only() is the primary method you'll need to use to protect your paid features:

<?php
    // This entire code block will be remvoed from the free version.
    if ( enkypt_security_fs()->can_use_premium_code__premium_only() ) {

        // ... premium only logic ...

    }
?>

The code block will automatically be stripped from the free plugin version. Additionally, the logic within the if statement will only execute if the user is in a trial or has activated a valid license.

If your plugin has multiple plans offering different features, you can protect these features using is_plan():

<?php
    if ( enkypt_security_fs()->can_use_premium_code__premium_only() ) {
        if ( enkypt_security_fs()->is_plan( 'growth' ) ) {

            // ... logic related to the 'growth' plan and higher ...

        }

        if ( enkypt_security_fs()->is_plan( 'business' ) ) {

            // ... logic related to the 'business' plan and higher ...

        }
    }
?>
For more advanced control, explore the full list of methods and capabilities .

Adding contextual marketing and upsells
One effective technique to educate users about your paid features and increase conversion rates is to include contextual upsells. For example, you can add a setting for a paid feature (without implementing it), label it "Pro", and when the user interacts with it, inform them that it's a paid option and encourage them to upgrade.

To add logic that will execute only in the free codebase:

    echo '<label><input type="checkbox" name="pro-feature-1" />Pro Feature 1';
    if ( ! enkypt_security_fs()->is_premium() ) {
        // Adds a direct checkout link in the free version.
        echo sprintf( '<a href="%s"><small>Unlock Pro</small></a>', enkypt_security_fs()->checkout_url() );
    }
    echo '</label>';
To add logic that will execute only for non-paying users, even when running from the premium codebase:

<?php
    if ( enkypt_security_fs()->is_not_paying() ) {
        // Adds a marketing sections with a link to in-dashboard pricing page.
        echo '<section><h1>Awesome Features</h1>';
        echo sprintf( '<a href="%s">Upgrade Now!</a>', enkypt_security_fs()->get_upgrade_url() );
        echo '</section>';
    }
?>
You can find the full list of methods and capabilities here .

Excluding premium-only CSS & JS from the free version
You can exclude premium-only code from *.css and *.js files by wrapping the relevant code with the following meta comments:

(function($){
    /* <fs_premium_only> */

    // ... my premium only code ...

    /* </fs_premium_only> */
})(jQuery);
Excluding files and folders from the free plugin version
If you need to exclude files and folders from your free version, learn how to do it here .

WordPress.org Compliance
According to WordPress.org guidelines, all code hosted on WordPress.org must be free and fully functional. Code with paid features cannot be served from WordPress.org.

Therefore, to deploy your free plugin's version to WordPress.org, ensure you wrap all premium code with if ( enkypt_security_fs()->is__premium_only() ) or the other methods  provided to exclude premium features and files from the free version.

Testing
During development and testing, set the WP_FS__DEV_MODE constant to true to access Freemius Debug menu item. Add the following to your wp-config.php:

define( 'WP_FS__DEV_MODE', true );
Testing User Opt-in
The opt-in screen appears only once. After opting in or skipping, it will not show again. To reset this state, open Freemius Debug in the admin dashboard and delete the accounts.

Skipping Email Activation
For security and data integrity reasons, when a user opts in and has previously opted into Freemius, an activation email to complete the process. This prevents account hijacking but may slow down development and testing. To skip this step, add the following to your wp-config.php:

define( 'WP_FS__DEV_MODE', true );
define( 'WP_FS__SKIP_EMAIL_ACTIVATION', true );
define( 'WP_FS__enkypt-security_SECRET_KEY', 'sk_M_bdx48J9kB<];F*V~Wiz^g~vve9F' );
Production Debugging
Access the Freemius Debug page directly via your-site.com/wp-admin/admin.php?page=freemius to get information about the active SDK, Freemius-powered plugins on the site, users and more.

Sandbox Payments
Freemius provides an option to test the checkout process as a buyer to ensure everything works as expected.

To enable sandbox payments mode, add your secret key to wp-config.php:

define( 'WP_FS__enkypt-security_SECRET_KEY', 'sk_M_bdx48J9kB<];F*V~Wiz^g~vve9F' );
Finally, to test the checkout, use any of the testing credit cards  or PayPal accounts  provided by Freemius.

Deployment
Ready to release a new version? Great! Zip your plugin's root folder and upload it in the Deployment section. Our PHP Processor will automatically generate two versions of your plugin:

Premium version: Identical to your uploaded version, including all code. Available for download only to your paying or trial customers.
Free version: Stripped of all paid features based on the licensing logic .
Assuming you've properly marked all paid logic and your plugin complies with WordPress.org guidelines, you can download the auto-generated free version from Freemius and upload it to WordPress.org.

Misc
WordPress core only supports a single static handler link to the uninstall hook using register_uninstall_hook() or by adding an uninstall.php file to your plugin's directory. Since Freemius tracks the uninstall event, using either of these methods will prevent the uninstall data, including user feedback, from being sent.

To resolve this, move the logic from uninstall.php to a function and delete the file. The goal is to have the uninstall logic in a function. Once ready, hook it to the Freemius uninstall action, which will execute after the uninstall event is reported to the server:

<?php
    // Not like register_uninstall_hook(), you do NOT have to use a static function.
    enkypt_security_fs()->add_action('after_uninstall', 'enkypt_security_fs_uninstall_cleanup');
?>
