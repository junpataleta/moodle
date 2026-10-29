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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once("{$CFG->libdir}/formslib.php");

/**
 * Tests for the group form element
 *
 * @package    core_form
 * @copyright  2026 Jun Pataleta <jun@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\MoodleQuickForm_group::class)]
final class group_test extends advanced_testcase {
    /**
     * Test that the visible label of a group is exposed to assistive technology.
     */
    public function test_visible_label_is_exposed(): void {
        global $PAGE;

        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());

        $form = new class ('/') extends \moodleform {
            #[\Override]
            protected function definition(): void {
                $mform = $this->_form;
                $mform->addGroup([
                    $mform->createElement('text', 'first', 'First'),
                    $mform->createElement('text', 'second', 'Second'),
                ], 'mygroup', 'Group label', ' ', false);
                $mform->setType('first', PARAM_TEXT);
                $mform->setType('second', PARAM_TEXT);
            }
        };

        $document = new \DOMDocument();
        $document->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);

        $labels = $xpath->query('//p[substring(@id, string-length(@id) - 5) = "_label"][normalize-space() = "Group label"]');
        $this->assertSame(1, $labels->length);
        $this->assertFalse($labels->item(0)->hasAttribute('aria-hidden'));

        // The group is still named by its legend.
        $this->assertSame(1, $xpath->query('//fieldset/legend[normalize-space() = "Group label"]')->length);
    }
}
