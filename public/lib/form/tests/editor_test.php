<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace core_form;

use advanced_testcase;
use MoodleQuickForm_editor;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("{$CFG->libdir}/form/editor.php");

/**
 * Tests for the editor form element
 *
 * @package    core_form
 * @copyright  2026 Paul Holden <paulh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\MoodleQuickForm_editor::class)]
final class editor_test extends advanced_testcase {
    /**
     * Test retrieving frozen HTML
     */
    public function test_get_frozen_html(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        // Ensure "URL" filter is active.
        filter_set_global_state('urltolink', TEXTFILTER_ON);

        $element = new MoodleQuickForm_editor('description_editor', 'Description');
        $element->setValue(['text' => 'http://example.com', 'format' => FORMAT_HTML]);

        $this->assertStringContainsString(
            '<a href="http://example.com" class="_blanktarget">http://example.com</a>',
            $element->getFrozenHtml(),
        );
    }

    /**
     * Test that only a required editor is identified as required to assistive technology.
     */
    public function test_required_editor_is_identified(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());

        $form = new class ('/') extends \moodleform {
            #[\Override]
            protected function definition(): void {
                $mform = $this->_form;
                $mform->addElement('editor', 'requiredtext', 'Required text');
                $mform->addRule('requiredtext', get_string('required'), 'required');
                $mform->addElement('editor', 'optionaltext', 'Optional text');
                $mform->addElement('editor', 'frozentext', 'Frozen text');
                $mform->setDefault('frozentext', ['text' => 'Frozen content', 'format' => FORMAT_HTML]);
                $mform->hardFreeze('frozentext');
            }
        };
        $xpath = $this->get_form_xpath($form->render());

        $required = $xpath->query('//textarea[@id="id_requiredtext"]')->item(0);
        $this->assertSame('true', $required->getAttribute('aria-required'));
        // TinyMCE names a required editor by the required marker, as its iframe cannot carry aria-required.
        $this->assertSame(1, $xpath->query('//*[@id="id_requiredtext_required"]')->length);

        $optional = $xpath->query('//textarea[@id="id_optionaltext"]')->item(0);
        $this->assertFalse($optional->hasAttribute('aria-required'));

        // A frozen editor still shows its content, and no text area.
        $this->assertSame(0, $xpath->query('//textarea[@id="id_frozentext"]')->length);
        $this->assertSame(1, $xpath->query('//*[contains(text(), "Frozen content")]')->length);
    }

    /**
     * Load rendered form html for querying.
     *
     * @param string $html The rendered form
     * @return \DOMXPath
     */
    private function get_form_xpath(string $html): \DOMXPath {
        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        return new \DOMXPath($document);
    }
}
