<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SystemConfig;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketConfirmation;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TicketDeliveryChannelTest extends TestCase
{
    use RefreshDatabase;

    private function ticket(): Ticket
    {
        $customer = Customer::factory()->create([
            'email' => 'delivery@example.com',
            'phone' => '01712345678',
        ]);

        return Ticket::factory()->confirmed()->create([
            'customer_id' => $customer->id,
            'ticket_type' => 'general',
        ]);
    }

    private function configureSms(): void
    {
        SystemConfig::setValue('general.ticket_delivery_channel', 'sms');
        SystemConfig::setValue('sms.sms_driver', 'revesms');
        SystemConfig::setValue('sms.revesms_api_key', 'test-key');
        SystemConfig::setValue('sms.revesms_secret_key', 'test-secret');
        SystemConfig::setValue('sms.revesms_sender_id', 'TESTID');
        SystemConfig::setValue('sms.revesms_url', 'https://smpp.revesms.com:7790/sendtext');
    }

    public function test_the_sms_channel_sends_through_reve_and_skips_email(): void
    {
        $this->configureSms();
        Http::fake();
        Notification::fake();

        app(TicketService::class)->deliver($this->ticket());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return str_contains($request->url(), 'sendtext')
                && $data['toUser'] === '8801712345678'
                && $data['apikey'] === 'test-key'
                && $data['secretkey'] === 'test-secret'
                && $data['callerID'] === 'TESTID'
                && str_contains($data['messageContent'], 'confirmed');
        });

        Notification::assertNothingSent();
    }

    public function test_the_email_channel_still_sends_the_ticket_email(): void
    {
        SystemConfig::setValue('general.ticket_delivery_channel', 'email');
        Http::fake();
        Notification::fake();

        $ticket = $this->ticket();
        app(TicketService::class)->deliver($ticket);

        Notification::assertSentOnDemand(
            TicketConfirmation::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'delivery@example.com'
        );

        Http::assertNothingSent();
    }

    public function test_the_sms_channel_requires_a_sender_id(): void
    {
        $this->configureSms();
        SystemConfig::setValue('sms.revesms_sender_id', '');
        Http::fake();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('sender ID');

        app(TicketService::class)->deliver($this->ticket());
    }

    public function test_the_both_channel_sends_sms_and_email(): void
    {
        $this->configureSms();
        SystemConfig::setValue('general.ticket_delivery_channel', 'both');
        Http::fake();
        Notification::fake();

        app(TicketService::class)->deliver($this->ticket());

        Http::assertSentCount(1);
        Notification::assertSentOnDemand(TicketConfirmation::class);
    }

    public function test_the_both_channel_still_emails_when_sms_fails(): void
    {
        $this->configureSms();
        SystemConfig::setValue('general.ticket_delivery_channel', 'both');
        Http::fake(['*' => Http::response('nope', 500)]);
        Notification::fake();

        app(TicketService::class)->deliver($this->ticket());

        Notification::assertSentOnDemand(TicketConfirmation::class);
    }

    public function test_a_super_admin_can_switch_the_delivery_channel_in_settings(): void
    {
        $this->seed();
        $admin = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/settings/general', [
                'settings' => ['ticket_delivery_channel' => 'sms'],
            ])
            ->assertRedirect();

        $this->assertSame('sms', SystemConfig::getValue('general.ticket_delivery_channel'));
    }

    public function test_a_super_admin_can_select_both_in_settings(): void
    {
        $this->seed();
        $admin = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/settings/general', [
                'settings' => ['ticket_delivery_channel' => 'both'],
            ])
            ->assertRedirect();

        $this->assertSame('both', SystemConfig::getValue('general.ticket_delivery_channel'));
    }
}
