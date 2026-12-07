<?php
/**
 * In-process WP-CLI shim.
 *
 * Plugin CLI wrappers guard themselves with `class_exists('WP_CLI')`.
 * Outside a real `wp` process (a PHPUnit run, or the self-test dashboard
 * inside a wp-admin/REST request) that class does not exist, so the
 * wrappers either never get declared or cannot call WP_CLI::success() /
 * error(). This file defines a minimal WP_CLI that records output instead
 * of printing it and throws \WP_CLI\ExitException instead of exiting, so
 * the same command handlers can be exercised in-process and asserted.
 *
 * This file declares global symbols as a side effect of being included, so
 * nothing may include it except Wp_Cli_Shim::load(). Never autoload it and
 * never require it on an ordinary request: plugins that detect WP-CLI with
 * class_exists('WP_CLI') would otherwise treat a normal web request as WP-CLI.
 *
 * Nothing here is defined when real WP-CLI is present.
 *
 * @package MammothWP\SelfTest
 * @since   0.1.0
 */

namespace WP_CLI {

    if (!class_exists(__NAMESPACE__ . '\\ExitException', false)) {
        class ExitException extends \RuntimeException
        {
        }
    }

    if (!class_exists(__NAMESPACE__ . '\\StubRecorder', false)) {
        /**
         * Collects everything the stubbed WP_CLI would have printed.
         */
        class StubRecorder
        {
            /** @var array<int, array{command: string, callable: mixed}> */
            public static $commands = [];

            /** @var string[] */
            public static $success = [];

            /** @var string[] */
            public static $warnings = [];

            /** @var string[] */
            public static $log = [];

            /** @var array<int, mixed> */
            public static $printed = [];

            /**
             * Clear recorded output (registered commands are kept).
             *
             * @return void
             */
            public static function reset()
            {
                self::$success  = [];
                self::$warnings = [];
                self::$log      = [];
                self::$printed  = [];
            }
        }
    }
}

namespace {

    if (!class_exists('WP_CLI')) {
        /**
         * Minimal stand-in for the WP_CLI static API used by this plugin.
         */
        class WP_CLI
        {
            public static function add_command($name, $callable, $args = [])
            {
                \WP_CLI\StubRecorder::$commands[] = ['command' => $name, 'callable' => $callable];
            }

            public static function success($message)
            {
                \WP_CLI\StubRecorder::$success[] = (string) $message;
            }

            public static function warning($message)
            {
                \WP_CLI\StubRecorder::$warnings[] = (string) $message;
            }

            public static function log($message)
            {
                \WP_CLI\StubRecorder::$log[] = (string) $message;
            }

            public static function line($message = '')
            {
                \WP_CLI\StubRecorder::$log[] = (string) $message;
            }

            /**
             * The shim has no command tree.
             *
             * @return null
             */
            public static function get_root_command()
            {
                return null;
            }

            public static function print_value($value, $assoc_args = [])
            {
                \WP_CLI\StubRecorder::$printed[] = $value;
            }

            /**
             * Real WP-CLI exits the process; the shim throws so callers can
             * catch the failure.
             */
            public static function error($message)
            {
                throw new \WP_CLI\ExitException((string) $message);
            }
        }
    }
}

namespace WP_CLI\Utils {

    if (!function_exists(__NAMESPACE__ . '\\format_items')) {
        /**
         * Records the rows instead of printing a table.
         */
        function format_items($format, $items, $fields)
        {
            \WP_CLI\StubRecorder::$printed[] = ['format' => $format, 'items' => $items, 'fields' => $fields];
        }
    }
}
