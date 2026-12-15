<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\GuestCategory;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BcsIctFest2026Seeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/bcs-ict-fest-2026.php';

        $owner = User::query()->orderBy('id')->first()
            ?? User::factory()->create([
                'name' => 'BCS ICT Fest Organiser',
                'email' => 'organiser@bcsictfest.com',
                'password' => bcrypt('password'),
            ]);

        $event = $this->seedEvent($data['event'], $owner);
        $this->seedTicketCategories($event);
        $this->seedBanner($event, $data['event']['banner_source'] ?? null);
        $venues = $this->seedVenues($data['venues']);
        $modules = $this->seedModules($event, $data['modules']);
        $count = $this->seedSessions($event, $data['sessions'], $venues, $modules);
        $this->seedPreEvent($event, $data['pre_event'], $modules);

        $this->command?->newLine();
        $this->command?->info("BCS ICT Fest 2026 installed: 1 event, {$venues->count()} halls, {$modules->count()} modules, {$count} scheduled slots.");
    }

    /**
     * Install the event banner from a file in public/.
     *
     * `banner_image` stores a path on the `public` disk, which is what every
     * consumer resolves as `/storage/{path}`. The source PNG is 2.2 MB, which
     * is both over the admin form's own 2 MB banner limit and far too heavy for
     * a card image on a phone, so it is re-encoded once into a web-sized JPEG.
     * Re-running is a no-op unless the source file is newer.
     */
    protected function seedBanner(Event $event, ?string $source): void
    {
        // Never overwrite a banner the admin set through the event form —
        // re-seeding must keep the existing image.
        if ($event->banner_image) {
            return;
        }

        if (! $source) {
            return;
        }

        $sourcePath = public_path(ltrim($source, '/'));

        if (! is_file($sourcePath)) {
            $this->command?->warn("Banner source not found, skipping: {$source}");

            return;
        }

        $target = 'events/banners/bcs-ict-fest-2026.jpg';
        $disk = Storage::disk('public');

        // Rebuild when the source is missing or has been edited since.
        if ($disk->exists($target) && $disk->lastModified($target) >= filemtime($sourcePath)) {
            $event->update(['banner_image' => $target]);

            return;
        }

        if (! extension_loaded('gd')) {
            $this->command?->warn('GD is unavailable; falling back to the original PNG.');

            $target = 'events/banners/bcs-ict-fest-2026.png';
            $disk->put($target, file_get_contents($sourcePath));
            $event->update(['banner_image' => $target]);

            return;
        }

        $image = imagecreatefromstring(file_get_contents($sourcePath));
        $width = imagesx($image);
        $height = imagesy($image);

        // Cap the long edge: the widest layout that shows the banner is the
        // event detail hero, so anything beyond this is wasted bandwidth.
        $maxWidth = 1600;
        if ($width > $maxWidth) {
            $height = (int) round($height * ($maxWidth / $width));
            $width = $maxWidth;
        }

        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        imagedestroy($image);

        ob_start();
        imagejpeg($canvas, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($canvas);

        $disk->put($target, $bytes);
        $event->update(['banner_image' => $target]);

        $this->command?->info(sprintf(
            'Banner installed: %s (%s, %d KB).',
            $target,
            $width.'x'.$height,
            (int) round(strlen($bytes) / 1024)
        ));
    }

    protected function seedEvent(array $row, User $owner): Event
    {
        $event = Event::withTrashed()->firstOrNew(['slug' => $row['slug']]);

        // `banner_source` is a seeder-only pointer to the artwork file, not a
        // column, so strip it before mass assignment.
        $event->fill(\Illuminate\Support\Arr::except($row, ['banner_source']))->fill([
            'uuid' => $event->uuid ?: (string) \Illuminate\Support\Str::uuid(),
            'created_by' => $event->created_by ?: $owner->id,
        ]);

        if ($event->trashed()) {
            $event->restore();
        }

        $event->save();

        return $event;
    }

    /**
     * The three published passes and their caps/benefits. Prices and caps are
     * still editable in the admin panel; this is only the install default.
     */
    protected function seedTicketCategories(Event $event): void
    {
        $categories = GuestCategory::whereIn('slug', ['student', 'professional', 'vip'])
            ->get()
            ->keyBy('slug');

        $rows = [
            'student' => [
                'price' => 500,
                'capacity' => 2000,
                'benefits' => [
                    'gift_pack' => true,
                    'tshirt' => true,
                    'meals' => true,
                    'program_access' => 'selected',
                    'vip_dinner' => false,
                    'note' => 'Some programs are reserved for professionals and are not included in student access.',
                ],
            ],
            'professional' => [
                'price' => 2500,
                'capacity' => 800,
                'benefits' => [
                    'gift_pack' => true,
                    'tshirt' => true,
                    'meals' => true,
                    'program_access' => 'all',
                    'vip_dinner' => false,
                    'note' => null,
                ],
            ],
            'vip' => [
                'price' => 10000,
                'capacity' => 200,
                'benefits' => [
                    'gift_pack' => true,
                    'tshirt' => true,
                    'meals' => true,
                    'program_access' => 'all',
                    'vip_dinner' => true,
                    'note' => null,
                ],
            ],
        ];

        foreach ($rows as $slug => $row) {
            $category = $categories->get($slug);

            if (! $category) {
                continue;
            }

            $event->categoryPrices()->firstOrCreate(
                ['guest_category_id' => $category->id],
                $row
            );
        }
    }

    /**
     * @return \Illuminate\Support\Collection<string, Venue>
     */
    protected function seedVenues(array $rows)
    {
        $venues = collect();

        foreach ($rows as $row) {
            $venue = Venue::firstOrNew(['slug' => $row['slug']]);
            $venue->fill($row)->save();
            $venues->put($row['slug'], $venue);
        }

        return $venues;
    }

    /**
     * @return \Illuminate\Support\Collection<string, EventModule>
     */
    protected function seedModules(Event $event, array $rows)
    {
        $modules = collect();

        foreach ($rows as $row) {
            $module = EventModule::firstOrNew([
                'event_id' => $event->id,
                'slug' => $row['slug'],
            ]);
            $module->fill(\Illuminate\Support\Arr::except($row, ['price']))->save();
            $modules->put($row['slug'], $module);
        }

        return $modules;
    }

    protected function seedSessions(Event $event, array $rows, $venues, $modules): int
    {
        $created = 0;

        foreach ($rows as $index => $row) {
            $venue = $venues->get(\Illuminate\Support\Str::slug($row['hall']));
            $module = $row['module'] ? $this->moduleByCode($modules, $row['module']) : null;

            $start = Carbon::parse($row['date'].' '.$row['start']);
            $end = Carbon::parse($row['date'].' '.$row['end']);

            $attributes = [
                'event_id' => $event->id,
                'module_id' => $module?->id,
                'venue_id' => $venue?->id,
                'hall' => $row['hall'],
                'hall_capacity' => $venue?->capacity,
                'session_date' => $row['date'],
                'slot' => $row['slot'],
                'access' => $row['access'],
                'sort_order' => $index,
            ];

            // Identity is the *slot position*, not the mutable payload. Keying on
            // session_date (as an earlier version did) meant that shifting the
            // fest dates inserted a brand-new row per slot instead of updating
            // the existing one, which is how the duplicated CTF/Olympiad rows
            // appeared. Title + hall + date + start is stable across re-runs and
            // still distinguishes the three daily "Rotational Lunch Service"
            // rows, which share a title and hall but not a date.
            $session = EventSession::where('event_id', $event->id)
                ->where('title', $row['title'])
                ->where('hall', $row['hall'])
                ->whereDate('session_date', $row['date'])
                ->whereTime('start_time', $start->format('H:i:s'))
                ->orderBy('id')
                ->first() ?? new EventSession(['title' => $row['title']]);

            $session->fill($attributes);
            $session->title = $row['title'];
            $session->location = $row['hall'];
            $session->start_time = $start;
            $session->end_time = $end;
            $session->save();

            $created++;
        }

        $this->dedupe($event, $rows);

        return $created;
    }

    /**
     * Collapse any duplicate rows left behind by earlier seeder versions.
     *
     * Kept deliberately conservative: a row is only removed when another row
     * carries an identical title, hall, date and start time. Two sessions in
     * *different* halls that happen to share a title (for example "Presentations
     * on Education, Careers & Social Impact" running in parallel in Carnival
     * Hall and Windy Town) are both legitimate and are always kept.
     */
    protected function dedupe(Event $event, array $rows): void
    {
        $seen = [];

        foreach ($rows as $row) {
            $key = $row['title'].'|'.$row['hall'].'|'.$row['date'].'|'.$row['start'];
            $seen[$key] = true;
        }

        $keep = [];

        foreach (EventSession::where('event_id', $event->id)->orderBy('id')->get() as $session) {
            $key = $session->title.'|'.$session->hall.'|'
                .Carbon::parse($session->session_date)->toDateString().'|'
                .Carbon::parse($session->start_time)->format('H:i');

            if (! isset($seen[$key])) {
                // Not in the data file: a stale row from a previous run whose
                // date or title has since changed.
                $session->delete();

                continue;
            }

            if (isset($keep[$key])) {
                $session->delete();

                continue;
            }

            $keep[$key] = true;
        }
    }

    /**
     * Online / divisional activity that happens outside BCFCC.
     *
     * Each row is a single logical activity, so title + hall identifies it
     * without a date. These all sit before the fest days, which is what keeps
     * them out of the venue grid and in the "Before the fest" list.
     */
    protected function seedPreEvent(Event $event, array $rows, $modules): void
    {
        $keep = [];

        foreach ($rows as $index => $row) {
            $module = $this->moduleByCode($modules, $row['module']);

            $attributes = [
                'event_id' => $event->id,
                'module_id' => $module?->id,
                'venue_id' => null,
                'hall' => $row['hall'],
                'hall_capacity' => null,
                'session_date' => Carbon::parse($row['start_time'])->toDateString(),
                'slot' => $row['slot'],
                'access' => $row['access'],
                'description' => $row['description'],
                'location' => $row['hall'],
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'sort_order' => $index,
            ];

            $session = EventSession::where('event_id', $event->id)
                ->where('title', $row['title'])
                ->where('hall', $row['hall'])
                ->orderBy('id')
                ->first() ?? new EventSession(['title' => $row['title']]);

            $session->fill($attributes);
            $session->title = $row['title'];
            $session->save();

            $keep[] = $session->id;
        }

        // Drop earlier copies of the same pre-event activity. An earlier version
        // keyed on session_date, so re-running after a date change left a second
        // CTF row and a second Olympiad row behind, which is why both appeared
        // twice in the "Before the fest" section.
        EventSession::where('event_id', $event->id)
            ->whereNotIn('id', $keep)
            ->whereNotNull('venue_id')
            ->where(fn ($q) => $q->where('hall', 'Online')
                ->orWhere('hall', 'like', 'Academic Partner%'))
            ->delete();
    }

    protected function moduleByCode($modules, string $code): ?EventModule
    {
        return $modules->first(fn (EventModule $m) => $m->code === $code);
    }
}
