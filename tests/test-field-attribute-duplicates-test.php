<?php
/**
 * Field templates print every HTML attribute once: the field's `attributes`
 * array wins over the template default (textarea rows, input type, class).
 */

class Test_Field_Attribute_Duplicates extends WP_UnitTestCase
{
    /**
     * Render one field through awm_show_content().
     *
     * @param array $field Field definition.
     * @return string HTML.
     */
    private function html(array $field)
    {
        return awm_show_content(array('dup_field' => $field), 0, 'option');
    }

    /**
     * Count occurrences of an attribute name inside the first tag of a given element.
     *
     * @param string $html    Markup.
     * @param string $element Element name.
     * @param string $attr    Attribute name.
     * @return int
     */
    private function count_attr($html, $element, $attr)
    {
        preg_match('/<' . $element . '\b[^>]*>/s', $html, $m);
        return preg_match_all('/\s' . preg_quote($attr, '/') . '=/', isset($m[0]) ? $m[0] : '');
    }

    /**
     * Textarea keeps the default rows="5" when attributes set no rows.
     *
     * @return void
     */
    public function test_textarea_default_rows()
    {
        $html = $this->html(array('case' => 'textarea', 'label' => 'T'));
        $this->assertSame(1, $this->count_attr($html, 'textarea', 'rows'));
        $this->assertStringContainsString('rows="5"', $html);
    }

    /**
     * Textarea prints only the attribute rows when set.
     *
     * @return void
     */
    public function test_textarea_attribute_rows_wins()
    {
        $html = $this->html(array('case' => 'textarea', 'label' => 'T', 'attributes' => array('rows' => 3, 'cols' => 40)));
        $this->assertSame(1, $this->count_attr($html, 'textarea', 'rows'));
        $this->assertStringContainsString('rows="3"', $html);
        $this->assertStringNotContainsString('rows="5"', $html);
        $this->assertStringContainsString('cols="40"', $html);
    }

    /**
     * Input prints one type and one class; the attribute type wins and classes merge.
     *
     * @return void
     */
    public function test_input_type_and_class_printed_once()
    {
        $html = $this->html(array('case' => 'input', 'type' => 'text', 'label' => 'I', 'attributes' => array('type' => 'email', 'class' => 'my-extra')));
        $this->assertSame(1, $this->count_attr($html, 'input', 'type'));
        $this->assertSame(1, $this->count_attr($html, 'input', 'class'));
        $this->assertStringContainsString('type="email"', $html);
        $this->assertStringContainsString('my-extra', $html);
    }

    /**
     * Select prints one class attribute.
     *
     * @return void
     */
    public function test_select_class_printed_once()
    {
        $html = $this->html(array('case' => 'select', 'label' => 'S', 'options' => array('a' => array('label' => 'A')), 'attributes' => array('class' => 'my-extra')));
        $this->assertSame(1, $this->count_attr($html, 'select', 'class'));
        $this->assertStringContainsString('my-extra', $html);
    }
}
