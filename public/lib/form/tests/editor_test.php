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
     * Test that only a required editor has a required marker that can label it.
     */
    public function test_required_editor_has_marker(): void {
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
            }
        };

        $document = new \DOMDocument();
        $document->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);

        // TinyMCE labels a required editor by its marker, as its iframe cannot carry aria-required.
        $marker = $xpath->query('//*[@id="id_requiredtext_required"]')->item(0);
        $this->assertNotNull($marker);
        $this->assertSame(1, $xpath->query('.//*[@aria-label="' . get_string('required') . '"]', $marker)->length);
        $this->assertSame(0, $xpath->query('//*[@id="id_optionaltext_required"]')->length);
    }
}
