<?php
if (!defined('ABSPATH')) {
  exit; // Exit if accessed directly
}
/**
 * Extend WP Default Content Class
 * 
 * This class registers default content objects for the Extend WP plugin.
 * It handles dashboard widget management, admin menu configuration, and 
 * defines the settings fields for the plugin's administration interface.
 * 
 * @since 1.0.0
 */

class Extend_WP_Default_Content
{
  /**
   * Cached general settings.
   *
   * @var array|null
   */
  private static ?array $general_settings_cache = null;

  /**
   * Constructor
   * 
   * Initializes the class by registering hooks for admin menu and dashboard widgets.
   * 
   * @since 1.0.0
   * @return void
   */
  public function __construct()
  {
    add_filter('awm_add_options_boxes_filter', [$this, 'admin_menu'], 1);
    add_action('wp_dashboard_setup', [$this, 'remove_dashboard_widgets']);
    add_action('updated_option', [$this, 'on_option_updated'], 10, 3);
    add_filter('ewp_register_dynamic_assets', [$this, 'register_config_sync_assets']);
  }

  /**
   * Register the configuration sync module (migrate button) with the Dynamic Asset Loader.
   *
   * @param array $assets Registered assets.
   * @return array Assets with the module added.
   * @since 1.15.0
   */
  public function register_config_sync_assets($assets)
  {
    $assets[] = array(
      'handle'       => 'ewp-config-sync',
      'selector'     => '.ewp-config-sync',
      'type'         => 'script',
      'src'          => EWP_PLUGIN_URL . 'build/modules/ewp-config-sync.js',
      'version'      => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : '1.0.0',
      'context'      => 'admin',
      'dependencies' => array(),
      'in_footer'    => true,
      'localize'     => array(
        'objectName' => 'ewpConfigSync',
        'data'       => array(
          'restUrl' => rest_url('ewp/v1/'),
          'nonce'   => wp_create_nonce('wp_rest'),
          'strings' => array(
            'confirm' => __('Write one file per object, rename ewp_configuration.json and switch the layout? Importing environments must already run this plugin version.', 'extend-wp'),
            'working' => __('Migrating...', 'extend-wp'),
            'success' => __('Migrated. Commit the ewp-config folder and the renamed legacy file.', 'extend-wp'),
            'error'   => __('The migration failed. Check the export path and content types.', 'extend-wp'),
          ),
        ),
      ),
    );
    return $assets;
  }

  /**
   * The configuration sync panel of the export section (status notice and migrate button).
   *
   * Only built on the settings screen: it touches the file system.
   *
   * @return string HTML from templates/admin-view/config-sync-panel.php.
   * @since 1.15.0
   */
  private function config_sync_panel()
  {
    if (!$this->is_settings_screen()) {
      return '';
    }
    $status = (new \EWP\Content\Config_Sync())->status();
    return awm_parse_template(EWP_PLUGIN_DIR . 'templates/admin-view/config-sync-panel.php', array(
      'dormant'     => $status['dormant'],
      'can_migrate' => $status['layout'] !== \EWP\Content\Config_Sync::LAYOUT_PER_OBJECT || $status['legacy_file'],
    ));
  }

  /**
   * Whether the Extend WP settings page is being displayed.
   *
   * @return bool
   * @since 1.15.0
   */
  private function is_settings_screen()
  {
    return is_admin() && isset($_GET['page']) && 'extend-wp' === sanitize_key(wp_unslash($_GET['page'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
  }

  /**
   * Layout the settings page proposes: the legacy single file when one exists at the stored path, else per object.
   *
   * @return string `single` or `per_object`.
   * @since 1.15.0
   */
  private function default_export_layout()
  {
    $stored = get_option('ewp_auto_export_settings', array());
    $path   = is_array($stored) && isset($stored['path']) ? (string) $stored['path'] : '';
    return (new \EWP\Content\Config_Sync())->default_layout($path);
  }

  /**
   * Bust cache when ewp_general_settings is updated.
   *
   * @param string $option    The option name.
   * @param mixed  $old_value The old option value.
   * @param mixed  $value     The new option value.
   *
   * @hook updated_option
   * @since 1.0.0
   */
  public function on_option_updated(string $option, $old_value, $value): void
  {
    if ('ewp_general_settings' === $option) {
      self::bust_general_settings_cache();
    }
  }

  /**
   * Get general settings from ewp_general_settings option.
   *
   * Retrieves and caches the general settings array with defaults applied.
   * Single source of truth for accessing ewp_general_settings.
   *
   * @param string|null $key Optional specific setting key to retrieve.
   * @return array|mixed Full settings array if no key specified, or the value for the key.
   *
   * @since 1.0.0
   */
  public static function get_general_settings(?string $key = null)
  {
    if (self::$general_settings_cache === null) {
      $settings = get_option('ewp_general_settings', []);
      self::$general_settings_cache = is_array($settings) ? $settings : [];
    }

    if ($key === null) {
      return self::$general_settings_cache;
    }

    return self::$general_settings_cache[$key] ?? null;
  }

  /**
   * Bust the general settings cache.
   *
   * Call this when ewp_general_settings option is updated.
   *
   * @return void
   *
   * @since 1.0.0
   */
  public static function bust_general_settings_cache(): void
  {
    self::$general_settings_cache = null;
  }

  /**
   * Remove Dashboard Widgets
   * 
   * Removes default WordPress dashboard widgets for non-administrator users
   * based on plugin settings.
   * 
   * @since 1.0.0
   * @return void
   */
  public function remove_dashboard_widgets()
  {
    // If dashboard widgets are allowed in settings, exit early
    if (self::get_general_settings('ewp_allow_dashboard_core_widgets')) {
      return;
    }
    
    // Don't remove widgets for administrators
    if (current_user_can('administrator')) {
      return;
    }
    
    // Remove standard WordPress dashboard widgets
    remove_meta_box('dashboard_right_now', 'dashboard', 'normal');   // At a Glance
    remove_meta_box('dashboard_activity', 'dashboard', 'normal');    // Activity
    remove_meta_box('dashboard_quick_press', 'dashboard', 'side');   // Quick Draft
    remove_meta_box('dashboard_primary', 'dashboard', 'side');       // WordPress Events and News
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal'); // Site Health Status
    remove_meta_box('dashboard_secondary', 'dashboard', 'side');     // Other WordPress News
  }

  /**
   * Admin Menu Configuration
   * 
   * Adds the Extend WP menu item to the WordPress admin menu
   * based on user role permissions.
   * 
   * @since 1.0.0
   * @param array $options Existing menu options
   * @return array Modified menu options
   */
  public function admin_menu($options)
  {
    // Get allowed user roles from settings
    $allowed_users = (array) self::get_general_settings('ewp_user_access');

    // Always allow administrators
    $allowed_users[] = 'administrator';
    
    // Get current user information
    $user = wp_get_current_user();
    if (!$user->ID) {
      return $options;
    }
    
    // Get user roles
    $user_roles = $user->roles;
    
    // Check if current user has permission to access the menu
    if (empty(array_intersect($user_roles, $allowed_users))) {
      return $options;
    }
  
    // Add Extend WP menu to options
    $options['extend-wp'] = array(
      'title' => apply_filters('ewp_whitelabel_filter', __('Extend WP', 'extend-wp')),
      'parent' => false,
      'cap' => 'manage_options',
      'icon' => 'dashicons-admin-generic',
      'library' => $this->admin_fields(),
      'order' => 1
    );
    
    return $options;
  }

  /**
   * Admin Fields Configuration
   * 
   * Defines the settings fields and sections for the Extend WP admin interface.
   * Includes general settings, export/import configuration, and developer options.
   * 
   * @since 1.0.0
   * @return array Array of admin field configurations
   */
  public function admin_fields()
  {
    return apply_filters('ewp_admin_fields_filter', array(
        // General Settings Section
        'ewp_general_settings' => array(
          'case' => 'section',
          'label' => __('General Settings', 'extend-wp'),
          'include' => array(
            // User role access configuration
            'ewp_user_access' => array(
              'case' => 'user_roles',
              'exclude' => array('administrator'),
              'attributes' => array('multiple' => true),
              'label' => __('Select user roles with access to the plugin', 'extend-wp'),
            ),
            // Dashboard widgets permission
            'ewp_allow_dashboard_core_widgets' => array(
              'case' => 'input',
              'type' => 'checkbox',
              'label' => __('Allow dashboard core widgets to non administrators', 'extend-wp'),
            ),
          )
        ),
        
        // Export Settings Section
        'ewp_auto_export_settings' => array(
          'case' => 'section',
          'label' => __('Export EWP Content Configuration', 'extend-wp'),
          'explanation' => __('Export your content to files for backup or migration purposes: one file per object under <strong>ewp-config/</strong>, or a single <strong>ewp_configuration.json</strong>.', 'extend-wp'),
          'include' => array(
            // Auto export toggle
            'store' => array(
              'label' => __('Auto export', 'extend-wp'),
              'case' => 'input',
              'type' => 'checkbox',
              'after_message' => __('If enabled, the plugin will auto-export its content based on your configuration', 'extend-wp'),
            ),
            // Content types selection for export
            'types' => array(
              'label_class' => array('awm-needed'),
              'label' => __('Content Types', 'extend-wp'),
              'case' => 'ewp_content_types',
              'attributes' => array('multiple' => true),
              'show-when' => array('store' => array('values' => true))
            ),
            // File layout
            'layout' => array(
              'label' => __('File layout', 'extend-wp'),
              'case' => 'select',
              'default' => $this->default_export_layout(),
              'options' => array(
                'per_object' => array('label' => __('One file per object (recommended, no merge conflicts)', 'extend-wp')),
                'single' => array('label' => __('Single file (ewp_configuration.json)', 'extend-wp')),
              ),
              'show-when' => array('store' => array('values' => true)),
              'explanation' => __('Importing sites read either layout automatically, once they run a plugin version that supports it.', 'extend-wp'),
            ),
            // Export file path configuration
            'path' => array(
              'label_class' => array('awm-needed'),
              'label' => __('Filepath save location', 'extend-wp'),
              'case' => 'input',
              'type' => 'text',
              'show-when' => array('store' => array('values' => true)),
              'explanation' => sprintf(
                /* translators: %s: folder path */ __('Place just the folder path following this address <strong>%s</strong>. Filenames are auto-configured. Please also check that the path is writable by php!', 'extend-wp'),
                WP_CONTENT_DIR
              )
            ),
            // Status and migration
            'config_sync_panel' => array(
              'case' => 'html',
              'value' => $this->config_sync_panel(),
              'exclude_meta' => true,
              'show-when' => array('store' => array('values' => true)),
            ),
          ),
        ),
        
        // Import Settings Section
        'ewp_auto_import_settings' => array(
          'case' => 'section',
          'label' => __('Import EWP Content Configuration', 'extend-wp'),
          'explanation' => __('Import EWP content from the <strong>ewp-config</strong> folder (one file per object) or the legacy <strong>ewp_configuration.json</strong>. The files should exist in the path you are going to provide.', 'extend-wp'),
          'include' => array(
            // Import toggle
            'import' => array(
              'label' => __('Enable import', 'extend-wp'),
              'case' => 'input',
              'type' => 'checkbox',
              'after_message' => __('If enabled, the plugin will sync its content based on your configuration.', 'extend-wp'),
            ),
            // Import method selection
            'import_type' => array(
              'label_class' => array('awm-needed'),
              'label' => __('Import method', 'extend-wp'),
              'case' => 'select',
              'options' => array(
               // 'manual' => array('label' => __('Manual', 'extend-wp')),
                'auto' => array('label' => __('Auto', 'extend-wp')),
              ),
              'show-when' => array('import' => array('values' => true)),
            ),
            // Import file path configuration
            'path' => array(
              'label_class' => array('awm-needed'),
              'label' => __('Filepath load location', 'extend-wp'),
              'case' => 'input',
              'type' => 'text',
              'show-when' => array('import' => array('values' => true)),
              'explanation' => sprintf(
                /* translators: %s: folder path */ __('Place just the folder path following this address <strong>%s</strong>. Filename is auto-configured.', 'extend-wp'),
                WP_CONTENT_DIR
              )
            ),
          ),
        ),
        
        // Developer Settings Section
        'ewp_dev_settings' => array(
          'case' => 'section',
          'label' => __('Developer Settings', 'extend-wp'),
          'include' => array(
            // Google Maps API key configuration
            'google_maps_api_key' => array(
              'case' => 'input',
              'type' => 'text',
              'label' => __('Google Maps API key', 'extend-wp'),
            ),
            'frontend_styles' => array(
              'case' => 'select',
              'label' => __('Front-end styles', 'extend-wp'),
              'default' => 'load',
              'options' => array(
                'load' => array('label' => __('Load the Extend WP front-end styles (default)', 'extend-wp')),
                'none' => array('label' => __('Do not load the look styles (keep only the functional rules)', 'extend-wp')),
              ),
              'explanation' => __('The functional rules (show/hide, tab panels, required asterisk, loading spinner) always load. A plugin can also decide with the ewp_frontend_styles filter.', 'extend-wp'),
            ),
            'recently_seen' => array(
              'case' => 'post_types',
              'label' => __('Enable recenlty seen functionality for', 'extend-wp'),
              'attributes' => array('multiple' => true),
              'explanation' => __('Enable recenlty seen functionality for the selected post types. You can access recently seen via php/js', 'extend-wp'),
            ),
          )
        ),
      ),
    );
  }
}

/**
 * Initialize the Extend_WP_Default_Content class
 */
new Extend_WP_Default_Content();