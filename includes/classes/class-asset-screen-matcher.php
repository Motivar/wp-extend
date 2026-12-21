<?php
/**
 * Matches the admin screen against the `screens` key of a Dynamic Asset Loader asset.
 *
 * @package ExtendWP
 * @since 1.20.0
 */

namespace EWP\DynamicAssets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Pure matcher: no WordPress state, so it is unit-testable with plain arrays.
 */
class Asset_Screen_Matcher
{
    /**
     * Whether any of the screen identifiers matches any of the asset's patterns.
     *
     * A pattern is an exact screen id, base or hook suffix (`post`, `edit-tags`, `post.php`) or a `*`
     * wildcard (`*_page_*`, `toplevel_page_*`). An empty pattern list means every screen.
     *
     * @since 1.20.0
     *
     * @param string[] $patterns   Patterns from the asset's `screens` key.
     * @param string[] $candidates Identifiers of the current screen (id, base, hook suffix).
     * @return bool True when the asset applies to the screen.
     */
    public static function matches(array $patterns, array $candidates)
    {
        if (empty($patterns)) {
            return true;
        }
        foreach ($patterns as $pattern) {
            foreach ($candidates as $candidate) {
                if (self::pattern_matches((string) $pattern, (string) $candidate)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Match one pattern with one identifier.
     *
     * @since 1.20.0
     *
     * @param string $pattern   Exact value or wildcard pattern.
     * @param string $candidate Screen identifier.
     * @return bool
     */
    public static function pattern_matches($pattern, $candidate)
    {
        if ($pattern === $candidate) {
            return true;
        }
        if (strpos($pattern, '*') === false) {
            return false;
        }
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
        return (bool) preg_match($regex, $candidate);
    }
}
