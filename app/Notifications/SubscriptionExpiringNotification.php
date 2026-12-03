<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\Subscription;

class SubscriptionExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $days = now()->diffInDays($this->subscription->ends_at);
        $orgName = $this->subscription->organization?->name ?? 'مؤسستك';

        return (new MailMessage)
            ->subject("تنبيه: اشتراك {$orgName} ينتهي خلال {$days} أيام")
            ->line("مرحباً {$notifiable->name}،")
            ->line("اشتراك مؤسسة **{$orgName}** ينتهي في: **{$this->subscription->ends_at->format('Y/m/d')}**")
            ->line("تبقّى: {$days} " . ($days === 1 ? 'يوم' : 'أيام'))
            ->action('تجديد الاشتراك الآن', url('/subscription'))
            ->line('يُرجى تجديد الاشتراك لتجنّب انقطاع الخدمة.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'            => 'subscription_expiring',
            'organization_id' => $this->subscription->organization_id,
            'ends_at'         => $this->subscription->ends_at?->toDateString(),
            'days_remaining'  => now()->diffInDays($this->subscription->ends_at),
        ];
    }
}
