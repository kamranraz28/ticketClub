<?php

namespace Tests\Feature;

use App\Models\Nationality;
use Database\Seeders\NationalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NationalitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_every_country_with_iso_codes(): void
    {
        $this->seed(NationalitySeeder::class);

        $this->assertSame(count(NationalitySeeder::COUNTRIES), Nationality::count());
        $this->assertSame('Bangladesh', Nationality::where('code', 'BGD')->value('name'));
        $this->assertSame('United States', Nationality::where('code', 'USA')->value('name'));

        // Idempotent.
        $this->seed(NationalitySeeder::class);
        $this->assertSame(count(NationalitySeeder::COUNTRIES), Nationality::count());
    }
}
