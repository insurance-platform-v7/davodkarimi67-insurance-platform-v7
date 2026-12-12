<?php

namespace Tests\Unit;

use App\Events\QuoteOfferCreated;
use App\Listeners\SendQuoteOfferNotification;
use App\Models\Customer;
use App\Models\Quote;
use App\Models\QuoteOffer;
use App\Services\Notification\NotificationService;
use Mockery;
use Tests\TestCase;

class SendQuoteOfferNotificationTest extends TestCase
{
    public function test_it_sends_email_and_sms_to_customer_when_contacts_exist(): void
    {
        $customer = new Customer([
            'email' => 'customer@example.com',
            'mobile' => '09123456789',
        ]);

        $quote = new Quote();
        $quote->setRelation('customer', $customer);

        $offer = new QuoteOffer([
            'premium' => 123456,
        ]);
        $offer->setRelation('quote', $quote);

        $expectedMessage = 'پیشنهاد بیمه شما آماده است. مبلغ حق بیمه: 123,456';

        $notifications = Mockery::mock(NotificationService::class);

        $notifications->shouldReceive('send')
            ->once()
            ->with('email', Mockery::on(
                fn (array $data): bool =>
                    $data['email'] === 'customer@example.com'
                    && $data['subject'] === 'پیشنهاد بیمه شما آماده است'
                    && $data['message'] === $expectedMessage
            ))
            ->andReturn(true);

        $notifications->shouldReceive('send')
            ->once()
            ->with('sms', Mockery::on(
                fn (array $data): bool =>
                    $data['mobile'] === '09123456789'
                    && $data['message'] === $expectedMessage
            ))
            ->andReturn(true);

        $listener = new SendQuoteOfferNotification($notifications);
        $listener->handle(new QuoteOfferCreated($offer));
    }
}