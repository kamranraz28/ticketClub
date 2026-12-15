<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Ticket;
use Database\Seeders\NationalitySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Tests\TestCase;

class SslCommerzFlowTest extends TestCase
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

    public function test_paid_registration_redirects_through_the_gateway(): void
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
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => 100]);

        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'tran_id' => 'TC-TEST-1',
                'sessionkey' => 'abc',
                'GatewayPageURL' => 'https://securepay.sslcommerz.com/gwprocess/v4/checkout?token=abc',
            ], 200),
        ]);

        $this->post(route('events.public.register.store', $event->uuid), [
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $cat->id,
        ])->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('reserved', $ticket->status);

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => Inertia::getVersion(),
        ])
            ->get(route('payment.initiate', $ticket->uuid))
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://securepay.sslcommerz.com/gwprocess/v4/checkout?token=abc');

        Http::assertSent(function ($request) use ($ticket) {
            $tranId = (string) ($request['tran_id'] ?? '');

            return str_contains($request->url(), 'gwprocess/v4/api.php')
                && preg_match('/^TC-'.$ticket->id.'-[A-Z0-9]{8}$/', $tranId) === 1
                && strlen($tranId) <= 30
                && $request['total_amount'] === '100.00'
                && $request['currency'] === 'BDT'
                && $request['store_id'] === 'test-store'
                && $request['success_url'] === route('payment.success')
                && $request['fail_url'] === route('payment.fail')
                && $request['cancel_url'] === route('payment.cancel')
                && $request['ipn_url'] === 'https://ticketclub.my/payment/ipn'
                && $request['value_a'] === $ticket->uuid;
        });
    }
}
