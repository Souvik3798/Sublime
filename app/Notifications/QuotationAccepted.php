<?php

namespace App\Notifications;

use App\Filament\Resources\CustomPackageResource;
use App\Models\CustomPackage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuotationAccepted extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public CustomPackage $package)
    {
    }

    public function via(User $agency): array
    {
        return ['mail'];
    }

    public function toMail(User $agency): MailMessage
    {
        $customer = $this->package->customers;

        return (new MailMessage)
            ->subject("{$customer?->customer} accepted quotation no. {$this->package->id}")
            ->greeting("Hello {$agency->name},")
            ->line("{$customer?->customer} accepted your quotation no. {$this->package->id} for ₹" . number_format($this->package->accepted_total) . '.')
            ->line("Their number is {$customer?->number}. Contact them about the payment, then tick \"Booking confirmed\" in the package.")
            ->action('Open the package', CustomPackageResource::getUrl('edit', ['record' => $this->package], panel: 'admin'));
    }
}
