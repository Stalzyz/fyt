<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AttendanceAutoCheckoutCommand extends Command
{
    protected $signature = 'attendance:auto-checkout {--hours=2 : Default session duration in hours when member forgot to clock out}';

    protected $description = 'Automatically close forgotten open gym check-ins at end of day';

    public function handle(): int
    {
        $defaultHours = max(1, min(6, (int) $this->option('hours')));
        $today = now()->toDateString();

        $openAttendances = Attendance::whereDate('date', '<=', $today)
            ->whereNotNull('checked_in_time')
            ->where(function ($q) {
                $q->whereNull('checked_out_time')->orWhere('checked_out_time', '');
            })
            ->get();

        $closed = 0;
        foreach ($openAttendances as $att) {
            try {
                $inTime = Carbon::parse($att->date . ' ' . $att->checked_in_time);
            } catch (\Throwable $e) {
                continue;
            }

            // Skip sessions started less than $defaultHours ago today so active workouts aren't closed early
            if ($att->date === $today && $inTime->diffInMinutes(now()) < ($defaultHours * 60)) {
                continue;
            }

            $endOfDay = Carbon::parse($att->date . ' 23:55:00');
            $autoOut = $inTime->copy()->addHours($defaultHours);
            if ($autoOut->greaterThan($endOfDay)) {
                $autoOut = $endOfDay;
            }

            $att->checked_out_time = $autoOut->format('H:i:s');
            $att->notes = trim(($att->notes ? $att->notes . ' · ' : '') . 'Auto-closed (forgot to clock out)');
            $att->save();
            $closed++;
        }

        $this->info("Auto-closed {$closed} forgotten attendance session(s).");

        return self::SUCCESS;
    }
}
