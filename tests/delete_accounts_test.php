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

use local_inactiveusers\local\cleaner;
use local_inactiveusers\task\delete_accounts;

/**
 * Tests for deleting selected accounts in the background.
 *
 * @package    local_inactiveusers
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\task\delete_accounts::class)]
final class delete_accounts_test extends \advanced_testcase {
    public function test_queue_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $t = time() - 400 * DAYSECS;
        $users = [];
        for ($i = 0; $i < 3; $i++) {
            $users[] = (int)$this->getDataGenerator()->create_user(['lastaccess' => $t, 'timecreated' => $t])->id;
        }
        $active = (int)$this->getDataGenerator()->create_user(['lastaccess' => time()])->id;

        $this->assertSame(3, delete_accounts::queue($users));
        $this->assertSame(0, delete_accounts::queue($users)); // Already waiting: not queued twice.
        $this->assertEqualsCanonicalizing($users, array_values(delete_accounts::pending()));

        // Protected in the meantime: checked again before deletion and kept.
        cleaner::protect([$users[2]]);
        delete_accounts::queue([$active]); // Active account: never deleted.
        $this->expectOutputRegex('/2 of 3 selected accounts deleted/');
        $this->runAdhocTasks(delete_accounts::class);

        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $users[0]]));
        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $users[1]]));
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $users[2]]));
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $active]));
        $this->assertSame([], delete_accounts::pending());
    }

    public function test_chunks(): void {
        $this->resetAfterTest();
        delete_accounts::queue(range(1000, 1000 + delete_accounts::CHUNK));
        $this->assertCount(2, \core\task\manager::get_adhoc_tasks(delete_accounts::class));
    }
}
