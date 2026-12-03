<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\SubscriptionExpiringNotification;

class NotifyExpiringSubscriptions extends Command
{
    protected $signature   = 'subscriptions:notify-expiring';
    protected $description = 'Send notifications to organizations with subscriptions expiring in 7 days or less';

    public function handle(): int
    {
        $expiringSoon = Subscription::with(['organization.members.user'])
            ->whereIn('status', ['active'])
            ->whereBetween('ends_at', [now(), now()->addDays(7)])
            ->get();

        $count = 0;
        foreach ($expiringSoon as $sub) {
            $org = $sub->organization;
            if (!$org) continue;

            // Notify the organization owner
            $owner = $org->members()
                ->where('role', 'owner')
                ->first()
                ?->user;

            if ($owner) {
                try {
                    $owner->notify(new SubscriptionExpiringNotification($sub));
                    $count++;
                } catch (\Exception $e) {
                    $this->warn("Failed to notify {$owner->email}: {$e->getMessage()}");
                }
            }
        }

        $this->info("Notified {$count} organizations about expiring subscriptions.");
        return Command::SUCCESS;
    }
}
