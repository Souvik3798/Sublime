<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlanEnding extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(User $agency): array
    {
        return ['mail'];
    }

    public function toMail(User $agency): MailMessage
    {
        $date = $agency->plan_ends_on->format('d M Y');
        $ended = $agency->planEnded();

        return (new MailMessage)
            ->subject($ended ? 'Your Tour Craft plan has ended' : "Your Tour Craft plan ends on {$date}")
            ->greeting("Hello {$agency->name},")
            ->line($ended
                ? "Your plan ended on {$date}, so you cannot make new packages for now."
                : "Your plan ends on {$date}. After that you will not be able to make new packages.")
            ->line('Your saved packages and the links you sent to customers keep working.')
            ->line('To renew, please contact Tour Craft.')
            ->action('Open Tour Craft', url('/admin'));
    }
}
