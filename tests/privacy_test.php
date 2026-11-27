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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use local_inactiveusers\local\cleaner;
use local_inactiveusers\privacy\provider;

/**
 * Tests for the privacy provider and the cleanup when an account is deleted.
 *
 * @package    local_inactiveusers
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\observer::class)]
final class privacy_test extends provider_testcase {
    /**
     * A protected account with a warning, protected by an administrator.
     *
     * @return \stdClass
     */
    private function protected_and_warned(): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        cleaner::protect([$user->id]);
        $DB->insert_record('local_inactiveusers_notice', (object)[
            'userid' => $user->id, 'stage' => 1, 'timesent' => time(), 'timedelete' => time() + DAYSECS,
        ]);
        return $user;
    }

    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->protected_and_warned();
        $context = \context_system::instance();

        $contexts = provider::get_contexts_for_userid($user->id)->get_contextids();
        $this->assertEquals([$context->id], array_values($contexts));
        // The administrator who protected the account has data here too (usermodified).
        $admincontexts = provider::get_contexts_for_userid((int)get_admin()->id)->get_contextids();
        $this->assertEquals([$context->id], array_values($admincontexts));
        $this->assertEmpty(provider::get_contexts_for_userid((int)$this->getDataGenerator()->create_user()->id)->get_contextids());

        $this->export_context_data_for_user($user->id, $context, 'local_inactiveusers');
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'local_inactiveusers')]);
        $this->assertNotEmpty($data->protected);
        $this->assertCount(1, $data->warnings);

        provider::delete_data_for_user(new approved_contextlist($user, 'local_inactiveusers', [$context->id]));
        $this->assertFalse($DB->record_exists('local_inactiveusers_protect', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_inactiveusers_notice', ['userid' => $user->id]));
    }

    public function test_deleted_account_leaves_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->protected_and_warned();
        delete_user($user);
        $this->assertFalse($DB->record_exists('local_inactiveusers_protect', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_inactiveusers_notice', ['userid' => $user->id]));
    }
}
