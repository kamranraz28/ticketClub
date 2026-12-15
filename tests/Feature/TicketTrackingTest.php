<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\Ticket;
use App\Notifications\TicketConfirmation;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function attendee(string $phone, string $email = 'guest@example.com'): Customer
    {
        return Customer::create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Guest',
            'last_name' => 'User',
            'email' => $email,
            'phone' => $phone,
        ]);
    }

    private function ticket(Event $event, Customer $customer, string $status = 'confirmed'): Ticket
    {
        return Ticket::create([
            'uuid' => (string) Str::uuid(),
            'event_id' => $event->id,
            'customer_id' => $customer->id,
            'ticket_type' => 'general',
            'price' => 100,
            'currency' => 'BDT',
            'status' => $status,
            'qr_code' => (string) Str::uuid(),
            'registered_at' => now(),
        ]);
    }

    public function test_tracking_page_renders(): void
    {
        $this->get(route('track-tickets'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/TrackTickets'));
    }

    public function test_it_finds_every_ticket_for_a_phone_number_regardless_of_formatting(): void
    {
        $customer = $this->attendee('01712345678');
        $eventA = Event::factory()->published()->create();
        $eventB = Event::factory()->published()->create();

        $this->ticket($eventA, $customer);
        $this->ticket($eventB, $customer);

        // A different guest must not leak into the results.
        $this->ticket(Event::factory()->published()->create(), $this->attendee('01999999999', 'other@example.com'));

        $this->post(route('track-tickets.search'), ['phone' => '+8801712345678'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/TrackTickets')
                ->has('tickets', 2)
                ->where('tickets.0.email_url', fn ($url) => str_contains($url, 'signature='))
                ->where('tickets.0.email.address', 'guest@example.com')
            );
    }

    public function test_the_response_no_longer_offers_download_links(): void
    {
        $customer = $this->attendee('01712345678');
        $this->ticket(Event::factory()->published()->create(), $customer);
        $this->ticket(Event::factory()->published()->create(), $customer);

        $this->post(route('track-tickets.search'), ['phone' => '01712345678'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('downloadAllUrl')
                ->missing('tickets.0.download_url')
            );
    }

    public function test_unconfirmed_tickets_are_not_tracked(): void
    {
        $customer = $this->attendee('01712345678');
        $event = Event::factory()->published()->create();

        $this->ticket($event, $customer, 'reserved');
        $this->ticket($event, $customer, 'cancelled');

        $this->post(route('track-tickets.search'), ['phone' => '01712345678'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $this->from(route('track-tickets'))
            ->post(route('track-tickets.search'), ['phone' => 'not-a-phone'])
            ->assertRedirect(route('track-tickets'))
            ->assertSessionHasErrors('phone');
    }

    public function test_legacy_landline_format_numbers_are_also_accepted(): void
    {
        // Pre-dates the mobile-only registration rule — padded with spaces.
        $customer = $this->attendee('02 9661 2345');
        $event = Event::factory()->published()->create();
        $this->ticket($event, $customer);

        $this->post(route('track-tickets.search'), ['phone' => '0296612345'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 1));
    }

    public function test_ticket_download_requires_a_valid_signature(): void
    {
        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        // Unsigned request is rejected outright.
        $this->get(route('tickets.public.download', ['uuid' => $ticket->uuid]))
            ->assertForbidden();
    }

    public function test_a_signed_link_downloads_the_ticket_pdf(): void
    {
        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        $signed = URL::temporarySignedRoute('tickets.public.download', now()->addMinutes(10), [
            'uuid' => $ticket->uuid,
        ]);

        $response = $this->get($signed);
        $response->assertOk();
        $this->assertStringContainsString('pdf', (string) $response->headers->get('content-type'));
    }

    public function test_download_serves_the_saved_file_without_rerendering(): void
    {
        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        Storage::disk('public')->put('tickets/'.$ticket->uuid.'.pdf', '%PDF-cached');

        $signed = URL::temporarySignedRoute('tickets.public.download', now()->addMinutes(10), [
            'uuid' => $ticket->uuid,
        ]);

        $response = $this->get($signed);
        $response->assertOk();
        $this->assertSame('%PDF-cached', $response->streamedContent());

        Storage::disk('public')->delete('tickets/'.$ticket->uuid.'.pdf');
    }

    public function test_download_all_requires_a_valid_signature(): void
    {
        $this->get(route('tickets.public.download-all', ['uuids' => (string) Str::uuid()]))
            ->assertForbidden();
    }

    public function test_ticket_email_requires_a_valid_signature(): void
    {
        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        Notification::fake();

        // A bare uuid must never be enough to mail someone a ticket.
        $this->post(route('tickets.public.email', ['uuid' => $ticket->uuid]))
            ->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_a_signed_link_emails_the_ticket_to_the_booking_address(): void
    {
        Notification::fake();

        $customer = $this->attendee('01712345678', 'holder@example.com');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        $signed = URL::temporarySignedRoute('tickets.public.email', now()->addMinutes(10), [
            'uuid' => $ticket->uuid,
        ]);

        $this->post($signed)
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonFragment(['message' => 'Ticket sent to holder@example.com.']);

        Notification::assertSentOnDemand(
            TicketConfirmation::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'holder@example.com'
        );
    }

    public function test_it_refuses_to_email_a_ticket_with_no_address_on_file(): void
    {
        Notification::fake();

        $customer = $this->attendee('01712345678', '');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        $signed = URL::temporarySignedRoute('tickets.public.email', now()->addMinutes(10), [
            'uuid' => $ticket->uuid,
        ]);

        $this->post($signed)
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        Notification::assertNothingSent();
    }

    public function test_it_refuses_to_email_an_unconfirmed_ticket(): void
    {
        Notification::fake();

        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer, 'pending_approval');

        $signed = URL::temporarySignedRoute('tickets.public.email', now()->addMinutes(10), [
            'uuid' => $ticket->uuid,
        ]);

        $this->post($signed)
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        Notification::assertNothingSent();
    }

    public function test_an_expired_email_link_is_rejected(): void
    {
        Notification::fake();

        $customer = $this->attendee('01712345678');
        $ticket = $this->ticket(Event::factory()->published()->create(), $customer);

        $signed = URL::temporarySignedRoute('tickets.public.email', now()->subMinute(), [
            'uuid' => $ticket->uuid,
        ]);

        $this->post($signed)->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_email_sends_are_rate_limited(): void
    {
        Notification::fake();

        $customer = $this->attendee('01712345678');
        $event = Event::factory()->published()->create();

        $send = fn () => $this->post(URL::temporarySignedRoute('tickets.public.email', now()->addMinutes(10), [
            'uuid' => $this->ticket($event, $customer)->uuid,
        ]));

        // throttle:5,1 — five emails a minute, the sixth is rejected.
        for ($i = 0; $i < 5; $i++) {
            $send()->assertOk();
        }

        $send()->assertStatus(429);

        Notification::assertSentTimes(TicketConfirmation::class, 5);
    }
}