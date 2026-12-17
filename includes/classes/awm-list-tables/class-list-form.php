<?php
if (!defined('ABSPATH')) {
  exit;
}

/**
 * Class for handling custom list views in WordPress admin
 * 
 * @since 1.0.0
 */
class AWM_Add_Custom_List
{
  /**
   * Static item data storage
   * 
   * @var array
   */
  private static $item_data = array();
  
  /**
   * Meta boxes configuration
   * 
   * @var array
   */
  private $meta_boxes;
  
  /**
   * Page hook for the main page
   * 
   * @var string
   */
  private $page_hook;
  
  /**
   * Update metas configuration
   * 
   * @var array
   */
  private $update_metas;
  
  /**
   * Page ID
   * 
   * @var string
   */
  private $page_id;
  
  /**
   * Page link URL
   * 
   * @var string
   */
  private $page_link;

  /** @var array List arguments (the edit link of a saved item is built from them, see awm_edit_screen_link()). */
  private $list_args = array();
  
  /**
   * Custom ID
   * 
   * @var string
   */
  private $custom_id;
  
  /**
   * Custom list configuration
   * 
   * @var array
   */
  private $custom_list;
  
  /**
   * Page hook for submenu page
   * 
   * @var string
   */
  private $pagehook;


  private $show_delete;

  /**
   * Capability needed to save or delete items on this page (the content type's `capability`).
   *
   * @var string
   */
  private $capability = 'manage_options';

  /**
   * Hook suffixes of every registered edit form page (`{id}_form`), so other
   * modules can tell these screens apart (EWP_Admin_UI styles their fields).
   *
   * @var string[]
   *
   * @since 1.5.4
   */
  public static $form_hooks = array();

  /**
   * Registers the custom list form page and hooks its load, footer, save and notice callbacks.
   *
   * @param array $args Registration args: `custom_id` (string) content type id and `custom_list` (array) list/form page definition.
   * @return void
   */
  public function __construct($args)
  {
    $this->custom_id = $args['custom_id'];
    $this->custom_list = $args['custom_list'];
    $this->flx_register_custom_list_view($this->custom_id, $this->custom_list);
    if (!empty($this->pagehook)) {
      self::$form_hooks[] = $this->pagehook;
    }
    add_action('load-' . $this->pagehook, array($this, 'on_load_page'));
    add_action('admin_init', array($this, 'save_page'), 10);
    add_action('admin_notices', [$this, 'show_message'], 100);
  }

  /**
   * Prints the 'Content updated!' admin notice when the `ewp_updated` request flag is set.
   *
   * @return void
   */
  public function show_message()
  {
    if (isset($_REQUEST['ewp_updated'])) { ?>
<div class="notice notice-success">
 <p><?php esc_html_e('Content updated!', 'extend-wp'); ?></p>
</div>
<?php
      unset($_REQUEST['ewp_updated']);
    }
  }


  /**
   * with this function we register the custom list for the users
   * @param string $id the key for the menu 
   * @param array $menu_args the arguments for the list
   */

  public function flx_register_custom_list_view($id, $menu_args)
  {

    $defaults = array(
      'id' => $id,
      'parent' => false,
      'results_per_page' => 50,
      'list_name' => $id,
      'icon_url' => '',
      'capability' => 'activate_plugins',
      'show_new' => true,
      'show_delete' => true,
      'disable_new' => false,
    );
    $args = array_merge($defaults, $menu_args);

    if (isset($args)) {
      $parent = $id = $args['id'];

      // if the new page is a sub list then a sub menu page is created instead of a new menu page
      if ($args['parent']) {
        add_submenu_page(
          $args['parent'],
          ucwords($args['list_name']),
          ucwords($args['list_name']),
          $args['capability'],
          $id,
          function () use ($args) {
            flx_table_list_page_handler($args);
          }
        );
        $parent = $args['parent'];
      } else {
        add_menu_page(
          ucwords($args['list_name']),
          ucwords($args['list_name']),
          $args['capability'],
          $id,
          // Declare an inline function that calls the handler function with arguments. Inline function uses parameters
          function () use ($args) {
            flx_table_list_page_handler($args);
          },
          /* since 1.11.0: the registration's icon_url reaches the menu */
          $args['icon_url']
        );
      }
      // Edit page form

      /**
       * Add submenu page with proper parameter validation
       * When show_new is false, use empty string as parent to hide from menu but still register the page
       * Empty string prevents PHP 8.1+ strpos() deprecation warning (instead of null)
       */
      $menu_title = isset($args['list_name_singular']) ? sprintf(/* translators: %s: item / content type name */ __('New %s', 'extend-wp'), $args['list_name_singular']) : __('New Item', 'extend-wp');
      $page_title = $menu_title;
      $parent_menu = (isset($args['show_new']) && $args['show_new'] === false) ? '' : $parent;

      $this->pagehook = add_submenu_page(
        $parent_menu,
        $page_title,
        $menu_title,
        $args['capability'],
        $id . '_form',
        function () use ($args) {
          $this->flx_table_list_sub_page_handler($args);
        }
      );

      /**
       * A hidden page (show_new false) is in no menu, so get_admin_page_title()
       * finds no title and admin-header.php passes null to strip_tags()
       * (deprecated since PHP 8.1). Give it the page title before the header.
       */
      if ($this->pagehook && $parent_menu === '') {
        add_action('load-' . $this->pagehook, function () use ($page_title) {
          global $title;
          if (empty($title)) {
            $title = $page_title;
          }
        });
      }

      /**
       * Filters the meta boxes of a custom content form page.
       *
       * @since 1.0.0
       *
       * @param array  $metaboxes Meta box definitions registered for the page.
       * @param string $id        Page id of the custom list.
       */
      $this->meta_boxes = apply_filters('awm_content_db_metaboxes_filter', isset($args['metaboxes']) ? $args['metaboxes'] : array(), $id);

      $this->page_hook = $this->pagehook;
      $this->update_metas = isset($args['update_metas']) ? $args['update_metas'] : array();
      $this->page_id = $args['id'];
      $this->show_delete = isset($args['show_delete']) ? $args['show_delete'] : true;
      $this->capability = !empty($args['capability']) ? (string) $args['capability'] : 'manage_options';

      // Create a method to handle parent path validation
      $pre = $this->validateParentPath($args);
      
      // Ensure we're not passing null to str_replace (used in admin_url)
      $this->page_link = !empty($pre) ? $pre . '&page=' . $args['id'] : 'admin.php?page=' . $args['id'];
      $this->list_args = $args;
    }
  }

  /**
   * Returns the parent menu path only when it points to an `edit.php` screen, otherwise an empty string.
   *
   * @param array $args Page args; the optional `parent` key holds the parent menu slug/path.
   * @return string Validated parent path, or an empty string.
   */
  private function validateParentPath($args)
  {
    // Default to empty string
    $parentPath = '';

    // Check if parent is set and not empty
    if (isset($args['parent']) && !empty($args['parent'])) {
      $parentPath = (string)$args['parent'];

      // Only keep parent path if it contains 'edit.php'
      if (strpos($parentPath, 'edit.php') === false) {
        $parentPath = '';
      }
    }

    return $parentPath;
  }


  /**
   * Handle the edit form's save and the form's Delete link (`admin_init`).
   *
   * Both need the page's nonce and, since 1.11.0, the content type's capability (before only the nonce
   * was checked). The delete goes through Content_Service::delete_items(), so a type's `surfaces.delete`
   * routes or refuses it.
   *
   * @return void
   */
  public function save_page()
  {
    /*save function*/
    if (isset($_POST['ewp_list_page_hook_nonce']) && wp_verify_nonce($_POST['ewp_list_page_hook_nonce'], $this->page_hook)) {
      $this->require_capability();
      $id = awm_custom_content_save($this->custom_id, $_POST);
      if (is_wp_error($id)) {
        echo esc_html($id->get_error_message());
        exit;
      }
      wp_redirect(awm_edit_screen_link($this->list_args) . '&id=' . (int) $id . '&ewp_updated=1');
      exit;
    }
    if (isset($_REQUEST['_wpnonce']) && wp_verify_nonce($_REQUEST['_wpnonce'], $this->page_id . '_delete') && isset($_REQUEST['id'])) {
      $this->require_capability();
      $service = new \EWP\Content\Content_Service();
      $result = $service->delete_items($this->custom_id, explode(',', (string) wp_unslash($_REQUEST['id'])));
      if (is_wp_error($result) && $result->get_error_code() !== 'ewp_abilities_not_found') {
        wp_die(esc_html($result->get_error_message()), '', array('response' => 403, 'back_link' => true));
      }
      wp_redirect($this->page_link . '&deleted=1');
      exit;
    }
  }

  /**
   * Stop the request unless the current user has the page's capability.
   *
   * @return void
   * @since 1.11.0
   */
  private function require_capability()
  {
    if (!self::user_can($this->capability)) {
      wp_die(esc_html__('Sorry, you are not allowed to change these items.', 'extend-wp'), '', array('response' => 403, 'back_link' => true));
    }
  }

  /**
   * Whether the current user may save or delete items guarded by a capability.
   *
   * @param string $capability Capability (the content type's `capability`).
   * @return bool
   * @since 1.11.0
   */
  public static function user_can($capability)
  {
    return current_user_can($capability !== '' ? $capability : 'manage_options');
  }

  /**
   * Formerly printed the inline postbox setup script in the page footer.
   *
   * @deprecated 1.14.0 The setup moved to the ES module
   *             assets/js/modules/ewp-content-form-postboxes.js, loaded by the
   *             Dynamic Asset Loader when #ewp-content-form is on the page.
   * @return void
   */
  public function on_page_footer()
  {
  }

  /**
   * Loads (once per request) the content row and its meta for the `id` request parameter.
   *
   * @return array Array with `item` (main table row) and `meta` (meta values); both empty when no id is requested.
   */
  public function get_current_view_data()
  {
    if (!empty(self::$item_data)) {
      return self::$item_data;
    }
    $current_id = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
    self::$item_data['item'] = self::$item_data['meta'] = array();
    if (!empty($current_id)) {
      self::$item_data['item'] = awm_get_db_content($this->custom_id, array('include' => array($current_id)))[0];
      self::$item_data['meta'] = awm_get_db_content_meta($this->custom_id, $current_id);
    }
    return self::$item_data;
  }

  /**
   * Enqueues postbox scripts and registers the meta boxes and the update actions box for the page.
   *
   * @return void
   */
  public function on_load_page()
  {
    global $ewp_content_id;
    $item_data = $this->get_current_view_data();
    $ewp_content_id = isset($_REQUEST['id']) ? $_REQUEST['id'] : false;
    wp_enqueue_script('common');
    wp_enqueue_script('wp-lists');
    wp_enqueue_script('postbox');
    $metaboxes = $this->meta_boxes;
    $update_metas = $this->update_metas;
    if (!empty($metaboxes)) {

      foreach ($metaboxes as $metaBoxKey => $metaBoxData) {
        if ($metaBoxKey == 'basics') {
          continue;
        }
        $metaBoxData = $this->prepare_box($metaBoxKey, $metaBoxData, $item_data);
        if (empty($metaBoxData['library'])) {
          continue;
        }
        add_meta_box(
          $metaBoxKey,
          $metaBoxData['title'], // $title
          function () use ($metaBoxData) {
            $content = $this->box_content($metaBoxData);
            if (!empty($content)) {
              echo AWM_Meta::meta_box_html('content', $metaBoxData, $content, 'post'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
            }
          },
          $this->page_hook, // $page
          $metaBoxData['context'], // $context
          $metaBoxData['priority'] // $priority
        );
      }
    }
    add_meta_box(
      'flx_list_custom_submit_' . $this->page_hook,
      __('Update actions', 'extend-wp'), // $title
      function () use ($update_metas) {
        echo $this->update_box($update_metas); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- awm_show_content() output, escaped inside it.
      },
      array($this->page_hook), // $page
      'side', // $context
      'high'
    ); // $priority
  }

  /**
   * Resolve a box's library and fill the values of the row being edited.
   *
   * @param string $box_key   Box key.
   * @param array  $box       Box definition (`library`, `title`, `context`, `priority`, …).
   * @param array  $item_data Current row, from get_current_view_data() (`item`, `meta`).
   * @return array The box with `library` (values in `attributes.value`), `post` (row id) and `id`; `library` is empty when the box has no fields.
   * @since 1.18.0
   */
  private function prepare_box($box_key, array $box, array $item_data)
  {
    $box['library'] = awm_callback_library(awm_callback_library_options($box), $box_key);
    if (!empty($box['library']) && isset($item_data['meta'])) {
      foreach ($box['library'] as $key => &$meta) {
        /*get the value from meta item*/
        $value = isset($item_data['meta'][$key]) ? $item_data['meta'][$key] : '';
        if (isset($meta['sql_key'])) {
          /*check if value is stored in the main table*/
          $value = isset($item_data['item'][$meta['sql_key']]) ? $item_data['item'][$meta['sql_key']] : '';
        }
        $meta['attributes']['value'] = $value;
      }
      unset($meta);
    }
    $box['post'] = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
    $box['id'] = $box_key;
    $box['context'] = isset($box['context']) ? $box['context'] : 'normal';
    $box['priority'] = isset($box['priority']) ? $box['priority'] : 'default';
    return $box;
  }

  /**
   * Rendered fields of a prepared box (the `awm_add_meta_boxes_filter_content` filter applies).
   *
   * @param array $box Box from prepare_box().
   * @return string Fields HTML.
   * @since 1.18.0
   */
  private function box_content(array $box)
  {
    $view = isset($box['view']) ? $box['view'] : 'post';
    $box['library']['awm-id'] = $box['id'];
    /**
     * Filters the rendered HTML of a meta box on a custom content form page.
     *
     * @since 1.0.0
     *
     * @param string $content Rendered meta box fields HTML.
     * @param string $box_id  Meta box key.
     */
    return apply_filters('awm_add_meta_boxes_filter_content', awm_show_content($box['library'], $box['post'], $view), $box['id']);
  }

  /**
   * Whether this form renders the tabbed layout: the type opted in with `layout` = `tabs` and a saved row is open (a new row
   * has no id to save a section against, so it uses the classic form and lands on the tabbed screen after the first save).
   *
   * @return bool
   * @since 1.18.0
   */
  public function uses_tabbed_layout()
  {
    $layout = isset($this->list_args['layout']) ? $this->list_args['layout'] : 'default';
    return \EWP\Layout\Tabbed_Layout::LAYOUT_TABS === $layout && !empty($_REQUEST['id']) && absint($_REQUEST['id']) > 0;
  }

  /**
   * Boxes of the tabbed layout: the type's metaboxes as cards (keys `tab`, `area`, `order`, `action`).
   *
   * @return array Box id => `{ title, html, tab, area, order, action }`.
   * @since 1.18.0
   */
  private function layout_boxes()
  {
    $item_data = $this->get_current_view_data();
    $boxes = array();
    foreach ((array) $this->meta_boxes as $key => $box) {
      if ('basics' == $key) {
        continue;
      }
      $box = $this->prepare_box($key, $box, $item_data);
      if (empty($box['library'])) {
        continue;
      }
      $boxes[$key] = array(
        'title' => isset($box['title']) ? $box['title'] : $key,
        'html' => $this->box_content($box),
        'tab' => isset($box['tab']) ? (string) $box['tab'] : '',
        'area' => isset($box['area']) ? (string) $box['area'] : 'main',
        'order' => isset($box['order']) ? (int) $box['order'] : 10,
        'action' => isset($box['action']) ? $box['action'] : array(),
      );
    }
    return $boxes;
  }

  /**
   * Meta boxes registered for this screen by other code (add_meta_box() with the page hook), rendered as cards.
   * The type's own boxes and the update actions box are skipped; their cards never save through REST (`section` false).
   *
   * @return array Box id => `{ title, html, section }`.
   * @since 1.18.0
   */
  private function addon_boxes()
  {
    global $wp_meta_boxes;
    $addons = array();
    $own = array_merge(array_keys((array) $this->meta_boxes), array('flx_list_custom_submit_' . $this->page_hook));
    $registered = isset($wp_meta_boxes[$this->page_hook]) ? (array) $wp_meta_boxes[$this->page_hook] : array();
    foreach ($registered as $priorities) {
      foreach ((array) $priorities as $boxes) {
        foreach ((array) $boxes as $id => $box) {
          if (empty($box) || !is_array($box) || in_array($id, $own, true) || !is_callable($box['callback'])) {
            continue;
          }
          ob_start();
          call_user_func($box['callback'], null, $box);
          $addons[$id] = array('title' => (string) $box['title'], 'html' => (string) ob_get_clean(), 'section' => false);
        }
      }
    }
    return $addons;
  }

  /**
   * Header of the tabbed layout (title, status pill, primary action, "More actions"), filterable per content type.
   *
   * @return array Arguments for EWP\Layout\Tabbed_Layout::render(): `title`, `status`, `primary_action`, `more_actions`, `summary`.
   * @since 1.18.0
   */
  private function layout_header()
  {
    $item = (array) $this->get_current_view_data()['item'];
    $status = isset($item['status']) ? (string) $item['status'] : '';
    $statuses = isset($this->list_args['status']) ? (array) $this->list_args['status'] : array();
    $more = array(array('label' => __('See all', 'extend-wp'), 'url' => admin_url($this->page_link)));
    if (!empty($item['content_id']) && $this->show_delete && self::user_can($this->capability)) {
      $more[] = array('label' => __('Delete', 'extend-wp'), 'danger' => true, 'url' => wp_nonce_url(admin_url($this->page_link . '&id=' . absint($item['content_id']) . '&action=delete'), $this->page_id . '_delete'));
    }
    $header = array(
      'title' => isset($item['content_title']) && '' !== (string) $item['content_title'] ? (string) $item['content_title'] : (string) $this->list_args['list_name_singular'],
      'status' => array('label' => isset($statuses[$status]['label']) ? (string) $statuses[$status]['label'] : $status, 'tone' => 'neutral'),
      'primary_action' => array(),
      'more_actions' => $more,
      'summary' => array(),
    );
    /**
     * Filters the header of the tabbed edit layout of a content type (the type supplies its own primary action, more actions, status slot and summary cards).
     *
     * @since 1.18.0
     *
     * @param array  $header       `title`, `status` (`label`, `tone`), `status_html` (optional markup replacing the pill), `primary_action` (`label`, `url` | `id`), `more_actions` (list of `label`, `url`, `danger`), `summary` (list of `label`, `value`, `hint`).
     * @param string $content_type Content type id.
     * @param array  $item         Row being edited (`content_id`, `content_title`, `status`, …).
     */
    return apply_filters('ewp_content_layout_header', $header, $this->custom_id, $item);
  }

  /**
   * HTML of the tabbed layout for the row being edited (cards per tab, REST section saves).
   *
   * @return string HTML.
   * @since 1.18.0
   */
  private function render_tabbed_layout()
  {
    $id = absint($_REQUEST['id']);
    $prefix = isset($this->list_args['rest_prefix']) ? $this->list_args['rest_prefix'] : 'ewp';
    $base = isset($this->list_args['rest_base']) ? $this->list_args['rest_base'] : $this->custom_id;
    $args = $this->layout_header() + array(
      'id' => 'ewp-layout',
      'tabs' => isset($this->list_args['tabs']) ? (array) $this->list_args['tabs'] : array(),
      'boxes' => $this->layout_boxes(),
      'addons' => $this->addon_boxes(),
      'rest' => self::user_can($this->capability) ? array('url' => rest_url($prefix . '/' . $base . '/section/' . $id), 'nonce' => wp_create_nonce('wp_rest')) : array(),
    );
    /**
     * Filters the arguments of a content type's tabbed edit layout before it is rendered.
     *
     * @since 1.18.0
     *
     * @param array  $args         Layout arguments (EWP\Layout\Tabbed_Layout::render()).
     * @param string $content_type Content type id.
     */
    $args = apply_filters('ewp_content_layout_args', $args, $this->custom_id);
    return ewp_render_tabbed_layout($args);
  }

  /**
   * Renders the update actions box (status field, delete link, save button, row id and hash) from templates/admin-view/update-box.php.
   *
   * @param array $data Update metas registered for the page; currently unused by this method.
   * @return string Rendered HTML of the box.
   */
  public function update_box($data)
  {
    global $ewp_args;
    $item_data = $this->get_current_view_data();

    $select_box = '';
    if (isset($ewp_args['status']) && !empty($ewp_args['status'])) {
      $select = array(
        'status' => array(
          'case' => 'select',
          'label' => __('Status', 'extend-wp'),
          'removeEmpty' => true,
          'options' => $ewp_args['status'],
          'label_class' => array('awm-needed'),
          'attributes' => array('value' => isset($item_data['item']['status']) ? $item_data['item']['status'] : '')
        )
      );
      $select_box = awm_show_content($select);
    }
    $item = isset($item_data['item']) && is_array($item_data['item']) ? $item_data['item'] : array();
    $id   = isset($item['content_id']) ? absint($item['content_id']) : 0;

    return awm_parse_template(EWP_PLUGIN_DIR . 'templates/admin-view/update-box.php', array(
      'status_html' => (string) $select_box,
      'delete_url'  => ($id && $this->show_delete) ? wp_nonce_url(admin_url($this->page_link . '&id=' . $id . '&action=delete'), $this->page_id . '_delete') : '',
      'save_text'   => $id ? __('Update', 'extend-wp') : __('Save', 'extend-wp'),
      'details'     => self::row_details($item, (string) $this->page_id),
    ));
  }

  /**
   * Entries of the "Row details" disclosure in the update box: the row's id
   * and hash by default, extended by the `ewp_content_row_details` filter.
   *
   * @param array  $item         Row being edited (`content_id`, `hash`, `status`, …); empty for a new row.
   * @param string $content_type Content type id (the form's page id).
   * @return array<string, array{label: string, value: string, code: bool, html: bool}> Entries keyed by slug;
   *               entries without a label or value are dropped.
   */
  public static function row_details(array $item, $content_type)
  {
    $details = array();
    if (!empty($item['content_id'])) {
      $details['content_id'] = array('label' => __('ID', 'extend-wp'), 'value' => (string) absint($item['content_id']), 'code' => true);
      if (!empty($item['hash'])) {
        $details['hash'] = array('label' => __('Hash', 'extend-wp'), 'value' => (string) $item['hash'], 'code' => true);
      }
    }

    /**
     * Filter the entries of the "Row details" disclosure in the update box of
     * a custom content edit form (collapsed by default, under Save/Update).
     *
     * Each entry is keyed by a slug and holds `label` and `value` (strings),
     * plus optional `code` (bool, monospace and click-to-select, like the id
     * and hash) and `html` (bool: `value` is markup, passed through
     * wp_kses_post(); otherwise it is escaped as text). Return an empty array
     * to hide the disclosure.
     *
     * @since 1.14.0
     *
     * @param array  $details      Entries keyed by slug (`content_id`, `hash` for a saved row; none for a new one).
     * @param array  $item         Row being edited (`content_id`, `hash`, `status`, `created`, `modified`, …); empty for a new row.
     * @param string $content_type Content type id.
     */
    $details = apply_filters('ewp_content_row_details', $details, $item, $content_type);

    return self::normalize_row_details(is_array($details) ? $details : array());
  }

  /**
   * Keep well-formed row-detail entries and fill in the optional flags.
   *
   * @param array $details Filtered entries.
   * @return array<string, array{label: string, value: string, code: bool, html: bool}>
   */
  private static function normalize_row_details(array $details)
  {
    $normalized = array();
    foreach ($details as $key => $entry) {
      if (!is_array($entry) || !isset($entry['label'], $entry['value']) || !is_scalar($entry['value']) || '' === (string) $entry['value']) {
        continue;
      }
      $normalized[$key] = array(
        'label' => (string) $entry['label'],
        'value' => (string) $entry['value'],
        'code'  => !empty($entry['code']),
        'html'  => !empty($entry['html']),
      );
    }
    return $normalized;
  }


  /**
   * Callback function used to add the add new / edit pages for the custom filox table lists
   * 
   * @param string $list_name - The name of the table list. Used for the menu page name and the slug url as well
   * @param string $table_name - The name of the SQL table to get the data from. Do NOT include table prefix
   */
  public function flx_table_list_sub_page_handler($args)
  {
    global $ewp_args;
    $args['page_hook'] = $this->page_hook;
    $ewp_args = $args + $this->get_current_view_data();
    if ($this->uses_tabbed_layout()) {
      echo '<div class="wrap ' . esc_attr($ewp_args['id']) . ' ewp-layout-wrap">' . $this->render_tabbed_layout() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the layout templates escape their own values.
      return;
    }
    echo awm_parse_template(EWP_PLUGIN_DIR . 'templates/admin-view/edit-post.php'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Extend WP template output; the templates escape their own values.
  }
}