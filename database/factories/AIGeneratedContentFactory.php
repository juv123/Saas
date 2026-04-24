<?php

namespace Database\Factories;

use App\Models\AIGeneratedContent;
use App\Models\AIRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AIGeneratedContent>
 */
class AIGeneratedContentFactory extends Factory
{
    protected $model = AIGeneratedContent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ai_request_id' => AIRequest::factory(),
            'content_type' => $this->faker->randomElement([
                'post_suggestion',
                'summary',
                'seo_metadata',
                'translation',
                'analysis',
            ]),
            'title' => $this->faker->optional(0.8)->sentence(6),
            'content' => $this->faker->paragraph(3),
            'summary' => $this->faker->optional(0.6)->sentence(2),
            'tags' => $this->faker->optional(0.7)->randomElements(
                ['technology', 'business', 'marketing', 'seo', 'content', 'ai', 'automation'],
                $this->faker->numberBetween(2, 5)
            ),
            'metadata' => [
                'word_count' => $this->faker->numberBetween(50, 500),
                'language' => 'en',
                'quality_score' => $this->faker->randomFloat(2, 0.7, 1.0),
            ],
            'published_at' => $this->faker->optional(0.3)->dateTime(),
            'is_published' => $this->faker->boolean(20), // 20% chance of being published
        ];
    }

    /**
     * Indicate that the content is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => true,
            'published_at' => $this->faker->dateTime(),
        ]);
    }

    /**
     * Indicate that the content is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
            'published_at' => null,
        ]);
    }

    /**
     * Create a post suggestion content.
     */
    public function postSuggestion(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_type' => 'post_suggestion',
            'title' => $this->faker->sentence(8),
            'content' => $this->faker->paragraph(4),
            'tags' => $this->faker->randomElements(
                ['blog', 'tutorial', 'guide', 'tips', 'best-practices'],
                $this->faker->numberBetween(2, 4)
            ),
        ]);
    }

    /**
     * Create a summary content.
     */
    public function summary(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_type' => 'summary',
            'content' => $this->faker->paragraph(2),
            'summary' => $this->faker->sentence(3),
        ]);
    }

    /**
     * Create SEO metadata content.
     */
    public function seoMetadata(): static
    {
        return $this->state(fn (array $attributes) => [
            'content_type' => 'seo_metadata',
            'title' => $this->faker->sentence(6),
            'content' => $this->faker->sentence(2),
            'tags' => $this->faker->randomElements(
                ['seo', 'optimization', 'keywords', 'meta', 'search'],
                $this->faker->numberBetween(3, 6)
            ),
        ]);
    }

    /**
     * Create content for a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Create content linked to a specific AI request.
     */
    public function forRequest(AIRequest $request): static
    {
        return $this->state(fn (array $attributes) => [
            'ai_request_id' => $request->id,
            'user_id' => $request->user_id,
        ]);
    }
}
