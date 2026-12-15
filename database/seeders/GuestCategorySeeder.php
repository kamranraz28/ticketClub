<?php

namespace Database\Seeders;

use App\Models\GuestCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GuestCategorySeeder extends Seeder
{
    public const CATEGORIES = [
        'Student',
        'Professional',
        'VIP',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $order => $name) {
            GuestCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'is_active' => true,
                    'sort_order' => $order,
                ]
            );
        }
    }
}
