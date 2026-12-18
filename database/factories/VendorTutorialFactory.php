<?php

namespace Database\Factories;

use App\Models\VendorTutorial;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VendorTutorial>
 */
class VendorTutorialFactory extends Factory
{
    protected $model = VendorTutorial::class;

    public function definition(): array
    {
        $id = Str::random(11);

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'youtube_url' => 'https://www.youtube.com/watch?v='.$id,
            'youtube_video_id' => $id,
            'category' => 'Getting Started',
            'duration' => '04:35',
            'is_featured' => false,
            'status' => VendorTutorial::STATUS_PUBLISHED,
            'display_order' => 0,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => VendorTutorial::STATUS_DRAFT, 'published_at' => null]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function videoId(string $id): static
    {
        return $this->state(fn () => ['youtube_video_id' => $id, 'youtube_url' => 'https://www.youtube.com/watch?v='.$id]);
    }
}
