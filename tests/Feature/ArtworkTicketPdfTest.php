<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventGuestCategory;
use App\Models\GuestCategory;
use App\Models\Ticket;
use App\Services\PdfTicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArtworkTicketPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_designed_ticket_artwork_renders_a_pdf(): void
    {
        $this->assertFileExists(public_path('ticket-new.jpeg'));
        $this->assertFileDoesNotExist(public_path('ticket.jpeg'));
        $this->assertSame('ticket-new.jpeg', config('event.ticket_artwork'));

        $event = Event::factory()->create([
            'title' => 'BCS ICT Fest 2026',
            'status' => 'published',
            'registration_deadline' => now()->addDays(5),
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
        ]);

        $category = GuestCategory::create([
            'name' => 'Student '.Str::random(4),
            'slug' => 'student-'.Str::lower(Str::random(6)),
            'is_active' => true,
        ]);

        EventGuestCategory::create([
            'event_id' => $event->id,
            'guest_category_id' => $category->id,
            'price' => 500,
            'benefits' => [
                'gift_pack' => true,
                'tshirt' => true,
                'meals' => true,
                'program_access' => 'selected',
                'vip_dinner' => false,
                'note' => null,
            ],
        ]);

        $customer = Customer::factory()->create([
            'first_name' => 'Arif',
            'last_name' => 'Rahman',
            'phone' => '01712345678',
            'nationality' => 'BGD',
            'tshirt_size' => 'L',
        ]);

        $ticket = Ticket::factory()->confirmed()->create([
            'event_id' => $event->id,
            'customer_id' => $customer->id,
            'guest_category_id' => $category->id,
            'price' => 500,
            'registered_at' => now(),
        ]);

        $pdf = app(PdfTicketService::class)->generate($ticket);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(10000, strlen($pdf));
    }

    public function test_a_cached_pdf_older_than_the_ticket_design_is_rebuilt(): void
    {
        $ticket = Ticket::factory()->confirmed()->create();
        $path = 'tickets/'.$ticket->uuid.'.pdf';
        $disk = Storage::disk('public');
        $disk->put($path, '%PDF-1.4 stale');

        $full = $disk->path($path);
        touch($full, time() - 86400);

        $service = app(\App\Services\TicketService::class);

        $this->assertNull($service->getTicketPdfPath($ticket));

        touch($full, time() + 10);

        $this->assertSame($path, $service->getTicketPdfPath($ticket));

        $disk->delete($path);
    }
}
