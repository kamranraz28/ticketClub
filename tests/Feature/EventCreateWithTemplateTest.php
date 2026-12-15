<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class EventCreateWithTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_event_with_template_and_qr_position(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();

        $tmp = tempnam(sys_get_temp_dir(), 'tpl') . '.pdf';
        $fpdf = new \FPDF('P', 'mm', 'A4');
        $fpdf->AddPage();
        $fpdf->SetFont('Helvetica', 'B', 14);
        $fpdf->Text(60, 100, 'TEST TICKET');
        file_put_contents($tmp, $fpdf->Output('S'));

        $response = $this->actingAs($user)->post('/events', [
            'title' => 'Template Event ' . Str::random(5),
            'description' => 'Test description',
            'event_type' => 'live',
            'venue_name' => 'Test Venue',
            'max_capacity' => '100',
            'start_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'end_date' => now()->addWeek()->addHours(4)->format('Y-m-d\TH:i'),
            'registration_deadline' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'draft',
            'ticket_template' => new \Illuminate\Http\UploadedFile($tmp, 'template.pdf', 'application/pdf', null, true),
            'qr_x' => '140.5',
            'qr_y' => '180.2',
            'qr_size' => '35',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $event = Event::where('title', 'like', 'Template Event %')->first();
        $this->assertNotNull($event, 'Event was not created.');
        $this->assertNotNull($event->ticket_template_path, 'Template path not saved.');
        $this->assertSame(140.5, (float) $event->qr_x);
        $this->assertSame(180.2, (float) $event->qr_y);
        $this->assertSame(35.0, (float) $event->qr_size);
        $this->assertFileExists(storage_path('app/public/' . $event->ticket_template_path));
    }

    public function test_creates_event_without_template(): void
    {
        $this->seed();
        $user = User::where('email', 'superadmin@synergyinterface.com')->firstOrFail();

        $response = $this->actingAs($user)->post('/events', [
            'title' => 'No Template Event ' . Str::random(5),
            'description' => 'Test',
            'event_type' => 'virtual',
            'start_date' => now()->addWeek()->format('Y-m-d\TH:i'),
            'end_date' => now()->addWeek()->addHours(4)->format('Y-m-d\TH:i'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $event = Event::where('title', 'like', 'No Template Event %')->first();
        $this->assertNotNull($event);
        $this->assertNull($event->ticket_template_path);
        // Capacity is optional; absent means uncapped, not zero.
        $this->assertNull($event->max_capacity);
        $this->assertFalse($event->isFull());
    }
}