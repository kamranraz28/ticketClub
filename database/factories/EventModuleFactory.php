<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventModule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EventModuleFactory extends Factory
{
    protected $model = EventModule::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'Opening Ceremony', 'Technical Sessions', 'Presentations', 'Panel Discussion',
            'Workshops', 'Expo Stalls', 'Programming Contest', 'Awards Ceremony',
            'Career & Networking', 'Project Exhibition',
        ]) ?: 'Module ' . fake()->unique()->numberBetween(1, 9999);

        return [
            'event_id' => Event::factory(),
            'code' => (string) fake()->unique()->numberBetween(1, 99),
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(5)),
            'category' => fake()->randomElement(array_keys(EventModule::CATEGORIES)),
            'access' => 'open',
            'summary' => fake()->optional()->sentence(10),
            'description' => fake()->optional()->paragraph(),
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    public function free(): self
    {
        return $this->state(fn (array $attributes) => []);
    }

    public function priced(float $price): self
    {
        return $this->state(fn (array $attributes) => []);
    }

    public function closed(): self
    {
        return $this->state(fn (array $attributes) => ['access' => 'closed']);
    }
}
