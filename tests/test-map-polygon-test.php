<?php
/**
 * Polygon mode of the map field: GeoJSON sanitizer, save guard, render and other areas.
 */

use EWP\Fields\Field_Context;
use EWP\Fields\Map_Polygon;
use EWP\Fields\Save\Meta_Saver;
use EWP\Fields\Template_Loader;
use EWP\Fields\Types\Map_Field;

class Test_Map_Polygon extends WP_UnitTestCase
{
    /**
     * A valid square as a GeoJSON Polygon string.
     *
     * @return string
     */
    private function square()
    {
        return wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array(1, 0), array(1, 1), array(0, 1), array(0, 0)))));
    }

    /**
     * Valid Polygon and MultiPolygon survive.
     *
     * @return void
     */
    public function test_valid_shapes_are_kept()
    {
        $this->assertSame(json_decode($this->square(), true), json_decode(Map_Polygon::sanitize($this->square()), true));
        $multi = wp_json_encode(array('type' => 'MultiPolygon', 'coordinates' => array(json_decode($this->square(), true)['coordinates'], json_decode($this->square(), true)['coordinates'])));
        $this->assertSame('MultiPolygon', json_decode(Map_Polygon::sanitize($multi), true)['type']);
    }

    /**
     * Anything that is not a clean polygon is rejected.
     *
     * @return void
     */
    public function test_invalid_input_is_rejected()
    {
        $cases = array(
            'empty'         => '',
            'not json'      => '{nope',
            'array scalar'  => '[1,2]',
            'point'         => wp_json_encode(array('type' => 'Point', 'coordinates' => array(1, 2))),
            'lat range'     => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array(1, 91), array(1, 1), array(0, 0))))),
            'lng range'     => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array(-181, 1), array(1, 1), array(0, 0))))),
            'text number'   => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array('x', 1), array(1, 1), array(0, 0))))),
            'unclosed'      => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array(1, 0), array(1, 1), array(0, 1))))),
            'too short'     => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0), array(1, 0), array(0, 0))))),
            'empty multi'   => wp_json_encode(array('type' => 'MultiPolygon', 'coordinates' => array())),
            'extra z value' => wp_json_encode(array('type' => 'Polygon', 'coordinates' => array(array(array(0, 0, 5), array(1, 0, 5), array(1, 1, 5), array(0, 0, 5))))),
            'script'        => '<script>alert(1)</script>',
        );
        foreach ($cases as $name => $raw) {
            $this->assertSame('', Map_Polygon::sanitize($raw), $name);
        }
    }

    /**
     * More than 500 vertices are rejected, exactly 500 are fine.
     *
     * @return void
     */
    public function test_vertex_limit()
    {
        $build = function ($count) {
            $ring = array();
            for ($i = 0; $i < $count - 1; $i++) {
                $ring[] = array(($i % 100) / 10, intdiv($i, 100) / 10 + ($i % 7) / 100);
            }
            $ring[] = $ring[0];
            return wp_json_encode(array('type' => 'Polygon', 'coordinates' => array($ring)));
        };
        $this->assertNotSame('', Map_Polygon::sanitize($build(Map_Polygon::MAX_VERTICES)));
        $this->assertSame('', Map_Polygon::sanitize($build(Map_Polygon::MAX_VERTICES + 1)));
    }

    /**
     * Slashed posted JSON is still understood.
     *
     * @return void
     */
    public function test_slashed_input()
    {
        $this->assertNotSame('', Map_Polygon::sanitize(wp_slash($this->square())));
    }

    /**
     * Only map-shaped values are touched; invalid polygons are dropped, the marker data stays.
     *
     * @return void
     */
    public function test_sanitize_map_value()
    {
        $value = Map_Polygon::sanitize_map_value(array('lat' => '1', 'lng' => '2', 'address' => 'A', 'polygon' => 'junk'));
        $this->assertSame(array('lat' => '1', 'lng' => '2', 'address' => 'A'), $value);
        $other = array('polygon' => 'junk', 'title' => 'x');
        $this->assertSame($other, Map_Polygon::sanitize_map_value($other));
        $this->assertSame('plain', Map_Polygon::sanitize_map_value('plain'));
    }

    /**
     * The meta saver cleans the polygon before it is written.
     *
     * @return void
     */
    public function test_meta_saver_sanitizes_polygon()
    {
        $post = self::factory()->post->create();
        (new Meta_Saver())->update_vars(array('area'), array('area' => array('lat' => '1', 'lng' => '2', 'polygon' => '<b>x</b>')), $post, 'post');
        $this->assertArrayNotHasKey('polygon', get_post_meta($post, 'area', true));
        (new Meta_Saver())->update_vars(array('area'), array('area' => array('lat' => '1', 'lng' => '2', 'polygon' => $this->square())), $post, 'post');
        $this->assertSame(json_decode($this->square(), true), json_decode(get_post_meta($post, 'area', true)['polygon'], true));
    }

    /**
     * Marker mode renders as before; polygon mode adds the toolbar, hidden input and others.
     *
     * @return void
     */
    public function test_render_modes()
    {
        $post  = self::factory()->post->create(array('post_type' => 'post'));
        $other = self::factory()->post->create(array('post_type' => 'post'));
        update_post_meta($other, 'area', array('polygon' => $this->square()));
        $make  = function (array $field) use ($post) {
            return new Field_Context('area', 'area', array('lat' => '1', 'lng' => '2', 'polygon' => $this->square()), $field, array(), '', false, 'post', $post);
        };
        $marker = (new Map_Field(new Template_Loader()))->render($make(array()))->html();
        $this->assertStringNotContainsString('ewp-map-toolbar', $marker);
        $this->assertStringNotContainsString('area[polygon]', $marker);

        $html = (new Map_Field(new Template_Loader()))->render($make(array('map_mode' => 'polygon', 'show_others' => 'post')))->html();
        $this->assertStringContainsString('data-ewp-map-mode="polygon"', $html);
        $this->assertStringContainsString('data-ewp-map-action="finish"', $html);
        $this->assertStringContainsString('name="area[polygon]"', $html);
        $this->assertStringContainsString('data-ewp-map-others="[', $html);
    }

    /**
     * `others()` skips the current post, invalid values and unknown post types.
     *
     * @return void
     */
    public function test_others()
    {
        $a = self::factory()->post->create();
        $b = self::factory()->post->create();
        $c = self::factory()->post->create();
        update_post_meta($a, 'area', array('polygon' => $this->square()));
        update_post_meta($b, 'area', array('polygon' => $this->square()));
        update_post_meta($c, 'area', array('polygon' => 'junk'));
        $this->assertCount(1, Map_Polygon::others('post', 'area', $a));
        $this->assertSame(array(), Map_Polygon::others('nope', 'area', $a));
    }
}
