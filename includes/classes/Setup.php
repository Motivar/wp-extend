<?php

namespace EWP;

/**
 * create the class to add all libraries so we can use them in the plugin
 *
 * @see         link
 *
 * @author      Motivar
 *
 * @version     1.0.0
 */
if (!defined('ABSPATH')) {
 exit;
}

class Setup
{
 /**
  * Load every module in dependency order and register the core hooks.
  *
  * @return void
  */
 public function __construct()
 {
  /*options re-save encrypted after update; post/term/user meta is encrypted in the save path (awm_custom_meta_update_vars() → awm_meta_save_encryption()), since update_{$type}_meta is an action whose return value was ignored*/
  add_action('updated_option', 'awm_encrypt_option_after_save', 10, 3);

  add_action('init', function () {
   load_plugin_textdomain('extend-wp', false, awm_relative_path . '/languages');
  });

  // Initialize the EWP Logger system early (priority 0) so viewer can register
  // assets before Dynamic Asset Loader collects them (priority 1)
  add_action('init', function () {
   $logger = \EWP\Logger\EWP_Logger::instance();
   $logger->init();
  }, 0);
  require_once 'class-request-context.php';
  /*guarded, unguessable files under uploads (logger); before the logger*/
  require_once 'class-private-files.php';
  /*object-free unserialize for stored meta, logs and imports*/
  require_once 'class-serialization.php';
  $front_end = Request_Context::is_front_end();
  $has_cli   = class_exists('WP_CLI');

  require_once 'adminMessages/class-adminMessages.php';
  require_once 'ewp-gallery/class-ewp-gallery.php';
  require_once 'ewp-fields/class-field.php';
  require_once 'ewp-wp-content/class-template-resolver.php';
  require_once 'ewp-wp-content/class-wp-content.php';
  /*must stay after ewp-fields, both hook at PHP_INT_MAX and equal priorities fire in registration order*/
  require_once 'ewp-wp-content/class-meta-inheritance.php';
  require_once 'ewp-wp-content/class-slug-manager.php';
  require_once 'ewp-wp-content/class-wp-content-installer.php';
  require_once 'ewp-search-filter/class-wp-search.php';
  /*field-builder helpers, served only through the REST routes of Field_Builder_Resource; EWP_Surfaces::boot() requires it again on demand*/
  if (!$front_end) {
   require_once 'awm-api/class-awm-api.php';
  }
  require_once 'awm-api/class-awm-dynamic-api.php';
  /*tabbed edit layout (EWP\Layout\Tabbed_Layout, ewp_render_tabbed_layout()); its layout_of() is read by the content setup, so before the content DB api*/
  require_once 'ewp-tabbed-layout/class-tabbed-layout.php';
  require_once 'ewp-tabbed-layout/functions.php';
  require_once 'awm-content-db-api/init.php';
  /*shared read/write implementation behind the content REST routes, `wp ewp content` and the content abilities; must follow the content DB api*/
  require_once 'ewp-content/class-content-service.php';
  /*cleans the values of a REST section save (tabbed layout) by field case/type*/
  require_once 'ewp-content/class-section-sanitizer.php';
  require_once 'class-meta-save-guard.php';
  /*asset declarations: AWM_Meta::init() registers them, so they load first*/
  require_once 'class-asset-screen-matcher.php';
  require_once 'ewp-assets/class-frontend-styles.php';
  require_once 'ewp-assets/class-admin-scope.php';
  require_once 'ewp-assets/class-core-assets.php';
  require_once 'class-extend-wp.php';
  /*prepared-statement layer (EWP\Db) used by AWM_DB_Creator's row CRUD*/
  require_once 'ewp-db/init.php';
  require_once 'awm-db/class-db-creator.php';
  /*options-page admin look (body.ewp-admin-ui + build/css/ewp-admin-ui.css); needs AWM_Meta's options registry, so after class-extend-wp.php*/
  if (!$front_end) {
   require_once 'ewp-admin-ui/class-ewp-admin-ui.php';
  }
  /*wp-admin list tables and edit forms for custom content; nothing on the front end renders them*/
  if (!$front_end) {
   require_once 'awm-list-tables/class-list-table.php';
   /*DataViews list for content types (filter ewp_content_list_ui); registers its module with the Dynamic Asset Loader at load, before init priority 1*/
   require_once 'awm-list-tables/class-content-list-ui.php';
  }
  require_once 'awm-customizer/class-customizer.php';
  require_once 'ewp-third-party/class-wpml.php';
  require_once 'ewp-third-party/class-wp-rocket.php';
  require_once 'ewp-gutenburg/class-register.php';
  /*bails without WP_CLI anyway; the self-test shim re-includes it through EWP_Self_Test::load_cli()*/
  if ($has_cli) {
   require_once 'wp-cli/class-cli-commands.php';
  }
  require_once 'dev-tools/init.php';
  require_once 'class-critical-css-file.php';
  require_once 'class-dynamic-asset-loader.php';
  require_once 'ewp-logger/class-ewp-logger.php';
  /*admin page, REST and CLI only; EWP_Surfaces::boot() requires it again on demand for Options_Resource*/
  if (!$front_end) {
   require_once 'ewp-options-portability/class-options-portability.php';
  }
  /*old REST API Health admin URL: redirects to the standalone MammothWP REST Health plugin*/
  if (!$front_end) {
   require_once 'ewp-rest-health-moved/class-ewp-rest-health-moved.php';
   (new \EWP_REST_Health_Moved())->init();
  }
  /*registers manifest.json and the cases with the mammothwp/wp-self-test package (lib/), which boots on plugins_loaded unless `mmwp_self_test_enabled` says otherwise (off on production since package 0.7.0); a front-end request never runs self-tests*/
  if ($front_end) {
   add_filter('mmwp_self_test_enabled', '__return_false');
  } else {
   require_once 'ewp-self-test/class-ewp-self-test.php';
  }
  /*must stay after every module it wraps: the abilities read the content type registry, the logger, options portability and the self-test runner*/
  require_once 'ewp-abilities/class-ewp-abilities.php';
  /*declares the plugin's resources with the mammothwp/wp-kit package (lib/, loaded by Composer); REST, WP-CLI and abilities are generated from them (must follow the modules whose services it wraps)*/
  require_once 'ewp-surfaces/class-ewp-surfaces.php';
  /*uses EWP\Content\Content_Service (loaded above); kept after ewp-abilities so the shim-based self-test loads it in the same order as production; bails without WP_CLI*/
  if ($has_cli) {
   require_once 'awm-content-db-api/custom-content/class-content-cli.php';
  }

 }
}