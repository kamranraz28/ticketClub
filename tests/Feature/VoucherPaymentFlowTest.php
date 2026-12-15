<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Models\Voucher;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Tests\TestCase;

class VoucherPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(NationalitySeeder::class);

        config([
            'sslcommerz.store_id' => 'test-store',
            'sslcommerz.store_password' => 'test-password',
            'sslcommerz.ipn_url' => 'https://ticketclub.my/payment/ipn',
        ]);
    }

    private function makeEvent(): Event
    {
        $event = Event::factory()->create([
            'status' => 'published',
            'registration_deadline' => now()->addDays(2),
            'start_date' => now()->addDays(5),
            'end_date' => now()->addDays(6),
        ]);
        $cat = GuestCategory::create([
            'name' => 'General '.Str::random(6),
            'slug' => 'general-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => 500]);
        $event->default_category_id = $cat->id;

        Voucher::create([
            'code' => 'HALF50',
            'discount_percent' => 50,
            'max_uses' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        return $event;
    }

    private function payload(Event $event): array
    {
        return [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $event->default_category_id,
            'voucher_code' => 'half50',
        ];
    }

    public function test_partial_voucher_still_redirects_to_the_gateway_with_the_discounted_amount(): void
    {
        $event = $this->makeEvent();

        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'tran_id' => 'TC-TEST-1',
                'sessionkey' => 'abc',
                'GatewayPageURL' => 'https://securepay.sslcommerz.com/gwprocess/v4/checkout?token=abc',
            ], 200),
        ]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))
            ->assertRedirect(route('payment.initiate', ['uuid' => Ticket::where('event_id', $event->id)->first()->uuid]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('reserved', $ticket->status);
        $this->assertSame('250.00', $ticket->price);

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => Inertia::getVersion(),
        ])
            ->get(route('payment.initiate', $ticket->uuid))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://securepay.sslcommerz.com/gwprocess/v4/checkout?token=abc');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'gwprocess/v4/api.php')
                && $request['total_amount'] === '250.00';
        });
    }

    public function test_a_deep_voucher_below_the_gateway_minimum_makes_the_pass_free(): void
    {
        $event = $this->makeEvent();
        Voucher::where('code', 'HALF50')->delete();
        Voucher::create([
            'code' => 'KAMRAN',
            'discount_percent' => 99,
            'max_uses' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        Http::fake();

        $this->post(route('events.public.register.store', $event->uuid), [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $event->default_category_id,
            'voucher_code' => 'KAMRAN',
        ])->assertRedirect(route('tickets.public.success', ['uuid' => Ticket::where('event_id', $event->id)->first()->uuid]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('0.00', $ticket->price);
        $this->assertSame('confirmed', $ticket->status);
        $this->assertNotNull($ticket->approved_at);

        // No gateway call — the remainder (BDT 5) is below the minimum.
        Http::assertNothingSent();
    }

    public function test_the_voucher_preview_reports_free_when_the_remainder_is_below_the_minimum(): void
    {
        $event = $this->makeEvent();
        Voucher::where('code', 'HALF50')->delete();
        Voucher::create([
            'code' => 'KAMRAN',
            'discount_percent' => 99,
            'max_uses' => 10,
            'used_count' => 0,
            'is_active' => true,
        ]);

        $this->postJson(route('events.public.check-voucher', $event->uuid), [
            'voucher_code' => 'KAMRAN',
            'email' => 'guest@example.com',
            'guest_category_id' => $event->default_category_id,
        ])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('total', 0)
            ->assertJsonPath('message', 'Voucher applied — your pass is now free.');
    }

    public function test_a_failed_gateway_session_keeps_the_reservation_and_offers_a_retry(): void
    {
        $event = $this->makeEvent();

        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([], 500),
        ]);

        $this->post(route('events.public.register.store', $event->uuid), $this->payload($event))->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('reserved', $ticket->status);

        $this->get(route('payment.initiate', $ticket->uuid))
            ->assertRedirect(route('tickets.public.failed'))
            ->assertSessionHas('flash.retry_url', route('payment.initiate', $ticket->uuid));

        // The seat and the voucher are still held, and the session call retried once.
        $this->assertSame('reserved', $ticket->fresh()->status);
        $this->assertSame(1, Voucher::where('code', 'HALF50')->first()->used_count);
        Http::assertSentCount(2);
    }
}
