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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace core_my\local;

use core_external\external_api;
use core_my\external\get_dashboard;

/**
 * Tests for the cheap, layout-only dashboard read used to shape the loading placeholder.
 *
 * @package    core_my
 * @category   test
 * @copyright  2026 Matt Porritt <matt.porritt@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(dashboard::class)]
final class dashboard_test extends \advanced_testcase {
    /**
     * Only the dashboard itself (a user's own, or the site default) is recognised as the grid:
     * pages sharing its page layout (the messaging page) or page type (My courses) are not.
     */
    public function test_is_dashboard_page(): void {
        global $CFG;

        $this->resetAfterTest();
        require_once($CFG->dirroot . '/my/lib.php');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $own = my_copy_page($user->id, MY_PAGE_PRIVATE);
        $page = new \moodle_page();
        $page->set_context(\context_user::instance($user->id));
        $page->set_pagelayout('mydashboard');
        $page->set_pagetype('my-index');
        $page->set_subpage($own->id);
        $this->assertTrue(dashboard::is_dashboard_page($page), 'The user\'s own dashboard is the grid.');

        $sitedefault = my_get_page(null, MY_PAGE_PRIVATE);
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('mydashboard');
        $page->set_pagetype('my-index');
        $page->set_subpage($sitedefault->id);
        $this->assertTrue(dashboard::is_dashboard_page($page), 'The site default dashboard is the grid.');

        $courses = my_get_page(null, MY_PAGE_PUBLIC, MY_PAGE_COURSES);
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('mycourses');
        $page->set_pagetype('my-index');
        $page->set_subpage($courses->id);
        $this->assertFalse(dashboard::is_dashboard_page($page), 'My courses shares the page type but is not the grid.');

        $page = new \moodle_page();
        $page->set_context(\context_user::instance($user->id));
        $page->set_pagelayout('mydashboard');
        $page->set_pagetype('message-index');
        $this->assertFalse(dashboard::is_dashboard_page($page), 'Messaging shares the page layout but is not the grid.');

        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_pagetype('my-index');
        $this->assertFalse(dashboard::is_dashboard_page($page), 'Without a subpage there is no dashboard to identify.');
    }

    /**
     * Both dashboard pages render the same mount point contract for core/react_autoinit, differing
     * only in the siteDefault prop, and both require the AMD loader the blocks' collected
     * JavaScript may need.
     */
    public function test_render_mount_point(): void {
        global $PAGE;

        $this->resetAfterTest();
        $this->setAdminUser();

        $PAGE = new \moodle_page();
        $own = dashboard::render_mount_point(false);
        $this->assertStringContainsString('data-react-component="@moodle/lms/core_my/index"', $own);
        $this->assertStringContainsString('core-my-dashboard-loading', $own);
        $this->assertMatchesRegularExpression('/data-react-props="[^"]*siteDefault&quot;:false/', $own);
        $this->assertStringContainsString('core/first', $PAGE->requires->get_end_code());

        $PAGE = new \moodle_page();
        $sitedefault = dashboard::render_mount_point(true);
        $this->assertMatchesRegularExpression('/data-react-props="[^"]*siteDefault&quot;:true/', $sitedefault);
    }

    /**
     * Once a dashboard's grid has been saved, its shape can be read back cheaply, without
     * instantiating or rendering any block, and matches the layout the full read returns.
     */
    public function test_get_skeleton_layout_matches_a_saved_grid(): void {
        global $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $USER->editing = 1;

        $result = get_dashboard::execute(false);
        $result = external_api::clean_returnvalue(get_dashboard::execute_returns(), $result);
        $PAGE = new \moodle_page();
        dashboard::save(false, $result['layout']);

        $PAGE = new \moodle_page();
        $skeleton = dashboard::get_skeleton_layout(false);

        $expected = $result['layout'];
        usort($expected, static fn(array $left, array $right): int =>
            [$left['row'], $left['column'], $left['id']] <=> [$right['row'], $right['column'], $right['id']]);
        $this->assertSame($expected, $skeleton);
    }

    /**
     * A user who is shown the site default page itself, because the site forces the default
     * dashboard on everyone (forcedefaultmymoodle), sees the arrangement the administrator gave
     * it: the page is read from the user's own context, and the positions saved against the
     * system context stand in for the ones that user never has.
     */
    public function test_forced_default_uses_the_site_default_arrangement(): void {
        global $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $USER->editing = 1;

        // Give the site default an arrangement that no derived default would ever produce.
        $sitedefault = external_api::clean_returnvalue(get_dashboard::execute_returns(), get_dashboard::execute(true));
        $arranged = [];
        foreach (array_values($sitedefault['layout']) as $index => $item) {
            $arranged[] = ['id' => $item['id'], 'column' => 4, 'row' => $index * 2, 'columns' => 2, 'rows' => 2];
        }
        $this->assertNotEmpty($arranged);
        $PAGE = new \moodle_page();
        dashboard::save(true, $arranged);

        set_config('forcedefaultmymoodle', 1);
        $this->setUser($this->getDataGenerator()->create_user());

        $PAGE = new \moodle_page();
        $result = external_api::clean_returnvalue(get_dashboard::execute_returns(), get_dashboard::execute(false));
        $this->assertSame($arranged, $result['layout']);

        $PAGE = new \moodle_page();
        $this->assertSame($arranged, dashboard::get_skeleton_layout(false));
    }

    /**
     * The loading placeholder holds a tile for exactly the blocks the dashboard goes on to show:
     * not for a block the theme does not load (navigation, required by other themes), and not
     * for a hidden block while the user is not editing.
     */
    public function test_get_skeleton_layout_leaves_out_blocks_that_are_not_shown(): void {
        global $DB, $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $USER->editing = 1;

        $sitedefault = external_api::clean_returnvalue(get_dashboard::execute_returns(), get_dashboard::execute(true));
        $this->assertGreaterThan(1, count($sitedefault['layout']));
        $PAGE = new \moodle_page();
        dashboard::save(true, $sitedefault['layout']);

        $systemcontext = \context_system::instance();
        $subpage = (string) $DB->get_field('my_pages', 'id', ['userid' => null, 'name' => '__default', 'private' => 1]);
        // A hidden block on the site default.
        $hiddenid = $sitedefault['layout'][0]['id'];
        $DB->set_field('block_positions', 'visible', 0, ['blockinstanceid' => $hiddenid, 'contextid' => $systemcontext->id]);
        // A block only other themes load, holding a position all the same.
        $navigationid = $DB->insert_record('block_instances', (object) [
            'blockname' => 'navigation',
            'parentcontextid' => $systemcontext->id,
            'showinsubcontexts' => 1,
            'requiredbytheme' => 1,
            'pagetypepattern' => '*',
            'subpagepattern' => null,
            'defaultregion' => 'side-pre',
            'defaultweight' => 0,
            'configdata' => '',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $DB->insert_record('block_positions', (object) [
            'blockinstanceid' => $navigationid,
            'contextid' => $systemcontext->id,
            'pagetype' => 'my-index',
            'subpage' => $subpage,
            'visible' => 1,
            'region' => 'side-pre',
            'weight' => 0,
            'gridcolumn' => 5,
            'gridrow' => 40,
            'gridcolumns' => 1,
            'gridrows' => 3,
        ]);

        set_config('forcedefaultmymoodle', 1);
        $this->setUser($this->getDataGenerator()->create_user());

        $PAGE = new \moodle_page();
        $result = external_api::clean_returnvalue(get_dashboard::execute_returns(), get_dashboard::execute(false));
        $shown = array_column($result['layout'], 'id');
        $this->assertNotContains($hiddenid, $shown);
        $this->assertNotContains($navigationid, $shown);

        $PAGE = new \moodle_page();
        $skeleton = array_column(dashboard::get_skeleton_layout(false), 'id');
        sort($shown);
        sort($skeleton);
        $this->assertSame($shown, $skeleton);
    }

    /**
     * Before any grid position has ever been saved, the shape isn't cheaply knowable (deriving
     * it would mean the same block instantiation and content rendering this exists to avoid), so
     * the caller is told to fall back to a generic placeholder instead of guessing.
     */
    public function test_get_skeleton_layout_is_empty_without_a_saved_grid(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertSame([], dashboard::get_skeleton_layout(false));
    }

    /**
     * A block whose position predates the grid (for example a pre-migration row a backfill
     * missed) has no grid columns saved: the persisted grid is incomplete, so the real shape
     * still isn't cheaply knowable and the result stays empty rather than silently omitting
     * that block from the placeholder.
     */
    public function test_get_skeleton_layout_is_empty_when_a_block_is_missing_its_position(): void {
        global $DB, $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $USER->editing = 1;

        $result = get_dashboard::execute(false);
        $result = external_api::clean_returnvalue(get_dashboard::execute_returns(), $result);
        $PAGE = new \moodle_page();
        dashboard::save(false, $result['layout']);

        $DB->set_field(
            'block_positions',
            'gridcolumn',
            null,
            ['blockinstanceid' => $result['layout'][0]['id']],
        );

        $PAGE = new \moodle_page();
        $this->assertSame([], dashboard::get_skeleton_layout(false));
    }

    /**
     * A block with no saved grid position is given a default one clear of every saved position,
     * wherever it comes in the page's block order: the layout handed to the client never
     * overlaps, so it is always one that could be saved back.
     */
    public function test_get_layout_keeps_defaults_clear_of_saved_positions(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \context_system::instance();
        $page = $DB->get_record('my_pages', ['userid' => null, 'name' => '__default', 'private' => 1], '*', MUST_EXIST);
        $criteria = [
            'parentcontextid' => $context->id,
            'pagetypepattern' => 'my-index',
            'subpagepattern' => (string) $page->id,
            'defaultregion' => 'content',
        ];
        $unsaved = $this->getDataGenerator()->create_block('html', $criteria);
        $saved = $this->getDataGenerator()->create_block('online_users', $criteria);
        $DB->insert_record('block_positions', (object) [
            'blockinstanceid' => $saved->id,
            'contextid' => $context->id,
            'pagetype' => 'my-index',
            'subpage' => (string) $page->id,
            'visible' => 1,
            'region' => 'content',
            'weight' => 0,
            'gridcolumn' => 1,
            'gridrow' => 0,
            'gridcolumns' => 3,
            'gridrows' => 5,
        ]);
        $instance = static fn(): \stdClass => (object) [
            'instance' => (object) ['region' => 'content', 'defaultregion' => 'content'],
        ];

        // The block without a position comes first in the page's order.
        $layout = dashboard::get_layout((int) $page->id, (int) $context->id, [
            $unsaved->id => $instance(),
            $saved->id => $instance(),
        ]);

        $byid = array_column($layout, null, 'id');
        $this->assertSame(['id' => (int) $saved->id, 'column' => 1, 'row' => 0, 'columns' => 3, 'rows' => 5], $byid[$saved->id]);
        $this->assertSame(1, $byid[$unsaved->id]['column']);
        $this->assertSame(5, $byid[$unsaved->id]['row']);
        $this->assertSame(dashboard::DEFAULT_ROWS, $byid[$unsaved->id]['rows']);
    }

    /**
     * When a real layout is knowable, the server-rendered placeholder (the very first thing the
     * browser paints, before React has run) is positioned to match it, instead of falling back
     * to the generic grid.
     */
    public function test_loading_placeholder_is_positioned_from_a_given_layout(): void {
        $placeholder = dashboard::get_loading_placeholder([
            ['id' => 1, 'column' => 1, 'row' => 0, 'columns' => 3, 'rows' => 4],
            ['id' => 2, 'column' => 4, 'row' => 0, 'columns' => 1, 'rows' => 4],
        ]);

        $this->assertStringContainsString('core-my-dashboard-loading__grid--positioned', $placeholder);
        $this->assertSame(2, substr_count($placeholder, 'core-my-dashboard-loading__tile--positioned'));
        // Six columns: as stored. Four: the empty margin column shifted away. Two and one: stacked,
        // the wide block clamped to the width available. The stylesheet picks the set that matches
        // the grid's width, so the first paint has the shape the client will measure its way to.
        $this->assertStringContainsString('--core-my-column-6: 2 / span 3; --core-my-row-6: 1 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-6: 5 / span 1; --core-my-row-6: 1 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-4: 1 / span 3; --core-my-row-4: 1 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-4: 4 / span 1; --core-my-row-4: 1 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-2: 1 / span 2; --core-my-row-2: 1 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-2: 1 / span 1; --core-my-row-2: 5 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-column-1: 1 / span 1; --core-my-row-1: 5 / span 4;', $placeholder);
        $this->assertStringContainsString('--core-my-rows-6: 4;', $placeholder);
        $this->assertStringContainsString('--core-my-rows-1: 8;', $placeholder);
        $this->assertStringContainsString('--core-my-row-height: 96px;', $placeholder);
        $this->assertStringNotContainsString('grid-template-columns', $placeholder);
    }

    /**
     * The server packs a canonical layout at a narrower column count exactly as the client does
     * (packLayout() in js/esm/src/layout.ts, pinned by the Jest suite with the same cases): a
     * layout that fits once its empty left margin is removed is shifted whole, and one that does
     * not is reflowed in reading order with spans clamped to the columns available.
     */
    public function test_pack_layout_matches_the_client(): void {
        $margin = [
            ['id' => 1, 'column' => 1, 'row' => 0, 'columns' => 3, 'rows' => 4],
            ['id' => 2, 'column' => 4, 'row' => 0, 'columns' => 1, 'rows' => 4],
            ['id' => 3, 'column' => 1, 'row' => 4, 'columns' => 3, 'rows' => 2],
        ];
        $this->assertSame($margin, dashboard::pack_layout($margin, 6), 'The canonical width is returned as is.');

        $four = dashboard::pack_layout($margin, 4);
        $this->assertSame([[1, 0, 0, 3], [2, 3, 0, 1], [3, 0, 4, 3]], array_map(
            static fn(array $item): array => [$item['id'], $item['column'], $item['row'], $item['columns']],
            $four,
        ), 'At four columns the margin column is shifted away and nothing else moves.');

        $two = dashboard::pack_layout($margin, 2);
        $this->assertSame([[1, 0, 0, 2], [2, 0, 4, 1], [3, 0, 8, 2]], array_map(
            static fn(array $item): array => [$item['id'], $item['column'], $item['row'], $item['columns']],
            $two,
        ), 'At two columns the layout no longer fits: blocks reflow in reading order, spans clamped.');

        $full = [
            ['id' => 1, 'column' => 0, 'row' => 0, 'columns' => 3, 'rows' => 2],
            ['id' => 2, 'column' => 3, 'row' => 0, 'columns' => 3, 'rows' => 2],
        ];
        $this->assertSame([[1, 0, 0, 1], [2, 0, 2, 1]], array_map(
            static fn(array $item): array => [$item['id'], $item['column'], $item['row'], $item['columns']],
            dashboard::pack_layout($full, 1),
        ), 'At one column everything is a stack in reading order.');
        $this->assertSame([], dashboard::pack_layout([], 1));
    }

    /**
     * Without a knowable layout, the placeholder falls back to the generic grid exactly as
     * before.
     */
    public function test_loading_placeholder_is_generic_without_a_layout(): void {
        $placeholder = dashboard::get_loading_placeholder();

        $this->assertStringContainsString('core-my-dashboard-loading', $placeholder);
        $this->assertStringNotContainsString('core-my-dashboard-loading__grid--positioned', $placeholder);
        $this->assertSame(6, substr_count($placeholder, 'core-my-dashboard-loading__tile'));
    }

    /**
     * In edit mode the mount point also carries the page's edited-page hash, which a block type's
     * own add form (opened from the standard "Add a block" modal, see js/esm/src/addBlockModal.ts)
     * needs to find this page again - exactly what core/add_block_button receives elsewhere.
     */
    public function test_render_mount_point_carries_the_edited_page_hash_when_editing(): void {
        global $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();

        $PAGE = new \moodle_page();
        $this->assertStringContainsString('pagehash&quot;:null', dashboard::render_mount_point(false));

        $USER->editing = 1;
        $PAGE = new \moodle_page();
        dashboard::initialise_page(false);
        $hash = $PAGE->get_edited_page_hash();
        $this->assertNotEmpty($hash);
        $this->assertStringContainsString("pagehash&quot;:&quot;{$hash}&quot;", dashboard::render_mount_point(false));

        // The hash leads back to an editable dashboard page: block_edit_form adds to it.
        $retrieved = \moodle_page::retrieve_edited_page($hash, MUST_EXIST);
        $this->assertSame('my-index', $retrieved->pagetype);
        $this->assertTrue($retrieved->user_can_edit_blocks());
    }

    /**
     * The theme's own "Add a block" button (core/add_block_button, driven by core_block/add_modal
     * and a page reload) is not rendered on the grid pages: the grid renders that control itself
     * and opens the same modal, so that the chosen block can be placed without a reload. Every
     * other page keeps it, including the messaging page which shares the dashboard's page layout.
     */
    public function test_theme_add_block_button_is_not_rendered_on_the_grid(): void {
        global $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $USER->editing = 1;

        $PAGE = new \moodle_page();
        dashboard::initialise_page(false);
        $this->assertTrue($PAGE->user_can_edit_blocks(), 'The grid does not lock its blocks.');
        $this->assertSame('', $PAGE->get_renderer('core')->addblockbutton('content'));

        $PAGE = new \moodle_page();
        dashboard::initialise_page(true);
        $this->assertSame('', $PAGE->get_renderer('core')->addblockbutton('content'));

        $PAGE = new \moodle_page();
        $PAGE->set_context(\context_user::instance($USER->id));
        $PAGE->set_url('/message/index.php');
        $PAGE->set_pagelayout('mydashboard');
        $PAGE->set_pagetype('message-index');
        $PAGE->blocks->add_region('content');
        $this->assertStringContainsString('data-key="addblock"', $PAGE->get_renderer('core')->addblockbutton('content'));
    }

    /**
     * The grid renders no block regions, so the region drag and drop must not start on it: it fails on the
     * missing region and leaves every later YUI module load on the page waiting, the file picker included.
     */
    public function test_block_region_drag_and_drop_is_not_started_on_the_grid(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/my/lib.php');

        $this->resetAfterTest();
        $this->setAdminUser();
        $dashboard = my_get_page((int) $GLOBALS['USER']->id);

        $endcode = function (string $pagetype, string $subpage): string {
            global $PAGE;
            $page = new \moodle_page();
            $page->set_context(\context_user::instance($GLOBALS['USER']->id));
            $page->set_url(new \moodle_url('/my/index.php'));
            $page->set_pagetype($pagetype);
            $page->set_subpage($subpage);
            $page->blocks->add_region('content');
            $GLOBALS['USER']->editing = 1;
            $PAGE = $page;
            $page->requires->get_head_code($page, $page->get_renderer('core'));
            return $page->requires->get_end_code();
        };

        $this->assertStringNotContainsString('init_dragdrop', $endcode('my-index', (string) $dashboard->id));
        $this->assertStringContainsString('init_dragdrop', $endcode('course-view-topics', ''));
    }
}
