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
 * Tests for the header form element
 *
 * @package    core_form
 * @copyright  2026 Jun Pataleta <jun@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\MoodleQuickForm_header::class)]
final class header_test extends advanced_testcase {
    /**
     * Test that only a form section with a title is exposed as a heading.
     */
    public function test_only_titled_sections_are_headings(): void {
        global $PAGE;

        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());

        $form = new class ('/') extends \moodleform {
            #[\Override]
            protected function definition(): void {
                $mform = $this->_form;
                // Sections cannot be collapsed, as in the lesson page forms that have untitled sections.
                $mform->setDisableShortforms(true);
                $mform->addElement('header', 'titled', 'Section name');
                $mform->addElement('text', 'name', 'Name');
                $mform->setType('name', PARAM_TEXT);
                $mform->addElement('header', 'untitled');
                $mform->addElement('text', 'other', 'Other');
                $mform->setType('other', PARAM_TEXT);
            }
        };

        $document = new \DOMDocument();
        $document->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);

        $titled = $xpath->query('//fieldset[@id="id_titled"]//h3')->item(0);
        $this->assertNotNull($titled);
        $this->assertStringContainsString('Section name', $titled->textContent);
        $this->assertSame(0, $xpath->query('ancestor-or-self::*[@aria-hidden="true"]', $titled)->length);

        // A section without a title has no heading, rather than an empty one.
        $this->assertSame(1, $xpath->query('//fieldset[@id="id_untitled"]')->length);
        $this->assertSame(0, $xpath->query('//fieldset[@id="id_untitled"]//h3')->length);
    }

    /**
     * Test that the heading of a collapsible section contains its collapse button.
     */
    public function test_collapsible_section_heading_contains_button(): void {
        global $PAGE;

        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());

        $form = new class ('/') extends \moodleform {
            #[\Override]
            protected function definition(): void {
                $mform = $this->_form;
                $mform->addElement('header', 'first', 'Section name');
                $mform->addElement('text', 'name', 'Name');
                $mform->setType('name', PARAM_TEXT);
            }
        };

        $document = new \DOMDocument();
        $document->loadHTML($form->render(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);

        $heading = $xpath->query('//fieldset[@id="id_first"]//h3')->item(0);
        $this->assertNotNull($heading);
        $this->assertSame(0, $xpath->query('ancestor-or-self::*[@aria-hidden="true"]', $heading)->length);

        // The button names the heading, and the visible text is hidden so the name is read once.
        $button = $xpath->query('.//a[@role="button"][@aria-controls="id_firstcontainer"]', $heading)->item(0);
        $this->assertNotNull($button);
        $this->assertSame('Section name', trim($button->textContent));
        $visibletext = $xpath->query('./*[@aria-hidden="true"]', $heading)->item(0);
        $this->assertNotNull($visibletext);
        $this->assertSame('Section name', trim($visibletext->textContent));
    }
}
