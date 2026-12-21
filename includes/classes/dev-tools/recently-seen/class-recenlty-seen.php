<?php
// Block direct access to the file for security.
if (!defined('ABSPATH')) {
 exit;
}

/**
 * EWP_Recently_Seen_UTIL class manages the Recently Seen functionality
 * Tracks and stores recently viewed posts/pages in user sessions
 * Provides REST API endpoints for updating recently seen items
 * Handles script registration and enqueuing for the feature
 */
class EWP_Recently_Seen_UTIL
{
  /**
   * Static property to store development settings
   * Contains configuration for the Recently Seen functionality
   * Retrieved from 'ewp_dev_settings' option in WordPress
   * 
   * @var array
   */
  private static $post_types = array();
  

 /**
  * Constructor - initializes the Recently Seen functionality
  * Sets up WordPress hooks for scripts, REST API, and session management
  */
 public function __construct()
 {
        // Initialize dev settings from WordPress options
        self::$post_types= $this->post_types();
        
        // Register scripts early in the WordPress init process
        // Add frontend scripts when appropriate
        // POST ewp/v1/recently-seen/{id} is generated from EWP\Surfaces\Resources\Recently_Seen_Resource over record().
        add_filter('ewp_surfaces_resources', [$this, 'register_resource']);
        // Initialize session handling early in the WordPress init process
        add_action('init', [$this, 'init_session'],1);
 }
 public function post_types()
 {
    
    $options= get_option('ewp_dev_settings') ?: array();
    $post_types=$options['recently_seen'] ?? array();
    return apply_filters('ewp_recently_seen_post_types_filter', $post_types);
 }
    /**
     * Initializes PHP session if not already started
     * Only runs if recently_seen settings are configured
     * Sessions are used to store user's recently viewed items
     */
    public function init_session()
    { // Check if recently_seen has values in dev settings
        if (empty(self::$post_types)) {
            return;
        }
        try {
            if (!session_id()) {
                session_start();
            }
        } catch (Exception $e) {
            error_log('Session initialization error: ' . $e->getMessage());
        }
    }

    /**
     * Expose the recorder as a REST-only kit resource.
     *
     * @param array $resources Resources keyed by name.
     *
     * @return array
     *
     * @since 1.5.0
     */
    public function register_resource(array $resources)
    {
        $resources['recently-seen'] = new \EWP\Surfaces\Resources\Recently_Seen_Resource($this);

        return $resources;
    }

    /**
     * Record a viewed post in the visitor's session.
     *
     * @param int $id Id of a published post (validated by the resource).
     *
     * @return bool|WP_Error True on success.
     *
     * @since 1.5.0 Replaces recently_seen(WP_REST_Request).
     */
    public function record($id)
    {
        try {
            $id = absint($id);
            $this->update_recently_seen($id, get_post_type($id));
            return true;
        } catch (Exception $e) {
            error_log('Recently seen processing error: ' . $e->getMessage());
            return new WP_Error('recently_seen_error', $e->getMessage(), array('status' => 500));
        }
    }

    /**
     * Updates the recently seen items in the user's session
     * Organizes items by post type and prevents duplicates
     * 
     * @param int $id The post ID to add to recently seen
     * @param string $post_type The post type of the content
     */
    public function update_recently_seen($id, $post_type)
    {
        try {
          
            // Get existing recently seen data or initialize empty array
            $recently_seen = isset($_SESSION['ewp_recently_seen']) ? $_SESSION['ewp_recently_seen'] : array();
            
            // Initialize array for this post type if it doesn't exist
            if (!isset($recently_seen[$post_type])) {
                $recently_seen[$post_type] = array();
            }
            
            // Skip if this ID is already in the recently seen list for this post type
            if (in_array($id, $recently_seen[$post_type])) {
                return;
            }
            
            // Add the ID to the recently seen list for this post type
            $recently_seen[$post_type][] = $id;
            
            // Update the session variable
            $_SESSION['ewp_recently_seen'] = $recently_seen;
        
        } catch (Exception $e) {
            error_log('Update recently seen error: ' . $e->getMessage());
        }
    }

    /**
     * Whether the recently-seen script loads: a single view of a configured post type
     * (the `condition` of the `ewp-recently-seen` asset declared in EWP\Assets\Core_Assets).
     *
     * @return bool
     */
    public static function should_load()
    {
        return !empty(self::$post_types) && is_singular() && in_array(get_post_type(), self::$post_types);
    }

    /**
     * Data passed to the script as `ewpRecentlySeen`.
     *
     * @return array `objectName` and `data` for wp_localize_script().
     */
    public static function script_data()
    {
        return array(
            'objectName' => 'ewpRecentlySeen',
            'data'       => array(
                'id'        => get_the_ID(),
                'post_type' => get_post_type(),
            ),
        );
    }

}

new EWP_Recently_Seen_UTIL();