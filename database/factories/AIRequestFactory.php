<?php

namespace Database\Factories;

use App\Models\AIRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AIRequest>
 */
class AIRequestFactory extends Factory
{
    protected $model = AIRequest::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => $this->faker->randomElement([
                'text_generation',
                'post_suggestions',
                'sentiment_analysis',
                'content_summarization',
                'seo_metadata',
            ]),
            'prompt' => $this->faker->sentence(10),
            'response' => [
                'choices' => [
                    [
                        'message' => [
                            'content' => $this->faker->paragraph(3),
                        ],
                    ],
                ],
                'usage' => [
                    'total_tokens' => $this->faker->numberBetween(50, 500),
                ],
            ],
            'tokens_used' => $this->faker->numberBetween(50, 500),
            'model_used' => 'gpt-3.5-turbo',
            'processing_time' => $this->faker->randomFloat(2, 0.5, 5.0),
            'status' => $this->faker->randomElement(['success', 'failed']),
            'error_message' => $this->faker->optional(0.3)->sentence(),
            'metadata' => [
                'temperature' => $this->faker->randomFloat(2, 0, 2),
                'max_tokens' => $this->faker->numberBetween(100, 1000),
            ],
        ];
    }

    /**
     * Indicate that the AI request was successful.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'success',
            'error_message' => null,
        ]);
    }

    /**
     * Indicate that the AI request failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
            'error_message' => $this->faker->sentence(),
            'response' => null,
        ]);
    }

    /**
     * Create a text generation request.
     */
    public function textGeneration(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'text_generation',
            'prompt' => $this->faker->sentence(15),
        ]);
    }

    /**
     * Create a post suggestions request.
     */
    public function postSuggestions(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'post_suggestions',
            'prompt' => "Generate post ideas about {$this->faker->word()}",
        ]);
    }

    /**
     * Create a sentiment analysis request.
     */
    public function sentimentAnalysis(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'sentiment_analysis',
            'prompt' => "Analyze sentiment: {$this->faker->sentence()}",
        ]);
    }

    /**
     * Create a content summarization request.
     */
    public function contentSummarization(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'content_summarization',
            'prompt' => "Summarize: {$this->faker->paragraph(5)}",
        ]);
    }

    /**
     * Create an SEO metadata request.
     */
    public function seoMetadata(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'seo_metadata',
            'prompt' => "Generate SEO for: {$this->faker->sentence()}",
        ]);
    }
}
