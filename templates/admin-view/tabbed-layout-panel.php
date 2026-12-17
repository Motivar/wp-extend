<?php
/**
 * One tab of the tabbed edit layout: the main column and the optional side column of cards.
 *
 * @var array $variables {
 *     @type array $tab  `main` and `side` boxes of the tab.
 *     @type bool  $rest Whether sections save through REST.
 * }
 *
 * @since 1.18.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$tab = $variables['tab'];
?>
<div class="ewp-columns<?php echo empty($tab['side']) ? ' ewp-columns--single' : ''; ?>"><div class="ewp-columns__main"><?php
foreach ($tab['main'] as $id => $box) :
    echo \EWP\Layout\Tabbed_Layout::render_card($id, $box, $variables['rest']); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card template.
endforeach;
?></div><?php
if (!empty($tab['side'])) :
?><div class="ewp-columns__side"><?php
    foreach ($tab['side'] as $id => $box) :
        echo \EWP\Layout\Tabbed_Layout::render_card($id, $box, $variables['rest']); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card template.
    endforeach;
?></div><?php
endif;
?></div><?php
