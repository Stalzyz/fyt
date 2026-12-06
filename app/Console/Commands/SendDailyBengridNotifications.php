<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\InvoicePayment;
use App\Models\TraineeDetail;
use App\Models\User;
use App\Services\AppNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendDailyBengridNotifications extends Command
{
    protected $signature = 'bengrid:send-daily-notifications {--mode=morning : morning or evening}';

    protected $description = 'Send automated Bengrid renewal reminders (morning) and daily owner closing summaries (evening)';

    public function handle(AppNotificationService $notifier): int
    {
        $mode = strtolower((string) $this->option('mode'));
        $owners = User::where('type', 'owner')->where('is_active', 1)->get();
        $today = Carbon::today();
        $todayStr = $today->toDateString();

        if ($mode === 'morning') {
            $targetDates = [
                $today->copy()->toDateString() => 'today',
                $today->copy()->addDays(3)->toDateString() => 'in 3 days',
                $today->copy()->addDays(7)->toDateString() => 'in 7 days',
            ];

            foreach ($owners as $owner) {
                $expiring = TraineeDetail::where('parent_id', $owner->id)
                    ->whereIn('membership_expiry_date', array_keys($targetDates))
                    ->with(['userDetail', 'membership'])
                    ->get();

                $count = 0;
                foreach ($expiring as $td) {
                    if (! $td->userDetail) {
                        continue;
                    }
                    $count++;
                    $when = $targetDates[$td->membership_expiry_date] ?? $td->membership_expiry_date;
                    $planName = $td->membership?->title ?? 'membership';

                    $notifier->notifyUser(
                        $td->userDetail,
                        $owner->id,
                        'Membership Renewal Reminder',
                        "Your {$planName} expires {$when} ({$td->membership_expiry_date}). Renew early to keep your streak!",
                        'renewal',
                        ['screen' => 'Records', 'initialTab' => 'invoices']
                    );
                }

                if ($count > 0) {
                    $notifier->notifyUser(
                        $owner,
                        $owner->id,
                        'Renewal Alert',
                        "{$count} member(s) have memberships expiring today, in 3 days, or in 7 days. Tap to send WhatsApp reminders.",
                        'renewal',
                        ['screen' => 'Home']
                    );
                }
            }

            $this->info('Morning renewal notifications dispatched.');

            return self::SUCCESS;
        }

        // Evening daily closing summary for Owners
        foreach ($owners as $owner) {
            $income = (float) InvoicePayment::where('parent_id', $owner->id)->where('payment_date', $todayStr)->sum('amount');
            $expense = (float) Expense::where('parent_id', $owner->id)->where('date', $todayStr)->sum('amount');
            $checkins = Attendance::where('parent_id', $owner->id)->where('date', $todayStr)->count();
            $leads = Contact::where('parent_id', $owner->id)->whereDate('created_at', $todayStr)->count();

            if ($income > 0 || $expense > 0 || $checkins > 0 || $leads > 0) {
                $notifier->notifyUser(
                    $owner,
                    $owner->id,
                    'Today’s Gym Summary',
                    "Collected: ₹{$income} · Check-Ins: {$checkins} · New Leads: {$leads} · Expenses: ₹{$expense}",
                    'summary',
                    ['screen' => 'Reports']
                );
            }
        }

        $this->info('Evening owner summaries dispatched.');

        return self::SUCCESS;
    }
}
