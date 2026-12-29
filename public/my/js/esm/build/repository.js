import{fetchOne as a}from"@moodle/lms/core/ajax";/**
 * Dashboard web-service repository.
 *
 * @module     core_my/repository
 * @copyright  2026 Matt Porritt <matt.porritt@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const i=async(t,e=[])=>a({methodname:"core_my_get_dashboard",args:{sitedefault:t,excludeblocks:e}}),n=async t=>a({methodname:"core_block_fetch_addable_blocks",args:{pagecontextid:0,pagetype:"",pagelayout:"",subpage:"",pagehash:t}}),l=async(t,e,o=[],s="")=>a({methodname:"core_my_update_dashboard",args:{action:t,sitedefault:e,layout:o,blockname:s}});export{n as fetchAddableBlocks,i as getDashboard,l as updateDashboard};
