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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_moodlebox\task;

use tool_moodlebox\local\moodlebox_statistics_container;
use tool_moodlebox\local\statistics_lib;

/**
 * Unit tests for {@see send_pending_statistics}.
 *
 * @package    tool_moodlebox
 * @category   test
 * @copyright  2026 Jerome Plumat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \tool_moodlebox\task\send_pending_statistics
 */
final class send_pending_statistics_test extends \advanced_testcase {

    /**
     * Load the curl class and reset the statistics file before each test.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/filelib.php');
        $this->resetAfterTest();
        statistics_lib::delete_local_file();
    }

    /**
     * Remove the statistics file created by the tests.
     */
    protected function tearDown(): void {
        statistics_lib::delete_local_file();
        parent::tearDown();
    }

    /**
     * Create the local file with one pending statistics container.
     */
    private function create_pending_statistics(): void {
        statistics_lib::create_local_file();
        statistics_lib::add_statistics_to_local_file(new moodlebox_statistics_container());
    }

    /**
     * The task name is localised.
     */
    public function test_get_name(): void {
        $task = new send_pending_statistics();
        $this->assertSame(get_string('sendpendingstatistics_taskname', 'tool_moodlebox'), $task->get_name());
    }

    /**
     * Nothing happens when statistics collection is disabled.
     */
    public function test_execute_collection_disabled(): void {
        $this->expectOutputRegex('/No pending statistics to send/');
        (new send_pending_statistics())->execute();

        $this->assertFalse(statistics_lib::is_local_file_present());
    }

    /**
     * Nothing is sent when there are no pending statistics.
     */
    public function test_execute_no_pending_statistics(): void {
        statistics_lib::create_local_file();

        $this->expectOutputRegex('/No pending statistics to send/');
        (new send_pending_statistics())->execute();

        $this->assertCount(0, statistics_lib::get_statistics_from_file());
    }

    /**
     * Pending statistics are kept when there is no internet connection.
     */
    public function test_execute_no_internet_connection(): void {
        $this->create_pending_statistics();
        set_config('curlsecurityblockedhosts', '127.0.0.1');

        $this->expectOutputRegex('/No internet connection/');
        (new send_pending_statistics())->execute();
        $this->assertDebuggingCalled();

        $this->assertCount(1, statistics_lib::get_statistics_from_file());
    }

    /**
     * Pending statistics are kept and the error is logged when sending fails.
     */
    public function test_execute_send_fails(): void {
        $this->create_pending_statistics();
        set_config('curlsecurityblockedhosts', '127.0.0.1');
        // Only the connectivity check answers, the POST request is blocked.
        \curl::mock_response('');

        $this->expectOutputRegex('/Error sending pending statistics/');
        (new send_pending_statistics())->execute();
        $this->assertDebuggingCalled();

        $this->assertCount(1, statistics_lib::get_statistics_from_file());
    }

    /**
     * Pending statistics are removed from the local file once sent.
     */
    public function test_execute_send_succeeds(): void {
        $this->create_pending_statistics();
        // One response for the connectivity check, one for the POST request.
        \curl::mock_response('');
        \curl::mock_response('{}');

        $this->expectOutputRegex('/1 pending statistics sent/');
        (new send_pending_statistics())->execute();

        $this->assertTrue(statistics_lib::is_local_file_present());
        $this->assertCount(0, statistics_lib::get_statistics_from_file());
    }
}
