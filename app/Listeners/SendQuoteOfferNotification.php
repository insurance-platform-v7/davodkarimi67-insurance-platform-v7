<?php

namespace App\Listeners;

use App\Events\QuoteOfferCreated;
use App\Services\Notification\NotificationService;

class SendQuoteOfferNotification
{
    public function __construct(
        private NotificationService $notifications
    ) {}

    public function handle(QuoteOfferCreated $event): void
    {
        $offer = $event->offer->loadMissing('quote.customer');
        $customer = $offer->quote?->customer;

        if (!$customer) {
            return;
        }

        $premium = number_format((float) $offer->premium, 0, '.', ',');
        $message = "پیشنهاد بیمه شما آماده است. مبلغ حق بیمه: {$premium}";

        if (trim((string) $customer->email) !== '') {
            $this->notifications->send('email', [
                'email' => (string) $customer->email,
                'subject' => 'پیشنهاد بیمه شما آماده است',
                'message' => $message,
            ]);
        }

        if (trim((string) $customer->mobile) !== '') {
            $this->notifications->send('sms', [
                'mobile' => (string) $customer->mobile,
                'message' => $message,
            ]);
        }
    }
}