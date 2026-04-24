<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display creator's posts
     */
    public function index(Request $request): View
    {
        // Get the authenticated user
        $user = $request->user();

        // Check if user is a creator
        if ($user->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        // Get creator's posts with pagination
        $posts = Post::where('user_id', $user->id())
            ->with(['comments' => function ($query) {
                $query->latest()->take(3); // Get latest 3 comments per post
            }])
            ->withCount(['comments'])
            ->latest()
            ->paginate(10);

        return view('creator.posts.index', compact('posts'));
    }

    /**
     * Show a specific post
     */
    public function show(Request $request, Post $post): View
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== $request->user()->id() || $request->user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        // Load post with comments
        $post->load(['comments' => function ($query) {
            $query->latest();
        }]);

        return view('creator.posts.show', compact('post'));
    }

    /**
     * Create a new post
     */
    public function create(): View
    {
        return view('creator.posts.create');
    }

    /**
     * Store a new post
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_premium' => 'boolean',
        ]);

        $post = Post::create([
            'user_id' => $request->user()->id(),
            'title' => $request->title,
            'content' => $request->content,
            'is_premium' => $request->boolean('is_premium', false),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Post created successfully',
            'post' => $post,
        ]);
    }

    /**
     * Edit a post
     */
    public function edit(Request $request, Post $post): View
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== $request->user()->id() || $request->user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        return view('creator.posts.edit', compact('post'));
    }

    /**
     * Update a post
     */
    public function update(Request $request, Post $post): JsonResponse
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== $request->user()->id() || $request->user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'is_premium' => 'boolean',
        ]);

        $post->update([
            'title' => $request->title,
            'content' => $request->content,
            'is_premium' => $request->boolean('is_premium', false),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Post updated successfully',
            'post' => $post,
        ]);
    }

    /**
     * Delete a post
     */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== $request->user()->id() || $request->user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * Get post statistics for the creator
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        $stats = [
            'total_posts' => Post::where('user_id', $user->id())->count(),
            'premium_posts' => Post::where('user_id', $user->id())->where('is_premium', true)->count(),
            'total_comments' => Post::where('user_id', $user->id())->withCount('comments')->get()->sum('comments_count'),
            'recent_posts' => Post::where('user_id', $user->id())->latest()->take(5)->get(),
        ];

        return response()->json($stats);
    }
}
