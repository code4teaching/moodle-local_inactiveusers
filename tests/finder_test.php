<?php
// This file is part of Moodle - https://moodle.org/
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

namespace local_inactiveusers;

use advanced_testcase;

/**
 * Tests for the finder and the cleanup task.
 *
 * @package    local_inactiveusers
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\local\finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\task\cleanup::class)]
final class finder_test extends advanced_testcase {
    /**
     * Old, new and never used accounts.
     *
     * @return array
     */
    private function users(): array {
        $gen = $this->getDataGenerator();
        $old = time() - 400 * DAYSECS;
        return [
            'inactive' => $gen->create_user(['lastaccess' => $old, 'timecreated' => $old - DAYSECS]),
            'neverold' => $gen->create_user(['lastaccess' => 0, 'timecreated' => $old]),
            'nevernew' => $gen->create_user(['lastaccess' => 0, 'timecreated' => time() - 10 * DAYSECS]),
            'active' => $gen->create_user(['lastaccess' => time() - DAYSECS, 'timecreated' => $old]),
        ];
    }

    public function test_candidates(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $u = $this->users();
        $admin = get_admin();
        $DB->set_field('user', 'lastaccess', 1, ['id' => $admin->id]);

        $ids = array_keys(\local_inactiveusers\local\finder::candidates());
        $this->assertContains((int)$u['inactive']->id, $ids);
        $this->assertContains((int)$u['neverold']->id, $ids);
        $this->assertNotContains((int)$u['nevernew']->id, $ids);
        $this->assertNotContains((int)$u['active']->id, $ids);
        $this->assertNotContains((int)$admin->id, $ids);
        $this->assertNotContains((int)$CFG->siteguest, $ids);
        $this->assertSame(count($ids), \local_inactiveusers\local\finder::count());
    }

    public function test_task_off_deletes_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $u = $this->users();
        (new \local_inactiveusers\task\cleanup())->execute();
        $this->expectOutputRegex('/switched off/');
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $u['inactive']->id]));
    }

    public function test_task_on_deletes_inactive(): void {
        global $DB;
        $this->resetAfterTest();
        $u = $this->users();
        set_config('enabled', 1, 'local_inactiveusers');
        set_config('maxperrun', 1, 'local_inactiveusers');
        $this->expectOutputRegex('/1 accounts deleted/');
        (new \local_inactiveusers\task\cleanup())->execute();
        $deleted = $DB->count_records_select('user', 'deleted = 1 AND id IN (?, ?)', [$u['inactive']->id, $u['neverold']->id]);
        $this->assertEquals(1, $deleted); // Limit per run.
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $u['active']->id]));
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $u['nevernew']->id]));
    }
}
