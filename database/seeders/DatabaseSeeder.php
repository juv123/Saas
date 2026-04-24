<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Plan;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create subscription plans
        Plan::create([
            'name' => 'Free',
            'description' => 'Basic access to platform',
            'price' => 0.00,
            'features' => ['View posts', 'Limited comments (5/month)'],
            'is_active' => true,
        ]);

        Plan::create([
            'name' => 'Pro',
            'description' => 'Full access to all features',
            'price' => 9.99,
            'features' => ['Unlimited posts', 'Unlimited comments', 'Premium content', 'Priority support'],
            'is_active' => true,
        ]);

        Plan::create([
            'name' => 'Business',
            'description' => 'Advanced features for teams',
            'price' => 29.99,
            'features' => ['Team collaboration', 'Analytics dashboard', 'Custom branding', 'API access', '24/7 support'],
            'is_active' => true,
        ]);

        // Create admin user
        $admin = User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        // Create creators with posts
        $creators = User::factory(3)->creator()->create();
        foreach ($creators as $creator) {
            $posts = Post::factory(5)->create([
                'user_id' => $creator->id,
            ]);
            foreach ($posts as $post) {
                Comment::factory(rand(2, 5))->create([
                    'post_id' => $post->id,
                ]);
            }
        }

        // Create subscribers with comments
        $subscribers = User::factory(10)->subscribed()->create();
        foreach ($subscribers as $subscriber) {
            $posts = Post::inRandomOrder()->limit(rand(2, 5))->get();
            foreach ($posts as $post) {
                Comment::factory(rand(1, 3))->create([
                    'post_id' => $post->id,
                    'user_id' => $subscriber->id,
                ]);
            }
        }

        // Create unsubscribed subscribers
        User::factory(5)->create([
            'role' => 'subscriber',
            'is_subscribed' => false,
        ]);
    }
}
