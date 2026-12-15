<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventGallery;
use App\Repositories\Contracts\EventRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventService
{
    private $eventRepository;
    private $storageService;

    public function __construct(
        EventRepositoryInterface $eventRepository,
        FileStorageService $storageService
    ) {
        $this->eventRepository = $eventRepository;
        $this->storageService = $storageService;
    }

    public function find(string $uuid): ?Event
    {
        return $this->eventRepository->find($uuid);
    }

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->eventRepository->paginate($filters, $perPage);
    }

    public function create(array $data, ?UploadedFile $banner = null, ?UploadedFile $template = null): Event
    {
        return DB::transaction(function () use ($data, $banner, $template) {
            if ($banner) {
                $data['banner_image'] = $this->storageService->upload(
                    $banner,
                    'events/banners',
                    'event-banner'
                );
            }

            $data['slug'] = Str::slug($data['title']) . '-' . Str::random(6);
            $data['created_by'] = $data['created_by'] ?? auth()->id();
            $data['event_type'] = $data['event_type'] ?? 'live';

            $event = $this->eventRepository->create(collect($data)->except('category_prices')->all());

            $this->syncCategoryPrices($event, $data['category_prices'] ?? null);

            if ($template) {
                $templateData = [
                    'ticket_template_path' => $this->storageService->upload(
                        $template,
                        'events/templates',
                        "event-{$event->uuid}-ticket-template"
                    ),
                ];
                if (isset($data['qr_x'])) $templateData['qr_x'] = $data['qr_x'];
                if (isset($data['qr_y'])) $templateData['qr_y'] = $data['qr_y'];
                if (isset($data['qr_size'])) $templateData['qr_size'] = $data['qr_size'];

                $event->update($templateData);
            }

            return $event;
        });
    }

    public function update(Event $event, array $data, ?UploadedFile $banner = null): Event
    {
        return DB::transaction(function () use ($event, $data, $banner) {
            if ($banner) {
                if ($event->banner_image) {
                    $this->storageService->delete($event->banner_image);
                }

                $data['banner_image'] = $this->storageService->upload(
                    $banner,
                    'events/banners',
                    'event-banner'
                );
            } else {
                unset($data['banner_image']);
            }

            if (isset($data['title']) && $data['title'] !== $event->title) {
                $data['slug'] = Str::slug($data['title']) . '-' . Str::random(6);
            }

            $event = $this->eventRepository->update($event, collect($data)->except('category_prices')->all());

            if (array_key_exists('category_prices', $data)) {
                $this->syncCategoryPrices($event, $data['category_prices']);
            }

            return $event;
        });
    }

    public function delete(Event $event): bool
    {
        return DB::transaction(function () use ($event) {
            if ($event->banner_image) {
                $this->storageService->delete($event->banner_image);
            }

            foreach ($event->gallery as $image) {
                $this->storageService->delete($image->image_path);
                $image->delete();
            }

            return $this->eventRepository->delete($event);
        });
    }

    public function publish(Event $event): Event
    {
        if (! $event->canBePublished()) {
            throw new \RuntimeException('Event cannot be published in its current state.');
        }

        return $this->eventRepository->update($event, ['status' => 'published']);
    }

    public function cancel(Event $event): Event
    {
        if (! $event->canBeCancelled()) {
            throw new \RuntimeException('Event cannot be cancelled in its current state.');
        }

        return $this->eventRepository->update($event, ['status' => 'cancelled']);
    }

    public function addToGallery(Event $event, UploadedFile $file, ?string $caption = null): EventGallery
    {
        $path = $this->storageService->upload($file, 'events/gallery', 'event-gallery');

        $maxOrder = $event->gallery()->max('order') ?? 0;

        return $event->gallery()->create([
            'image_path' => $path,
            'caption' => $caption,
            'order' => $maxOrder + 1,
        ]);
    }

    public function removeFromGallery(Event $event, int $galleryId): void
    {
        DB::transaction(function () use ($event, $galleryId) {
            $image = $event->gallery()->findOrFail($galleryId);
            $this->storageService->delete($image->image_path);
            $image->delete();
        });
    }

    public function reorderGallery(Event $event, array $order): void
    {
        foreach ($order as $position => $id) {
            EventGallery::where('id', $id)
                ->where('event_id', $event->id)
                ->update(['order' => $position]);
        }
    }

    public function getUpcomingEvents(int $limit = 10): Collection
    {
        return $this->eventRepository->findUpcoming($limit);
    }

    public function getCapacityStats(): array
    {
        return $this->eventRepository->getCapacityStats();
    }

    public function syncCategoryPrices(Event $event, ?array $rows): void
    {
        if ($rows === null) {
            return;
        }

        $ids = [];
        foreach ($rows as $row) {
            $catId = (int) ($row['guest_category_id'] ?? 0);
            if (! $catId || in_array($catId, $ids, true)) {
                continue;
            }
            $ids[] = $catId;

            $benefits = $row['benefits'] ?? null;

            if (is_array($benefits)) {
                $category = \App\Models\GuestCategory::find($catId);
                $isVip = $category !== null && (
                    in_array($category->slug, ['vip', 'vip-guest', 'vipguest'], true)
                    || strtoupper(trim((string) $category->name)) === 'VIP'
                );
                $benefits['vip_dinner'] = $isVip && (bool) ($benefits['vip_dinner'] ?? false);
                unset($benefits['program_access']);
            }

            \App\Models\EventGuestCategory::updateOrCreate(
                ['event_id' => $event->id, 'guest_category_id' => $catId],
                [
                    'price' => $row['price'] ?? 0,
                    'capacity' => filled($row['capacity'] ?? null) ? (int) $row['capacity'] : null,
                    'benefits' => $benefits,
                ]
            );
        }

        \App\Models\EventGuestCategory::where('event_id', $event->id)
            ->when($ids !== [], fn ($q) => $q->whereNotIn('guest_category_id', $ids))
            ->delete();
    }

    public function duplicate(Event $event): Event
    {
        return DB::transaction(function () use ($event) {
            $data = $event->toArray();
            unset($data['uuid'], $data['slug'], $data['banner_image'], $data['status'], $data['id']);
            $data['title'] = $event->title . ' (Copy)';
            $data['status'] = 'draft';
            $data['created_by'] = auth()->id();

            $copy = $this->eventRepository->create($data);

            foreach ($event->categoryPrices()->get() as $row) {
                $copy->categoryPrices()->create([
                    'guest_category_id' => $row->guest_category_id,
                    'price' => $row->price,
                    'capacity' => $row->capacity,
                    'benefits' => $row->benefits,
                ]);
            }

            return $copy;
        });
    }
}
