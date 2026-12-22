<?php

namespace App\Console\Commands;

use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateDailyAttendance extends Command
{
    protected $signature = 'attendance:create-daily';
    protected $description = 'Insert today attendance rows for employees of working departments';

    public function handle()
    {
        Department::whereNull('archived_at')->get()->each(function (Department $department) {
            $today = Carbon::now($department->timezone);
            // The scheduler runs hourly. Build rows at 03:00 in each department's timezone.
            if ($today->hour !== 3) {
                return;
            }

            $date = $today->toDateString();
            $day = strtolower($today->format('D'));
            $workingDays = array_map('strtolower', (array) $department->working_days);

            if (!in_array($day, $workingDays, true) || Holiday::isActiveOn($date)) {
                return;
            }

            $onLeave = LeaveRequest::where('status', 'approved')
                ->where('leave_kind', 'full_day')
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->whereIn('user_id', User::where('department_id', $department->id)->select('id'))
                ->pluck('user_id')
                ->flip();

            User::where('department_id', $department->id)
                ->whereNull('archived_at')
                ->chunkById(500, function ($users) use ($date, $onLeave) {
                $rows = $users->map(fn ($u) => [
                    'id'         => (string) Str::uuid(),
                    'user_id'    => $u->id,
                    'date'       => $date,
                    'status'     => isset($onLeave[$u->id]) ? 'on_leave' : 'absent',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all();

                DB::table('attendance')->insertOrIgnore($rows);
            });
        });

        $this->info('Done');
    }
}
