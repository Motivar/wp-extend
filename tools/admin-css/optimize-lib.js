/**
 * Selectors proven dead (shared by optimize.js and compare-with-ref.js).
 *
 * @package ExtendWP
 * @since 1.21.0
 */
/** Selectors (exact) of rules proven dead by audit-dead.js + a manual look for string-built class names. */
const DEAD = new Set([
  '.ewp-log-filters', '.ewp-log-filter-row', '.ewp-log-filter-row:last-child', '.ewp-log-filter-row label',
  '.ewp-log-filter-row select', '.ewp-log-filter-row input[type="date"]', '#awm_maplocation_search_box',
  '#awm-php-wrapper', '#awm-php-wrapper>div', '.awm-modal-loading', '.awm-modal-loading .spinner',
]);

module.exports = { DEAD };
