<?php
if (!defined('ABSPATH')) {
  exit;
}


/**
 * setupσ the custom content id db
 */

class AWM_Add_Content_DB_Setup
{
  /*
  var ewp_data_configuration all the data related to lists table to use in save function
  */
  public static $ewp_data_configuration = array();

  /**
   * Setup instances keyed by content type id, so tables can be created outside `admin_init` (ensure_tables()).
   *
   * @var AWM_Add_Content_DB_Setup[]
   */
  private static $instances = array();

  /** Defaults of the `surfaces` registration key (see normalize_surfaces()). */
  const SURFACE_DEFAULTS = array(
    'duplicate' => true,
    'set_status' => null,
    'delete' => null,
    'generic_write' => true,
  );

  private $data_id;
  private $prefix;
  private $data_content;
  private $table_name_main;
  private $table_name_meta;
  private $table_version;
  private $content_id;
  private $meta_table_data;
  private $main_table_data;
  private $item_meta;
  private $main_columns;
  private $list;
  private $main_table_data_version = 0.1;
  /* 0.2 (1.6.2): adds the (meta_key, meta_value(191)) index used by meta_query and list search */
  private $meta_table_data_version = 0.2;
  /**
   * Register the content type: read its configuration and hook table creation, the admin list, list cells, REST routes and cache flushes.
   *
   * @param array $args { key: string raw type key, structure: array registration from `awm_register_content_db` }.
   * @return void
   */
  public function init($args)
  {
    $this->get_table_conf($args);
    add_action('admin_init', [$this, 'on_load'], 1);
    add_filter('awm_custom_lists_view_filter', [$this, 'set_custom_list'], PHP_INT_MAX);
    add_filter('ewp_column_' . $this->content_id . '_column_content_filter', [$this, 'awm_content_metas_columns'], 10, 3);
    add_action('rest_api_init', [$this, 'rest_endpoints'], 10);
    add_action('ewp_custom_content_save_action', [$this, 'clear_transients'], PHP_INT_MAX);
    add_action('ewp_custom_content_delete_action', [$this, 'clear_transients'], PHP_INT_MAX);
  }


  /** Content types whose rows configure WordPress itself (fields, post types, taxonomies, search filters, content types). */
  const CONFIG_TYPES = array('ewp_fields', 'ewp_post_types', 'ewp_taxonomies', 'ewp_search', 'ewp_content_type');

  /**
   * Clear caches after a content save or delete, once per request.
   *
   * Saving a configuration type (CONFIG_TYPES) runs the full ewp_flush_cache():
   * post types, taxonomies and capabilities may have changed. Any other type
   * only deletes the Extend WP transients (which plugins such as filox use for
   * their own caches); before 1.10.0 every save also emptied the whole object
   * cache and rebuilt the rewrite rules. The content tables' read cache is
   * invalidated by AWM_DB_Creator itself.
   *
   * @param string $content_type Content type id (first argument of both actions).
   * @return void
   * @since 1.10.0 Full flush only for configuration types (filter `ewp_content_save_full_flush`).
   */
  public function clear_transients($content_type = '')
  {
    static $done = array();
    $full = self::needs_full_flush((string) $content_type);
    if (isset($done['full']) || isset($done[$full ? 'full' : 'transients'])) {
      return;
    }
    $done[$full ? 'full' : 'transients'] = true;
    if ($full) {
      ewp_flush_cache();
      return;
    }
    awm_delete_transient_all();
  }

  /**
   * Whether saving a row of this content type needs the full cache flush.
   *
   * @param string $content_type Required. Content type id.
   * @return bool
   * @since 1.10.0
   */
  public static function needs_full_flush($content_type)
  {
    /**
     * Filter whether a content save or delete runs the full ewp_flush_cache()
     * (object cache, rewrite rules, capabilities) instead of only deleting
     * the Extend WP transients.
     *
     * @since 1.10.0
     *
     * @param bool   $full         True for Extend WP's configuration types.
     * @param string $content_type Content type id.
     */
    return (bool) apply_filters('ewp_content_save_full_flush', in_array($content_type, self::CONFIG_TYPES, true), $content_type);
  }


  /**
   * Register this content type's REST routes.
   *
   * The routes (`{prefix}/{type}`, `/{id}`, and for writable types
   * `/create/`, `/update/{id}`, `/delete/`) are declared once as a kit
   * resource (EWP\Surfaces\Resources\Content_Type_Rest_Resource) and
   * served by the same Content_Service calls as `wp ewp content` and the
   * `ewp-content/*` abilities. Runs on `rest_api_init`; test fixtures call
   * it directly for types created after that action fired.
   *
   * @return void
   */
  public function rest_endpoints()
  {
    if (!class_exists('EWP\\Surfaces\\EWP_Surfaces')) {
      return;
    }

    \EWP\Surfaces\EWP_Surfaces::instance()->register_content_type_routes($this->content_id, $this->prefix, $this->data_id);
  }

  /**
   * Permission callback for the list and single read routes.
   *
   * Anonymous access only when the content type opted in with
   * `'public_read' => true`; otherwise the type's own `capability`
   * (the same rule the wp-admin list table and the abilities use).
   *
   * @return bool
   *
   * @since 1.5.0
   */
  public function read_permission()
  {
    if (!empty($this->list['public_read'])) {
      return true;
    }

    return current_user_can($this->list['capability']);
  }

  /**
   * set the basics for tables indide the class
   */
  public function get_table_conf($args)
  {
    $this->data_content = $args['structure'];
    $this->data_id = strtolower(awm_clean_string($args['key']));
    $this->prefix = isset($this->data_content['custom_prefix']) ? $this->data_content['custom_prefix'] : 'ewp';
    $this->content_id = $this->prefix . '_' . $this->data_id;
    $this->table_name_main = $this->content_id . '_main';
    $this->table_name_meta = $this->content_id . '_data';
    $this->table_version = isset($this->data_content['version']) ? $this->data_content['version'] : 1;
    $this->table_version = $this->table_version . '.' . $this->main_table_data_version . '.' . $this->meta_table_data_version;
    $this->main_table_data = isset($this->data_content['main_table_data']) ? $this->data_content['main_table_data'] : array();
    $this->meta_table_data = isset($this->data_content['meta_table_data']) ? $this->data_content['meta_table_data'] : array();



    $this->list = array(
      'parent' => isset($this->data_content['parent']) ? $this->data_content['parent'] : '',
      'show_new' => isset($this->data_content['show_new']) ? $this->data_content['show_new'] : true,
      'show_delete' => isset($this->data_content['show_delete']) ? $this->data_content['show_delete'] : true,
      'disable_new' => isset($this->data_content['disable_new']) ? $this->data_content['disable_new'] : false,
      'list_name' => $this->data_content['list_name'],
      'status' => $this->get_statuses(),
      'db_search_key' => 'content_id',
      'title_key' => 'content_title',
      'list_name_singular' => $this->data_content['list_name_singular'],
      'columns' => $this->get_columns(),
      'table_name' => $this->table_name_main,
      'table_name_meta' => $this->table_name_meta,
      'results_per_page' => 50,
      'is_data_encrypted' => false,
      'capability' => isset($this->data_content['capability']) ? $this->data_content['capability'] : 'edit_posts',
      'metaboxes' => $this->get_metaboxes(),
      /*since 1.18.0: edit screen layout, `default` (WordPress meta boxes) or `tabs` (tabbed cards saved through REST, docs/tabbed-layout.md), and its optional tab definitions (id => { label, order })*/
      'layout' => \EWP\Layout\Tabbed_Layout::layout_of($this->data_content),
      'tabs' => isset($this->data_content['tabs']) && is_array($this->data_content['tabs']) ? $this->data_content['tabs'] : array(),
      'save_columns' => $this->main_table_columns(),
      /*whether create/update/delete REST routes and abilities are registered for this content type; read-only types (e.g. ewp_search) set this to false*/
      'writable' => isset($this->data_content['writable']) ? (bool) $this->data_content['writable'] : true,
      /*opt-in: expose the read routes (list + single) to anonymous requests; everything else uses `capability`*/
      'public_read' => !empty($this->data_content['public_read']),
      /*REST namespace and base of the type's routes (`{rest_prefix}/{rest_base}`, see rest_endpoints()); the DataViews list calls them (since 1.7.0)*/
      'rest_prefix' => $this->prefix,
      'rest_base' => $this->data_id,
      /*since 1.11.0: menu icon of a top-level list page (add_menu_page()); before it was never passed on*/
      'icon_url' => isset($this->data_content['icon_url']) ? (string) $this->data_content['icon_url'] : '',
      /*since 1.11.0: rows per page of the legacy list (was always 50)*/
      'results_per_page' => isset($this->data_content['results_per_page']) ? max(1, (int) $this->data_content['results_per_page']) : 50,
      /*since 1.11.0: true keeps the row's author: user_id is written on insert only, never on update*/
      'keep_user' => !empty($this->data_content['keep_user']),
      /*since 1.11.0: which generic actions the type allows or routes to its own code (normalize_surfaces())*/
      'surfaces' => self::normalize_surfaces(isset($this->data_content['surfaces']) ? $this->data_content['surfaces'] : array()),
    );
    self::$ewp_data_configuration[$this->content_id] = $this->list;
    self::$instances[$this->content_id] = $this;
  }

  /**
   * Normalize the `surfaces` registration key.
   *
   * - `duplicate` (bool, default true): false hides Duplicate in both admin lists and refuses it.
   * - `set_status` (callable|false|null, default null): null uses the generic save; a callable
   *   `fn(int[] $ids, string $status, string $content_type)` replaces it (return an array
   *   `{count, updated, not_found}`, true, or a WP_Error); false refuses it.
   * - `delete` (callable|false|null, default null): same for deletes, `fn(int[] $ids, string $content_type)`.
   * - `generic_write` (bool, default true): false makes Content_Service create/update refuse the
   *   type on REST, WP-CLI and abilities (the type's own admin form keeps saving).
   *
   * @param mixed $surfaces Registration value; anything that is not an array means the defaults.
   * @return array { duplicate: bool, set_status: callable|false|null, delete: callable|false|null, generic_write: bool }.
   * @since 1.11.0
   */
  public static function normalize_surfaces($surfaces)
  {
    $surfaces = is_array($surfaces) ? array_merge(self::SURFACE_DEFAULTS, $surfaces) : self::SURFACE_DEFAULTS;
    foreach (array('set_status', 'delete') as $key) {
      $route = $surfaces[$key];
      if ($route !== false && !is_callable($route)) {
        $surfaces[$key] = null;
      }
    }
    $surfaces['duplicate'] = (bool) $surfaces['duplicate'];
    $surfaces['generic_write'] = (bool) $surfaces['generic_write'];
    return array_intersect_key($surfaces, self::SURFACE_DEFAULTS);
  }

  /**
   * Create or upgrade the tables of registered content types now, outside `admin_init`
   * (WP-CLI, cron, migrations). Registers the content types first when that has not happened yet.
   * A no-op for tables whose schema version is already applied.
   *
   * @param string $content_type Optional. Content type id (e.g. `flx_booking`); empty for every registered type.
   * @return array Content type id => bool (true when both tables exist afterwards); empty for an unknown type.
   * @since 1.11.0
   */
  public static function ensure_tables($content_type = '')
  {
    if (empty(self::$instances) && class_exists('AWM_Content_DB')) {
      AWM_Content_DB::get_instance()->register_content();
    }
    $content_type = (string) $content_type;
    $instances = $content_type === '' ? self::$instances : array_intersect_key(self::$instances, array($content_type => true));
    $result = array();
    foreach ($instances as $type => $setup) {
      /* a type forgotten since (self-test cleanup unsets its configuration) must not get its tables back */
      if (!isset(self::$ewp_data_configuration[$type])) {
        continue;
      }
      $setup->on_load();
      $result[$type] = AWM_DB_Creator::check_table_exists($type . '_main') && AWM_DB_Creator::check_table_exists($type . '_data');
    }
    return $result;
  }


  /**
   * Cell content of a list column: a `_main` column value or the item's meta value, formatted for display.
   * Hooked on `ewp_column_{type}_column_content_filter`.
   *
   * @param string $content Cell HTML so far.
   * @param array  $item    Raw `_main` row.
   * @param string $column  Column key.
   * @return string Cell HTML.
   */
  public function awm_content_metas_columns($content, $item, $column)
  {
    switch ($column) {
      default:
        if (isset($this->main_columns[$column])) {
          $key = isset($this->main_columns[$column]['sql_key']) ? $this->main_columns[$column]['sql_key'] : $column;
          return  awm_display_meta_value($column, $this->main_columns[$column],  0, $item[$key]);
        }
        $content = $this->awm_content_metas_values('', $item['content_id'], $column, $this->table_name_meta);
        $content = awm_display_meta_value($column, $this->get_metabox_conf($column),  0, $content);

        break;
    }
    return $content;
  }



  /**
   * this is the function to return inside the postbox the data from the db
   * @param varchar $val the value expected 0
   * @param int $id the post id
   * @param string $original_meta the meta to recover
   * @param string $view which view we use to return the data
   */
  public function awm_content_metas_values($val, $id, $original_meta, $view)
  {
    switch ($view) {
      case $this->table_name_meta:
        if (isset($this->item_meta[$id])) {
          return isset($this->item_meta[$id][$original_meta]) ? $this->item_meta[$id][$original_meta] : false;
        }
        $primed = \EWP\Db\Content_Meta::primed($this->content_id, $id);
        if ($primed !== null) {
          return isset($primed[$original_meta]) ? $primed[$original_meta] : false;
        }
        $where_clause = array(
          "clause" => array(
            array(
              "operator" => "AND",
              "clause" => array(
                array('column' => 'content_id', 'value' => absint($id), 'compare' => '='),
              ),
            ),
          )
        );
        $results = AWM_DB_Creator::get_db_data($this->table_name_meta, array('meta_key', 'meta_value'), $where_clause);
        if (!empty($results)) {
          $final_results = array();
          foreach ($results as $result) {
            $final_results[$result['meta_key']] = \EWP\Serialization::unserialize_twice($result['meta_value']);
          }
          $this->item_meta[$id] = $final_results;
          return isset($this->item_meta[$id][$original_meta]) ? $this->item_meta[$id][$original_meta] : false;
        }
        break;
    }

    return $val;
  }


  /**
   * Columns of `{type}_main`: the defaults (content_id, title, ewp_date, modified, status, user_id, hash) merged with the type's `main_table_data.data`.
   *
   * @return array Column key => { sql, sql_key?, label?, admin_list?, sortable?, searchable?, … }.
   */
  private function main_table_columns()
  {
    if ($this->main_columns !== null) {
      return $this->main_columns;
    }
    $default_columns =
      array(
        'content_id' => array(
          'sql' => 'bigint(20) NOT NULL AUTO_INCREMENT'
        ),
        'title' => array(
          'sql' => 'longtext NOT NULL',
          'label' => __('Title', 'extend-wp'),
          'admin_list' => true,
          'sortable' => 'content_title',
          'sql_key' => 'content_title',
          'searchable' => true,
        ),
        'ewp_date' => array(
          'label' => __('Created', 'extend-wp'),
          'sql' => 'datetime NOT NULL',
          'admin_list' => true,
          'sortable' => 'created',
          'sql_key' => 'created'
        ),
        'modified' => array(
          'sql' => 'datetime NOT NULL',
        ),
        'status' => array(
          'sql' => 'LONGTEXT NOT NULL',
          'case' => 'select',
          'options' => $this->get_statuses(),
          'required' => true,
        ),
        'user_id' => array(
          'sql' => 'bigint unsigned'
      ),
      'hash' => array(
        'sql' => 'varchar(100) NOT NULL',
      ),
      );

    $extend = isset($this->main_table_data['data']) ? $this->main_table_data['data'] : array();
    $columns = array_replace_recursive($default_columns, $extend);
    $this->main_columns = $columns;
    return $columns;
  }

  /**
   * SQL definitions of columns for AWM_DB_Creator.
   *
   * @param array $columns Column key => configuration with `sql` (and optional `sql_key`).
   * @return array Stored column name => SQL definition.
   */
  private function prepare_sql_columns($columns)
  {

    $sql = array();
    foreach ($columns as $key => $value) {
      if (isset($value['sql']) && !empty($value['sql'])) {
        $sql_key = isset($value['sql_key']) ? $value['sql_key'] : $key;
        $sql[$sql_key] = $value['sql'];
      }
    }
    return $sql;
  }

  /**
   * Schema of `{type}_main` for AWM_DB_Creator.
   *
   * @return array Table definition (data, primaryKey, index, foreignKey, version).
   */
  private function main_table()
  {
    $defaults = array(
      'data' => $this->prepare_sql_columns($this->main_table_columns()),
      'primaryKey' => 'content_id',
      'index' => 'content_id',
      'foreignKey' => array(array(
        "key" => "user_id",
        "ref" => "users(ID)"
      )),
      'version' => $this->table_version,
    );

    if (empty($this->main_table_data)) {
      return $defaults;
    }

    $extend = $this->main_table_data;
    $extend['data'] = array();

    return array_replace_recursive($defaults, $extend);
  }

  /**
   * Schema of `{type}_data` for AWM_DB_Creator.
   *
   * @return array Table definition (data, primaryKey, index, foreignKey, version).
   */
  private function meta_table()
  {
    $defaults = array(
      'data' => array(
        'content_id' => 'bigint(20) NOT NULL',
        'meta_key' => 'varchar(100) NOT NULL',
        'meta_value' => 'LONGTEXT',
      ),
      'primaryKey' => 'content_id,meta_key',
      /* meta_key alone (existing tables have it); meta_key + value prefix serves
         `meta_key = … AND meta_value = …` look-ups (meta_query, exact filters) */
      'index' => array('meta_key', array('meta_key', 'meta_value(191)')),
      'foreignKey' => array(array(
        "key" => "content_id",
        "ref" => "$this->table_name_main(content_id)"
      )),
      'version' => $this->table_version,
    );
    if (empty($this->meta_table_data)) {
      return $defaults;
    }
    $extend = $this->meta_table_data;
    $extend['data'] = array();
    if (isset($this->meta_table_data['data'])) {
      foreach ($this->meta_table_data['data'] as $key => $value) {
        $extend['data'][$key] = $value['sql'];
      }
    }
    return array_replace_recursive($defaults, $extend);
  }

  /**
   * Create or upgrade both tables (runs on `admin_init`, and from ensure_tables(); a no-op unless the schema version changed).
   *
   * @return void
   */
  public function on_load()
  {
    new AWM_DB_Creator(
      /**
       * Filters the table definitions of a content type before they are created or upgraded.
       *
       * @since 1.0.0
       *
       * @param array $tables `{type}_main` and `{type}_data` => table definition (data, primaryKey, index, foreignKey, version).
       */
      apply_filters(
        'awm_content_db_setup_data_filter',
        array(
          $this->table_name_main => $this->main_table(),
          $this->table_name_meta => $this->meta_table(),
        )
      ),
      $this->data_id,
      $this->data_content
    );
  }



  /**
   * Statuses of the type.
   *
   * @return array Status key => { label }.
   */
  public function get_statuses()
  {
    $statuses = isset($this->data_content['statuses']) ? $this->data_content['statuses'] : array('public' => array('label' => __('Public', 'extend-wp')), 'private' => array('label' => __('Private', 'extend-wp')));
    return $statuses;
  }


  /**
   * Library definition of one meta field.
   *
   * @param string $meta_key Field key.
   * @return array Field definition, empty when the type has no such field.
   */
  public function get_metabox_conf($meta_key)
  {
    $metaboxes = $this->get_metaboxes();
    foreach ($metaboxes as $metaBoxKey => $metaBoxData) {
      $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);
      if (!empty($metaBoxData['library'])) {

        if (array_key_exists($meta_key, $metaBoxData['library'])) {
          return $metaBoxData['library'][$meta_key];
        }
      }
    }
    return array();
  }


  /**
   * Metaboxes of the type, each viewing `{type}_data` unless it says otherwise.
   *
   * @return array Metabox key => definition.
   */
  public function get_metaboxes()
  {
    $metaboxes = isset($this->data_content['metaboxes']) ? $this->data_content['metaboxes'] : array();
    foreach ($metaboxes as &$metabox_data) {
      if (!isset($metabox_data['view'])) {
        $metabox_data['view'] = $this->table_name_meta;
      }
    }
    return $metaboxes;
  }

  /**
   * Admin list columns: `_main` columns flagged `admin_list` merged with the type's `columns`.
   *
   * @return array Column key => configuration.
   */
  public function get_columns()
  {
    $defaults = array();
    $all_columns = $this->main_table_columns();
    foreach ($all_columns as $key => $data) {
      if (isset($data['admin_list'])) {
        //$key = isset($data['sql_key']) ? $data['sql_key'] : $key;
        $defaults[$key] = $data;
      }
    }
    if (!isset($this->data_content['columns'])) {
      return $defaults;
    }

    return array_replace_recursive($defaults, $this->data_content['columns']);
  }

  /**
   * add the custom list
   */
  public function set_custom_list($lists)
  {
    $lists[$this->content_id] = $this->list;
    return $lists;
  }
}