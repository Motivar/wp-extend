<?php
/**
 * Gatekeeper for the in-process WP-CLI shim.
 *
 * This class is side-effect free and autoload-safe: referencing it declares
 * nothing. The global WP_CLI class, WP_CLI\ExitException, WP_CLI\StubRecorder
 * and WP_CLI\Utils\format_items() live in Wp_Cli_Stub.php, which is only
 * included by load(), at the start of a self-test run. This file has no
 * ABSPATH guard because a PHPUnit bootstrap includes it before WordPress.
 *
 * @package MammothWP\SelfTest
 * @since   0.1.0
 */

namespace MammothWP\SelfTest;

/**
 * Helpers for code that must know whether the shim is what defines WP_CLI.
 *
 * @since 0.1.0
 */
final class Wp_Cli_Shim
{
    /**
     * Whether the shim (not real WP-CLI) is what defines WP_CLI.
     *
     * @return bool
     *
     * @since 0.1.0
     */
    public static function is_stub()
    {
        return class_exists('WP_CLI\\StubRecorder', false) && !defined('WP_CLI');
    }

    /**
     * Declare the shim, unless a WP_CLI class already exists (real WP-CLI).
     *
     * Call it only when a self-test run starts or from a PHPUnit bootstrap.
     *
     * @return bool Whether the shim is active afterwards.
     *
     * @since 0.1.0
     * @since 2.3.2 The declarations moved to Wp_Cli_Stub.php and are included only here.
     */
    public static function load()
    {
        if (self::is_stub()) {
            return true;
        }

        if (class_exists('WP_CLI', false) || defined('WP_CLI')) {
            return false;
        }

        require_once __DIR__ . '/Wp_Cli_Stub.php';

        return self::is_stub();
    }
}
