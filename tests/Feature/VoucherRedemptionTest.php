<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Ticket;
use App\Models\Voucher;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoucherRedemptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(\Database\Seeders\NationalitySeeder::class);
    }

    private function makeEvent(): Event
    {
        $event = Event::factory()->create([
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
        ]);
        $cat = \App\Models\GuestCategory::create([
            'name' => 'General '.\Illuminate\Support\Str::random(6),
            'slug' => 'general-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)),
            'is_active' => true,
        ]);
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => 200]);
        $event->default_category_id = $cat->id;

        return $event;
    }

    private function makeVoucher(array $overrides = []): Voucher
    {
        return Voucher::create(array_merge([
            'code' => 'TEST15',
            'discount_percent' => 15,
            'max_uses' => 10,
            'used_count' => 0,
            'is_active' => true,
        ], $overrides));
    }

    private function guestPayload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Guest User',
            'email' => 'guest@example.com',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'guest_category_id' => $event->default_category_id,
        ], $overrides);
    }

    public function test_partial_discount_is_applied_and_usage_recorded(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher();

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'test15',
        ]))->assertRedirect(route('payment.initiate', ['uuid' => Ticket::where('event_id', $event->id)->first()->uuid]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('170.00', $ticket->price);
        $this->assertSame('30.00', $ticket->discount_amount);
        $this->assertSame($voucher->id, $ticket->voucher_id);
        $this->assertSame('reserved', $ticket->status);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_a_discarded_checkout_refunds_the_voucher_use(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(); // 15% — leaves a remaining amount to pay.

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'TEST15',
        ]))->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('reserved', $ticket->status);
        $this->assertSame(1, $voucher->fresh()->used_count);

        app(\App\Services\GuestRegistrationService::class)->discardPendingPayment($ticket);

        $this->assertSame(0, $voucher->fresh()->used_count);
        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_full_discount_books_without_payment_gateway(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(['code' => 'FREE100', 'discount_percent' => 100, 'max_uses' => 5]);

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'FREE100',
        ]))->assertRedirect(route('tickets.public.success', ['uuid' => Ticket::where('event_id', $event->id)->first()->uuid]));

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('0.00', $ticket->price);
        $this->assertSame('confirmed', $ticket->status);
        $this->assertNotNull($ticket->approved_at);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_usage_cap_is_enforced(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(['code' => 'ONCE', 'discount_percent' => 100, 'max_uses' => 1]);

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'ONCE',
        ]))->assertRedirect();

        $this->assertSame(1, $voucher->fresh()->used_count);

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
                'voucher_code' => 'ONCE',
            ]))
            ->assertRedirect(route('events.public.show', $event->uuid));

        $this->assertSame(1, $voucher->fresh()->used_count);
        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
    }

    public function test_invalid_voucher_is_rejected(): void
    {
        $event = $this->makeEvent();

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
                'voucher_code' => 'NOPE',
            ]))
            ->assertRedirect(route('events.public.show', $event->uuid));

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
    }

    public function test_listed_email_can_use_a_restricted_voucher(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(['code' => 'STAFF50', 'discount_percent' => 50]);
        $voucher->emails()->create(['email' => 'guest@example.com']);

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'STAFF50',
        ]))->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('100.00', $ticket->price);
        $this->assertSame($voucher->id, $ticket->voucher_id);
    }

    public function test_other_emails_cannot_use_a_restricted_voucher(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(['code' => 'STAFF50', 'discount_percent' => 50]);
        $voucher->emails()->create(['email' => 'staff@example.com']);

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
                'voucher_code' => 'STAFF50',
            ]))
            ->assertRedirect(route('events.public.show', $event->uuid));

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
        $this->assertSame(0, $voucher->fresh()->used_count);
    }

    public function test_email_match_is_case_insensitive(): void
    {
        $event = $this->makeEvent();
        $voucher = $this->makeVoucher(['code' => 'STAFF50', 'discount_percent' => 100, 'max_uses' => 5]);
        $voucher->emails()->create(['email' => 'GUEST@EXAMPLE.COM']);

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'voucher_code' => 'STAFF50',
        ]))->assertRedirect();

        $this->assertSame(1, Ticket::where('event_id', $event->id)->count());
    }

    public function test_email_list_is_normalized_and_clearable(): void
    {
        $voucher = Voucher::create([
            'code' => 'SYNC1',
            'discount_percent' => 10,
            'max_uses' => 5,
            'used_count' => 0,
            'is_active' => true,
        ]);

        app(\App\Services\VoucherService::class)->syncEmails($voucher, ['A@x.com', 'a@X.com ', 'not-an-email', 'b@y.com']);

        $this->assertEqualsCanonicalizing(['a@x.com', 'b@y.com'], $voucher->fresh()->emails->pluck('email')->all());
        $this->assertTrue($voucher->fresh()->isEmailRestricted());

        app(\App\Services\VoucherService::class)->syncEmails($voucher, []);

        $this->assertFalse($voucher->fresh()->isEmailRestricted());
        $this->assertTrue($voucher->fresh()->allowsEmail('anyone@example.com'));
    }

    public function test_a_category_restricted_voucher_only_works_for_its_categories(): void
    {
        $event = $this->makeEvent();
        $student = \App\Models\GuestCategory::create([
            'name' => 'Student '.Str::random(5),
            'slug' => 'student-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $professional = \App\Models\GuestCategory::create([
            'name' => 'Professional '.Str::random(5),
            'slug' => 'professional-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $event->categoryPrices()->create(['guest_category_id' => $student->id, 'price' => 200]);
        $event->categoryPrices()->create(['guest_category_id' => $professional->id, 'price' => 200]);

        $voucher = $this->makeVoucher(['code' => 'STUDENT50', 'discount_percent' => 50]);
        $voucher->guestCategories()->sync([$student->id]);

        $this->checkVoucher($event, [
            'voucher_code' => 'STUDENT50',
            'guest_category_id' => $student->id,
        ])->assertOk()->assertJsonPath('valid', true);

        $this->checkVoucher($event, [
            'voucher_code' => 'STUDENT50',
            'guest_category_id' => $professional->id,
        ])->assertOk()->assertJsonPath('valid', false);

        $this->checkVoucher($event, [
            'voucher_code' => 'STUDENT50',
        ])->assertOk()->assertJsonPath('valid', false);
    }

    public function test_a_category_restricted_voucher_is_rejected_at_checkout_for_another_category(): void
    {
        $event = $this->makeEvent();
        $student = \App\Models\GuestCategory::create([
            'name' => 'Student '.Str::random(5),
            'slug' => 'student-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $professional = \App\Models\GuestCategory::create([
            'name' => 'Professional '.Str::random(5),
            'slug' => 'professional-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $event->categoryPrices()->create(['guest_category_id' => $student->id, 'price' => 200]);
        $event->categoryPrices()->create(['guest_category_id' => $professional->id, 'price' => 200]);

        $voucher = $this->makeVoucher(['code' => 'STUDENT50', 'discount_percent' => 50]);
        $voucher->guestCategories()->sync([$student->id]);

        $this->from(route('events.public.show', $event->uuid))
            ->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
                'guest_category_id' => $professional->id,
                'voucher_code' => 'STUDENT50',
            ]))
            ->assertRedirect(route('events.public.show', $event->uuid));

        $this->assertSame(0, Ticket::where('event_id', $event->id)->count());
        $this->assertSame(0, $voucher->fresh()->used_count);

        $this->post(route('events.public.register.store', $event->uuid), $this->guestPayload($event, [
            'guest_category_id' => $student->id,
            'voucher_code' => 'STUDENT50',
        ]))->assertRedirect();

        $ticket = Ticket::where('event_id', $event->id)->firstOrFail();
        $this->assertSame('100.00', $ticket->price);
        $this->assertSame($voucher->id, $ticket->voucher_id);
        $this->assertSame(1, $voucher->fresh()->used_count);
    }

    public function test_admin_can_create_and_reopen_a_category_restricted_voucher(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = \App\Models\User::factory()->create([
            'role_id' => \App\Models\Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $student = \App\Models\GuestCategory::create([
            'name' => 'Student '.Str::random(5),
            'slug' => 'student-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);
        $professional = \App\Models\GuestCategory::create([
            'name' => 'Professional '.Str::random(5),
            'slug' => 'professional-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        $event = $this->makeEvent();

        $this->actingAs($admin)->post('/vouchers', [
            'event_id' => $event->id,
            'code' => 'TWO-CATS',
            'discount_percent' => 20,
            'max_uses' => 5,
            'is_active' => true,
            'emails' => [],
            'category_ids' => [$student->id, $professional->id],
        ])->assertRedirect(route('vouchers.index'));

        $voucher = Voucher::where('code', 'TWO-CATS')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$student->id, $professional->id],
            $voucher->guestCategories()->pluck('guest_categories.id')->all()
        );

        $this->actingAs($admin)->patch("/vouchers/{$voucher->uuid}", [
            'category_ids' => [],
        ])->assertRedirect(route('vouchers.index'));

        $this->assertFalse($voucher->fresh()->isCategoryRestricted());
        $this->assertTrue($voucher->fresh()->allowsCategory($professional->id));
    }

    public function test_admin_can_view_a_voucher_email_list(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = \App\Models\User::factory()->create([
            'role_id' => \App\Models\Role::where('name', 'super-admin')->value('id'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $voucher = $this->makeVoucher(['code' => 'LIST1']);
        $voucher->emails()->createMany([['email' => 'a@x.com'], ['email' => 'b@y.com']]);

        $this->actingAs($admin)
            ->getJson(route('vouchers.emails', $voucher->uuid))
            ->assertOk()
            ->assertJson(['code' => 'LIST1', 'emails' => ['a@x.com', 'b@y.com']]);
    }

    public function test_guests_cannot_view_voucher_email_lists(): void
    {
        $voucher = $this->makeVoucher(['code' => 'LIST2']);

        $this->getJson(route('vouchers.emails', $voucher->uuid))->assertUnauthorized();
    }

    private function checkVoucher(Event $event, array $overrides = [])
    {
        return $this->postJson(route('events.public.check-voucher', $event->uuid), array_merge([
            'voucher_code' => '',
            'email' => 'guest@example.com',
        ], $overrides));
    }

    public function test_live_check_accepts_a_matching_email_combo_with_total(): void
    {
        $event = $this->makeEvent();
        $cat = \App\Models\GuestCategory::create(['name' => 'LC', 'slug' => 'lc-live']);
        $event->categoryPrices()->create(['guest_category_id' => $cat->id, 'price' => 200]);
        $this->makeVoucher(['code' => 'LIVE25', 'discount_percent' => 25])->emails()
            ->create(['email' => 'guest@example.com']);

        $this->checkVoucher($event, ['voucher_code' => 'LIVE25', 'guest_category_id' => $cat->id])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'code' => 'LIVE25',
                'discount_percent' => 25.0,
                'discount_amount' => 50.0,
                'total' => 150.0,
            ]);
    }

    public function test_live_check_rejects_other_emails_and_capped_vouchers(): void
    {
        $event = $this->makeEvent();
        $this->makeVoucher(['code' => 'MAILONLY', 'discount_percent' => 10])->emails()
            ->create(['email' => 'staff@example.com']);
        $this->makeVoucher(['code' => 'CAPPED', 'discount_percent' => 10, 'max_uses' => 1, 'used_count' => 1]);

        $this->checkVoucher($event, ['voucher_code' => 'MAILONLY'])
            ->assertOk()
            ->assertJson([
                'valid' => false,
                'message' => "This voucher isn't valid for guest@example.com. Use the email it was issued to.",
            ]);

        $this->checkVoucher($event, ['voucher_code' => 'CAPPED'])
            ->assertOk()
            ->assertJson([
                'valid' => false,
                'message' => 'This voucher has reached its max limit — please try a different voucher.',
            ]);

        $this->checkVoucher($event, ['voucher_code' => 'NOPE'])
            ->assertOk()
            ->assertJson(['valid' => false]);
    }

    public function test_live_check_accepts_open_vouchers_for_any_email(): void
    {
        $event = $this->makeEvent();
        $this->makeVoucher(['code' => 'OPEN10', 'discount_percent' => 10]);

        $this->checkVoucher($event, ['voucher_code' => 'OPEN10'])
            ->assertOk()
            ->assertJsonPath('valid', true);
    }
}