<?php

namespace Tests\Feature;

use App\Jobs\SendTicketEmail;
use App\Models\Customer;
use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Nationality;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Notifications\TicketConfirmation;
use App\Services\PaymentService;
use App\Services\TicketService;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Guest checkout: no account, pay (or not) — complete or nothing.
 */
class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(NationalitySeeder::class);
    }

    private function makeEvent(array $overrides = [], float $categoryPrice = 100): Event
    {
        $price = $overrides['category_price'] ?? $categoryPrice;
        unset($overrides['category_price']);
        $event = Event::factory()->create(array_merge([
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
        ], $overrides));
        $cat = GuestCategory::create([
            'name' => 'General '.Str::random(6),
            'slug' => 'general-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => $price]);
        $event->default_category_id = $cat->id;

        return $event;
    }

    private function payload(?Event $event = null, array $overrides = []): array
    {
        $base = [
            'name' => 'Mashrafe Rahman',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
        ];
        if ($event && isset($event->default_category_id)) {
            $base['guest_category_id'] = $event->default_category_id;
        }

        return array_merge($base, $overrides);
    }

    private function fakeGateway(array $overrides = []): void
    {
        config([
            'sslcommerz.store_id' => 'test-store',
            'sslcommerz.store_password' => 'test-password',
            'sslcommerz.ipn_url' => 'https://ticketclub.my/payment/ipn',
        ]);

        Http::fake(array_merge([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'tran_id' => 'TC-GUEST-1',
                'sessionkey' => 'test-session',
                'GatewayPageURL' => 'https://securepay.sslcommerz.com/gwprocess/v4/checkout?token=abc',
            ], 200),
            '*/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'TC-GUEST-1',
                'val_id' => 'VAL-1',
                'amount' => '100.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-1',
                'card_type' => 'VISA',
                'risk_level' => '0',
            ], 200),
        ], $overrides));
    }

    public function test_the_registration_page_can_refresh_its_csrf_token(): void
    {
        $event = $this->makeEvent();

        $this->get(route('events.public.register', $event->uuid))->assertOk();

        // A long-open form can hold a token from a session that has since
        // rotated; this endpoint hands back the token of the current one.
        $response = $this->getJson(route('events.public.csrf-token', $event->uuid));

        $response->assertOk()->assertJsonStructure(['token']);

        $token = $response->json('token');

        $this->assertNotEmpty($token);
        $this->assertSame(csrf_token(), $token);
    }

    public function test_guest_registers_with_minimum_info_and_reaches_payment(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))
            ->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('reserved', $ticket->status);
        $this->assertNotNull($ticket->reserved_until);
        $this->assertNull($ticket->user_id);

        $customer = $ticket->customer;
        $this->assertNotNull($customer);
        $this->assertSame('guest@example.com', $customer->email);
        $this->assertSame('Mashrafe Rahman', $customer->full_name);
        $this->assertSame('01712345678', $customer->phone_normalized);
    }

    public function test_cancelled_payment_removes_the_registration_entirely(): void
    {
        $this->fakeGateway();
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        $this->get(route('payment.initiate', $ticket->uuid));
        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.cancel'), ['tran_id' => $tranId, 'value_a' => $ticket->uuid])
            ->assertRedirect(route('tickets.public.failed'));

        $this->assertDatabaseMissing('tickets', ['uuid' => $ticket->uuid]);
        $this->assertSame(0, Customer::count());
        $this->assertSame(1, Customer::withTrashed()->count());
    }

    public function test_successful_payment_confirms_the_ticket(): void
    {
        $this->fakeGateway();
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        // Kick off checkout so the tran id is stored, then come back "from" the gateway.
        $this->get(route('payment.initiate', $ticket->uuid));

        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');
        $this->assertNotNull($tranId);

        $this->post(route('payment.success'), ['tran_id' => $tranId, 'val_id' => 'VAL-1'])
            ->assertRedirect(route('tickets.public.success', ['uuid' => $ticket->uuid]));

        $ticket->refresh();
        $this->assertSame('confirmed', $ticket->status);
        $this->assertNull($ticket->reserved_until);
        $this->assertTrue((bool) data_get($ticket->metadata, 'payment.verified'));
    }

    public function test_ipn_confirms_payment_when_the_browser_never_returns(): void
    {
        $this->fakeGateway();
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->get(route('payment.initiate', $ticket->uuid));

        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.ipn'), [
            'tran_id' => $tranId,
            'val_id' => 'VAL-1',
            'value_a' => $ticket->uuid,
        ])->assertOk();

        $ticket->refresh();
        $this->assertSame('confirmed', $ticket->status);
        $this->assertTrue((bool) data_get($ticket->metadata, 'payment.verified'));
    }

    public function test_replayed_callback_does_not_double_confirm_or_resend(): void
    {
        $this->fakeGateway();
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->get(route('payment.initiate', $ticket->uuid));

        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.success'), ['tran_id' => $tranId, 'val_id' => 'VAL-1']);
        $this->post(route('payment.success'), ['tran_id' => $tranId, 'val_id' => 'VAL-1'])
            ->assertRedirect(route('tickets.public.success', ['uuid' => $ticket->uuid]));

        $this->assertSame(1, TicketAction::where('ticket_id', $ticket->id)->where('action', 'paid')->count());
    }

    public function test_amount_mismatch_removes_the_registration(): void
    {
        $this->fakeGateway([
            '*/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'TC-GUEST-1',
                'val_id' => 'VAL-1',
                'amount' => '1.00',
                'currency' => 'BDT',
            ], 200),
        ]);
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->get(route('payment.initiate', $ticket->uuid));

        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.success'), ['tran_id' => $tranId, 'val_id' => 'VAL-1'])
            ->assertRedirect(route('tickets.public.failed'));

        $this->assertDatabaseMissing('tickets', ['uuid' => $ticket->uuid]);
    }

    public function test_failed_payment_removes_the_registration_entirely(): void
    {
        $this->fakeGateway([
            '*/validationserverAPI.php*' => Http::response([
                'status' => 'INVALID',
                'tran_id' => 'TC-GUEST-1',
            ], 200),
        ]);
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        $this->get(route('payment.initiate', $ticket->uuid));
        $tranId = data_get($ticket->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.success'), ['tran_id' => $tranId, 'val_id' => 'VAL-1'])
            ->assertRedirect(route('tickets.public.failed'));

        $this->assertDatabaseMissing('tickets', ['uuid' => $ticket->uuid]);
    }

    public function test_a_replayed_payment_cannot_confirm_another_ticket(): void
    {
        $this->fakeGateway([
            '*/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => 'TC-OTHER-99999999',
                'val_id' => 'VAL-X',
                'amount' => '100.00',
                'currency' => 'BDT',
            ], 200),
        ]);
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        // Guess the ticket id from the order-number format; the random suffix
        // and the real transaction do not match.
        $forged = 'TC-'.$ticket->id.'-AAAAAAAA';

        $this->post(route('payment.success'), ['tran_id' => $forged, 'val_id' => 'VAL-X'])
            ->assertRedirect(route('tickets.public.failed'));

        $this->assertDatabaseHas('tickets', [
            'uuid' => $ticket->uuid,
            'status' => 'reserved',
        ]);
    }

    public function test_a_previous_checkout_reference_still_resolves_the_ticket(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        $service = app(PaymentService::class);

        $this->assertSame(
            $ticket->id,
            $service->findTicketByOrderNumber('TC-'.$ticket->id.'-ABCD1234')?->id
        );
    }

    public function test_free_event_issues_the_ticket_without_payment(): void
    {
        Queue::fake();
        $event = $this->makeEvent(['category_price' => 0]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))
            ->assertRedirect(route('tickets.public.success', [
                'uuid' => Ticket::where('event_id', $event->id)->firstOrFail()->uuid,
            ]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('confirmed', $ticket->status);
        $this->assertSame('0.00', $ticket->price);
        $this->assertNull($ticket->reserved_until);
        $this->assertNotNull($ticket->approved_at);
        $this->assertNull($ticket->user_id);

        // No payment asked — the ticket email is queued, not rendered inline.
        Queue::assertPushed(SendTicketEmail::class, fn ($job) => $job->ticketUuid === $ticket->uuid);
    }

    public function test_queued_ticket_email_sends_without_a_new_payment(): void
    {
        Notification::fake();
        $event = $this->makeEvent(['category_price' => 0]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        (new SendTicketEmail($ticket->uuid))->handle(app(TicketService::class));

        Notification::assertSentOnDemand(TicketConfirmation::class);
        $this->assertTrue(Storage::disk('public')->exists('tickets/'.$ticket->uuid.'.pdf'));
    }

    public function test_a_failed_gateway_session_keeps_the_registration_for_retry(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        // A gateway that could not be reached is not a cancellation: the seat
        // and voucher stay held and the guest is offered a one-tap retry.
        $this->get(route('payment.initiate', $ticket->uuid))
            ->assertRedirect(route('tickets.public.failed'))
            ->assertSessionHas('flash.retry_url', route('payment.initiate', $ticket->uuid));

        $this->assertDatabaseHas('tickets', ['uuid' => $ticket->uuid, 'status' => 'reserved']);
    }

    public function test_abandoned_reservations_are_pruned(): void
    {
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event));
        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();

        // Simulate the 2-hour payment window lapsing.
        $ticket->forceFill(['reserved_until' => now()->subMinute()])->save();

        $this->artisan('tickets:prune-abandoned')->assertSuccessful();

        $this->assertDatabaseMissing('tickets', ['uuid' => $ticket->uuid]);
        $this->assertSame(0, Customer::count());
        $this->assertSame(1, Customer::withTrashed()->count());
    }

    public function test_an_attendee_who_still_has_tickets_is_kept_when_one_is_discarded(): void
    {
        $this->fakeGateway();
        $eventA = $this->makeEvent();
        $eventB = $this->makeEvent();

        $this->post(route('events.public.register.store', $eventA->uuid), $this->payload($eventA));
        $this->post(route('events.public.register.store', $eventB->uuid), $this->payload($eventB));

        $this->assertSame(1, Customer::count());

        $abandoned = Ticket::where('event_id', $eventB->id)->firstOrFail();
        $this->get(route('payment.initiate', $abandoned->uuid));
        $tranId = data_get($abandoned->fresh()->metadata, 'payment.tran_id');

        $this->post(route('payment.cancel'), ['tran_id' => $tranId]);

        // The surviving ticket keeps the attendee on the list.
        $this->assertDatabaseMissing('tickets', ['uuid' => $abandoned->uuid]);
        $this->assertSame(1, Ticket::count());
        $this->assertSame(1, Customer::count());
        $this->assertSame(0, Customer::onlyTrashed()->count());
    }

    public function test_nationality_is_required_and_saved_on_customer_and_ticket(): void
    {
        Nationality::firstOrCreate(['code' => 'BGD'], ['name' => 'Bangladesh']);
        $event = $this->makeEvent();

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event, ['nationality' => 'USA']))
            ->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('USA', $ticket->customer->nationality);
    }

    public function test_registration_without_nationality_is_rejected(): void
    {
        Nationality::firstOrCreate(['code' => 'BGD'], ['name' => 'Bangladesh']);
        $event = $this->makeEvent();

        $payload = $this->payload($event);
        unset($payload['nationality']);

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $payload)
            ->assertSessionHasErrors('nationality');

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_unknown_nationality_code_is_rejected(): void
    {
        Nationality::firstOrCreate(['code' => 'BGD'], ['name' => 'Bangladesh']);
        $event = $this->makeEvent();

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $this->payload($event, ['nationality' => 'XXX']))
            ->assertSessionHasErrors('nationality');

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_registration_page_offers_all_nationalities(): void
    {
        Nationality::firstOrCreate(['code' => 'BGD'], ['name' => 'Bangladesh']);
        $event = $this->makeEvent();

        $this->get(route('events.public.register', $event->uuid))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Public/Register')
                ->where('event.nationalities', function ($list) {
                    $codes = collect($list)->pluck('code')->all();

                    return in_array('BGD', $codes, true)
                        && collect($list)->where('code', 'BGD')->first()['name'] === 'Bangladesh';
                })
            );
    }
}
