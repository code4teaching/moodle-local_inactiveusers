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
use local_inactiveusers\local\cleaner;
use local_inactiveusers\local\finder;

/**
 * Tests for stages, exclusions, warnings and deletion.
 *
 * @package    local_inactiveusers
 * @category   test
 * @copyright  2026 Holger Sebastião
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\local\finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\local\cleaner::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_inactiveusers\task\cleanup::class)]
final class finder_test extends advanced_testcase {
    /**
     * An account inactive for the given number of days.
     *
     * @param int $days
     * @param array $more other fields
     * @return \stdClass
     */
    private function inactive(int $days, array $more = []): \stdClass {
        $t = time() - $days * DAYSECS;
        return $this->getDataGenerator()->create_user($more + ['lastaccess' => $t, 'timecreated' => $t - DAYSECS]);
    }

    /**
     * Ids of a stage.
     *
     * @param int $stage
     * @param int|null $now
     * @return int[]
     */
    private function ids(int $stage, ?int $now = null): array {
        return array_map('intval', array_keys(finder::candidates($stage, 0, $now)));
    }

    public function test_stages(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $first = $this->inactive(200);
        $second = $this->inactive(300);
        $delete = $this->inactive(400);
        $active = $this->inactive(1);
        $nevernew = $this->getDataGenerator()->create_user(['lastaccess' => 0, 'timecreated' => time() - 10 * DAYSECS]);
        $neverold = $this->getDataGenerator()->create_user(['lastaccess' => 0, 'timecreated' => time() - 400 * DAYSECS]);
        $DB->set_field('user', 'lastaccess', 1, ['id' => get_admin()->id]);

        $this->assertEqualsCanonicalizing(
            [(int)$delete->id, (int)$neverold->id],
            array_values(array_intersect($this->ids(finder::STAGE_DELETE), [(int)$delete->id, (int)$neverold->id]))
        );
        $this->assertNotContains((int)$second->id, $this->ids(finder::STAGE_DELETE));
        $ids = $this->ids(finder::STAGE_FIRST);
        foreach ([$first, $second, $delete, $neverold] as $u) {
            $this->assertContains((int)$u->id, $ids);
        }
        foreach ([$active, $nevernew] as $u) {
            $this->assertNotContains((int)$u->id, $ids);
        }
        $this->assertNotContains((int)get_admin()->id, $ids);
        $this->assertNotContains((int)$CFG->siteguest, $ids);
        $this->assertEquals([(int)$first->id], array_map('intval', array_keys(finder::in_stage(finder::STAGE_FIRST))));
        $this->assertEquals([(int)$second->id], array_map('intval', array_keys(finder::in_stage(finder::STAGE_SECOND))));
    }

    public function test_exclusions(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $this->resetAfterTest();
        $plain = $this->inactive(400);
        $suspended = $this->inactive(400, ['suspended' => 1]);
        $nologin = $this->inactive(400, ['auth' => 'nologin']);
        $service = $this->inactive(400, ['auth' => 'webservice']);
        $listed = $this->inactive(400);
        $cohortmember = $this->inactive(400);
        $manager = $this->inactive(400);

        $this->setAdminUser();
        cleaner::protect([$listed->id]);
        $cohort = $this->getDataGenerator()->create_cohort();
        cohort_add_member($cohort->id, $cohortmember->id);
        set_config('cohort', $cohort->id, 'local_inactiveusers');
        $managerrole = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrole, $manager->id, \context_system::instance());

        $ids = $this->ids(finder::STAGE_FIRST);
        $this->assertContains((int)$plain->id, $ids);
        foreach ([$suspended, $nologin, $service, $listed, $cohortmember, $manager] as $u) {
            $this->assertNotContains((int)$u->id, $ids);
        }

        // Switch the defaults: suspended accounts and nologin are included now.
        set_config('includesuspended', 1, 'local_inactiveusers');
        set_config('excludeauth', 'webservice', 'local_inactiveusers');
        $ids = $this->ids(finder::STAGE_FIRST);
        $this->assertContains((int)$suspended->id, $ids);
        $this->assertContains((int)$nologin->id, $ids);
        $this->assertNotContains((int)$service->id, $ids);

        cleaner::unprotect([$listed->id]);
        $this->assertContains((int)$listed->id, $this->ids(finder::STAGE_FIRST));

        // The selection on the management page: only candidates survive.
        $this->assertEquals(
            [(int)$plain->id, (int)$listed->id],
            finder::filter_candidates([$plain->id, $listed->id, $service->id, $manager->id, get_admin()->id], finder::STAGE_FIRST)
        );
    }

    public function test_unset_settings_count_as_defaults(): void {
        $this->resetAfterTest();
        unset_config('adminsummary', 'local_inactiveusers');
        unset_config('enabled', 'local_inactiveusers');
        $this->assertTrue(finder::setting_on('adminsummary', true));
        $this->assertFalse(finder::setting_on('enabled', false));
        set_config('adminsummary', 0, 'local_inactiveusers');
        $this->assertFalse(finder::setting_on('adminsummary', true));
    }

    public function test_task_warns_in_order_and_deletes_only_after_both_warnings(): void {
        global $DB;
        $this->resetAfterTest();
        $first = $this->inactive(200);
        $old = $this->inactive(400);
        set_config('enabled', 1, 'local_inactiveusers');
        $sink = $this->redirectMessages();

        $this->expectOutputRegex('/0 accounts deleted/');
        (new task\cleanup())->execute();
        // Both get the first warning, also the account that was already old: nobody gets the last warning first.
        foreach ([$first, $old] as $u) {
            $this->assertTrue($DB->record_exists(
                'local_inactiveusers_notice',
                ['userid' => $u->id, 'stage' => finder::STAGE_FIRST, 'status' => finder::SENT]
            ));
            $this->assertFalse($DB->record_exists(
                'local_inactiveusers_notice',
                ['userid' => $u->id, 'stage' => finder::STAGE_SECOND]
            ));
        }
        $towarned = array_map(fn($m) => (int)$m->useridto, array_filter(
            $sink->get_messages(),
            fn($m) => $m->component === 'local_inactiveusers' && $m->eventtype === 'warning'
        ));
        sort($towarned);
        $expected = [(int)$first->id, (int)$old->id];
        sort($expected);
        $this->assertEquals($expected, $towarned);

        // Second run: no new warnings.
        $sink->clear();
        (new task\cleanup())->execute();
        $this->assertCount(0, array_filter($sink->get_messages(), fn($m) => $m->eventtype === 'warning'));

        // The first warning names a date at least twice GRACE_DAYS ahead; no second warning before GRACE_DAYS.
        $date1 = (int)$DB->get_field('local_inactiveusers_notice', 'timedelete', ['userid' => $old->id, 'stage' => 1]);
        $this->assertGreaterThanOrEqual(time() + 2 * finder::GRACE_DAYS * DAYSECS - 60, $date1);
        $this->assertEquals([], array_keys(finder::unwarned(finder::STAGE_SECOND, 0, time() + 29 * DAYSECS)));
        $this->assertEquals([], array_keys(finder::due(0, time() + 100 * DAYSECS))); // Without the second warning.

        // 31 days later the old account gets the second warning, never with an earlier date than the first one.
        $failed = 0;
        $this->assertEquals(1, cleaner::warn(finder::STAGE_SECOND, 50, time() + 31 * DAYSECS, $failed));
        $this->assertEquals(0, $failed);
        $date2 = (int)$DB->get_field('local_inactiveusers_notice', 'timedelete', ['userid' => $old->id, 'stage' => 2]);
        $this->assertGreaterThanOrEqual($date1, $date2);
        $this->assertEquals([], array_keys(finder::due(0, $date2 - 1)));
        $this->assertEquals([(int)$old->id], array_map('intval', array_keys(finder::due(0, $date2))));
        $this->assertEquals(1, cleaner::delete_due(10, $date2));
        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $old->id]));
        $this->assertFalse($DB->record_exists('local_inactiveusers_notice', ['userid' => $old->id]));
        $sink->close();
    }

    public function test_undeliverable_is_retried_and_never_deleted_automatically(): void {
        global $DB;
        $this->resetAfterTest();
        $stop = $this->inactive(400, ['emailstop' => 1]);
        $this->inactive(400);
        $sink = $this->redirectMessages();
        $failed = 0;
        $this->assertEquals(1, cleaner::warn(finder::STAGE_FIRST, 50, null, $failed));
        $this->assertEquals(1, $failed);
        $this->assertTrue($DB->record_exists(
            'local_inactiveusers_notice',
            ['userid' => $stop->id, 'stage' => finder::STAGE_FIRST, 'status' => finder::FAILED]
        ));
        $this->assertEquals(1, finder::count_failed());

        // Not tried again within RETRY_DAYS, after that again.
        $failed = 0;
        $this->assertEquals(0, cleaner::warn(finder::STAGE_FIRST, 50, time() + DAYSECS, $failed));
        $this->assertEquals(0, $failed);
        cleaner::warn(finder::STAGE_FIRST, 50, time() + (finder::RETRY_DAYS + 1) * DAYSECS, $failed);
        $this->assertEquals(1, $failed);

        // Never a second warning or an automatic deletion.
        $later = time() + 400 * DAYSECS;
        $second = array_map('intval', array_keys(finder::unwarned(finder::STAGE_SECOND, 0, $later)));
        $this->assertNotContains((int)$stop->id, $second);
        $this->assertNotContains((int)$stop->id, array_map('intval', array_keys(finder::due(0, $later))));
        $sink->close();
    }

    public function test_warnings_per_night_limited(): void {
        global $DB;
        $this->resetAfterTest();
        for ($i = 0; $i < 3; $i++) {
            $this->inactive(400);
        }
        set_config('enabled', 1, 'local_inactiveusers');
        set_config('maxwarnings', 2, 'local_inactiveusers');
        $sink = $this->redirectMessages();
        $this->expectOutputRegex('/2 first and 0 second warnings sent/');
        (new task\cleanup())->execute();
        $this->assertEquals(2, $DB->count_records('local_inactiveusers_notice'));
        $sink->close();
        unset_config('maxwarnings', 'local_inactiveusers');
        $this->assertEquals(50, finder::max_warnings());
        set_config('maxwarnings', 9999, 'local_inactiveusers');
        $this->assertEquals(500, finder::max_warnings());
    }

    public function test_task_off_deletes_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $old = $this->inactive(400);
        $DB->insert_record('local_inactiveusers_notice', (object)[
            'userid' => $old->id, 'stage' => 2, 'timesent' => time() - 40 * DAYSECS, 'timedelete' => time(),
        ]);
        $sink = $this->redirectMessages();
        $fresh = $this->inactive(200);
        $this->expectOutputRegex('/automatic deletion switched off/');
        (new task\cleanup())->execute();
        $this->assertCount(0, $sink->get_messages()); // Off: nobody is warned either.
        $sink->close();
        $this->assertEquals(0, $DB->get_field('user', 'deleted', ['id' => $old->id]));
        $this->assertFalse($DB->record_exists('local_inactiveusers_notice', ['userid' => $fresh->id]));
    }

    public function test_return_resets_warning(): void {
        global $DB;
        $this->resetAfterTest();
        $u = $this->inactive(300);
        $DB->insert_record('local_inactiveusers_notice', (object)[
            'userid' => $u->id, 'stage' => 2, 'timesent' => time() - 40 * DAYSECS, 'timedelete' => time(),
        ]);
        $DB->set_field('user', 'lastaccess', time() - DAYSECS, ['id' => $u->id]);
        $this->assertEquals(1, finder::forget_returned());
        $this->assertFalse($DB->record_exists('local_inactiveusers_notice', ['userid' => $u->id]));
        $this->assertNotContains((int)$u->id, $this->ids(finder::STAGE_FIRST));
    }

    public function test_limit_and_recheck(): void {
        global $DB;
        $this->resetAfterTest();
        $a = $this->inactive(400);
        $b = $this->inactive(400);
        foreach ([$a, $b] as $u) {
            $DB->insert_record('local_inactiveusers_notice', (object)[
                'userid' => $u->id, 'stage' => 2, 'timesent' => time() - 40 * DAYSECS, 'timedelete' => time(),
            ]);
        }
        $this->assertEquals(1, cleaner::delete_due(1)); // Limit per run.
        // A protected account is not deleted, even when asked directly.
        $this->setAdminUser();
        $left = $DB->get_field('user', 'deleted', ['id' => $a->id]) ? $b : $a;
        cleaner::protect([$left->id]);
        $this->assertFalse(cleaner::delete_account((int)$left->id, finder::STAGE_FIRST));
        $this->assertFalse(cleaner::delete_account((int)get_admin()->id, finder::STAGE_FIRST));
    }

    public function test_lower_period_does_not_bring_deletion_forward(): void {
        global $DB;
        $this->resetAfterTest();
        $u = $this->inactive(300);
        $DB->insert_record('local_inactiveusers_notice', (object)[
            'userid' => $u->id, 'stage' => 2, 'timesent' => time() - 40 * DAYSECS, 'timedelete' => time() + 65 * DAYSECS,
        ]);
        set_config('days', 200, 'local_inactiveusers');
        $this->assertContains((int)$u->id, $this->ids(finder::STAGE_DELETE));
        $this->assertEquals([], finder::due());
        $this->assertEquals([(int)$u->id], array_map('intval', array_keys(finder::due(0, time() + 66 * DAYSECS))));
    }

    public function test_stage_days_stay_in_order(): void {
        $this->resetAfterTest();
        set_config('days', 100, 'local_inactiveusers');
        set_config('warnfirst', 200, 'local_inactiveusers');
        set_config('warnsecond', 300, 'local_inactiveusers');
        $d = finder::stage_days();
        $this->assertLessThanOrEqual($d[finder::STAGE_SECOND], $d[finder::STAGE_FIRST]);
        $this->assertLessThan($d[finder::STAGE_DELETE], $d[finder::STAGE_SECOND]);
        $this->assertEquals(100, $d[finder::STAGE_DELETE]);
    }
}
