var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Dashboard web-service repository.
 *
 * @module     core_my/repository
 * @copyright  2026 Matt Porritt <matt.porritt@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { fetchOne } from "@moodle/lms/core/ajax";
const getDashboard = /* @__PURE__ */ __name(async (siteDefault, excludeBlocks = []) => fetchOne({
  methodname: "core_my_get_dashboard",
  args: { sitedefault: siteDefault, excludeblocks: excludeBlocks }
}), "getDashboard");
const fetchAddableBlocks = /* @__PURE__ */ __name(async (pagehash) => fetchOne({
  methodname: "core_block_fetch_addable_blocks",
  args: {
    pagecontextid: 0,
    pagetype: "",
    pagelayout: "",
    subpage: "",
    pagehash
  }
}), "fetchAddableBlocks");
const updateDashboard = /* @__PURE__ */ __name(async (action, siteDefault, layout = [], blockname = "") => fetchOne({
  methodname: "core_my_update_dashboard",
  args: {
    action,
    sitedefault: siteDefault,
    layout,
    blockname
  }
}), "updateDashboard");
export {
  fetchAddableBlocks,
  getDashboard,
  updateDashboard
};
//# sourceMappingURL=repository.dev.js.map
