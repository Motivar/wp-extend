<?php
if (!defined('ABSPATH')) {
  exit;
}

/**
 * The Extend WP admin look, in two scopes, both styled by
 * build/css/ewp-admin-ui.css:
 *
 * - `ewp-admin-ui` on every options page rendered by templates/settings.php
 *   (registered through `awm_add_options_boxes_filter` without an
 *   `ext_callback`): the whole page.
 * - `ewp-admin-ui-fields` on post, term and user edit screens and on Extend
 *   WP's content edit forms (Fields, Post Types, Search Filters…): only the
 *   controls and repeaters inside Extend WP's own fields, compact.
 *
 * Every rule in the stylesheet hangs off one of the two body classes, so
 * pages with their own markup (`ext_callback`) and every other admin page keep
 * their current look.
 *
 * A plugin can turn either scope on or off for a screen with the
 * `ewp_admin_ui_enabled` / `ewp_admin_ui_fields_enabled` filters, and can
 * restyle both by setting the `--ewp-ui-*` custom properties on its screens
 * (see the top of ewp-admin-ui.scss).
 *
 * @since 1.5.4
 */
class EWP_Admin_UI
{
  const BODY_CLASS = 'ewp-admin-ui';
  const FIELDS_BODY_CLASS = 'ewp-admin-ui-fields';
  const HANDLE = 'ewp-admin-ui';

  /**
   * Screen bases whose Extend WP fields get the compact field look: post,
   * term and user edit screens.
   */
  const FIELDS_SCREEN_BASES = array('post', 'term', 'edit-tags', 'profile', 'user-edit');

  /** @var bool|null Cached result of is_enabled() for this request. */
  private static $enabled = null;

  /** @var bool|null Cached result of is_fields_enabled() for this request. */
  private static $fields_enabled = null;

  public function __construct()
  {
    add_filter('admin_body_class', [$this, 'body_class']);
    // The stylesheet (handle `ewp-admin-ui`, after its dependency awm-admin-style) is declared to the
    // Dynamic Asset Loader by EWP\Assets\Core_Assets and enqueued when should_load() is true.
  }

  /**
   * Whether the current screen is an options page rendered by
   * templates/settings.php.
   *
   * @return bool
   */
  public static function is_options_page()
  {
    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only screen check.
    if ($page === '') {
      return false;
    }
    $options = is_array(AWM_Meta::$ewp_options) ? AWM_Meta::$ewp_options : array();
    if (!$options) {
      global $metas;
      if ($metas instanceof AWM_Meta) {
        $options = (array) $metas->options_boxes();
      }
    }
    if (!isset($options[$page]) || !is_array($options[$page])) {
      return false;
    }

    // A page with its own callback renders its own markup.
    return empty($options[$page]['ext_callback']);
  }

  /**
   * Whether the current screen gets the Extend WP admin look.
   *
   * @return bool
   */
  public static function is_enabled()
  {
    if (self::$enabled !== null) {
      return self::$enabled;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) {
      return false;
    }

    /**
     * Filter whether an admin screen gets the Extend WP admin look
     * (`body.ewp-admin-ui` and build/css/ewp-admin-ui.css).
     *
     * @param bool      $enabled True on options pages rendered by
     *                           templates/settings.php, false elsewhere.
     * @param WP_Screen $screen  The current admin screen.
     * @return bool
     *
     * @since 1.5.4
     */
    self::$enabled = (bool) apply_filters('ewp_admin_ui_enabled', self::is_options_page(), $screen);

    return self::$enabled;
  }

  /**
   * Whether the current screen's Extend WP fields get the compact field look
   * (`body.ewp-admin-ui-fields`): controls and repeaters only, inside
   * Extend WP's own fields; the rest of the screen is untouched.
   *
   * @return bool
   */
  public static function is_fields_enabled()
  {
    if (self::$fields_enabled !== null) {
      return self::$fields_enabled;
    }
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen) {
      return false;
    }

    /**
     * Filter whether an admin screen's Extend WP fields get the compact field
     * look (`body.ewp-admin-ui-fields` and build/css/ewp-admin-ui.css).
     *
     * @param bool      $enabled True on post, term and user edit screens
     *                           (screen base `post`, `term`, `edit-tags`,
     *                           `profile`, `user-edit`) and on Extend WP's
     *                           content edit forms (is_content_form()), false
     *                           elsewhere.
     * @param WP_Screen $screen  The current admin screen.
     * @return bool
     *
     * @since 1.5.4
     */
    $enabled = in_array($screen->base, self::FIELDS_SCREEN_BASES, true) || self::is_content_form();
    self::$fields_enabled = (bool) apply_filters('ewp_admin_ui_fields_enabled', $enabled, $screen);

    return self::$fields_enabled;
  }

  /**
   * Whether the current screen is an Extend WP content edit form (Fields,
   * Post Types, Taxonomies, Search Filters, Content Types and any custom
   * content type): meta boxes in #poststuff, like a post screen.
   *
   * @return bool
   */
  public static function is_content_form()
  {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || !class_exists('AWM_Add_Custom_List')) {
      return false;
    }
    return in_array($screen->id, AWM_Add_Custom_List::$form_hooks, true);
  }

  /**
   * @param string $classes Space-separated admin body classes.
   * @return string
   */
  public function body_class($classes)
  {
    if (self::is_enabled()) {
      $classes .= ' ' . self::BODY_CLASS . ' ';
    }
    if (self::is_fields_enabled()) {
      $classes .= ' ' . self::FIELDS_BODY_CLASS . ' ';
    }
    return $classes;
  }

  /**
   * Whether the stylesheet loads on the current screen (the asset's `condition`).
   *
   * @return bool
   */
  public static function should_load()
  {
    return self::is_enabled() || self::is_fields_enabled();
  }
}

new EWP_Admin_UI();
