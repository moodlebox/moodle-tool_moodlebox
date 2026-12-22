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

use tool_moodlebox\local\statistics_lib;
use tool_moodlebox\local\utils;

/**
 * Scheduled task sending the pending statistics stored in the local file.
 *
 * When an internet connection is available and statistics are waiting in the
 * local file, they are sent to the statistics server. On success the local file
 * is emptied; on failure the error is logged and statistics are kept for the next run.
 *
 * @package    tool_moodlebox
 * @copyright  2026 Jerome Plumat
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_pending_statistics extends \core\task\scheduled_task {

    /**
     * Return the human-readable name of this task.
     *
     * @return string Localised task name.
     */
    public function get_name(): string {
        return get_string('sendpendingstatistics_taskname', 'tool_moodlebox');
    }

    /**
     * Execute the task.
     */
    public function execute(): void {
        $pending = statistics_lib::get_statistics_from_file();
        if (empty($pending)) {
            mtrace('No pending statistics to send.');
            return;
        }

        if (!utils::has_internet_connection()) {
            mtrace('No internet connection, pending statistics will be sent later.');
            return;
        }

        try {
            statistics_lib::send_statistics($pending);
        } catch (\moodle_exception $e) {
            mtrace('Error sending pending statistics: ' . $e->getMessage());
            return;
        }

        statistics_lib::remove_all_statistics_from_file();
        mtrace(count($pending) . ' pending statistics sent.');
    }
}
