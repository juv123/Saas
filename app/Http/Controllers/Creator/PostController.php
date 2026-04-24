<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PostController extends Controller
{
    /**
     * Display creator's posts
     */
    public function index(): View
    {
        // Get the authenticated user (creator)
        $user = Auth::user();

        // Check if user is a creator
        if ($user->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        // Get creator's posts with pagination and relationships
        $posts = Post::where('user_id', $user->id)
            ->with(['comments' => function ($query) {
                $query->latest()->take(3); // Get latest 3 comments per post
            }])
            ->withCount(['comments', 'likers'])
            ->latest()
            ->paginate(10);

        return view('creator.posts.index', compact('posts'));
    }

    /**
     * Show a specific post
     */
    public function show(Post $post): View
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== Auth::id() || Auth::user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        // Load post with comments
        $post->load([
            'comments' => function ($query) {
                $query->latest();
            },
            'comments.user',
        ]);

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
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'media' => 'nullable|image|mimes:jpeg,png,jpg,gif|dimensions:min_width=100,min_height=100',
            'is_premium' => 'boolean',
        ]);

        $data = [
            'title' => $request->title,
            'content' => $request->content,
            'is_premium' => $request->boolean('is_premium', false),
        ];

        if ($request->hasFile('media')) {
            $data['media'] = $request->file('media')->store('media', 'public');
        }

        Auth::user()->posts()->create($data);

        return redirect()->route('creator.posts.index')
            ->with('success', 'Post created successfully!');
    }

    /**
     * Edit a post
     */
    public function edit(Post $post): View
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== Auth::id() || Auth::user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        return view('creator.posts.edit', compact('post'));
    }

    /**
     * Update a post
     */
    public function update(Request $request, Post $post)
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== Auth::id() || Auth::user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'media' => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'is_premium' => 'boolean',
        ]);

        $data = [
            'title' => $request->title,
            'content' => $request->content,
            'is_premium' => $request->boolean('is_premium', false),
        ];

        if ($request->hasFile('media')) {
            // Delete old media if exists
            if ($post->media) {
                Storage::disk('public')->delete($post->media);
            }
            $data['media'] = $request->file('media')->store('media', 'public');
        }

        $post->update($data);

        return redirect()->route('creator.posts.index')
            ->with('success', 'Post updated successfully!');
    }

    /**
     * Delete a post
     */
    public function destroy(Post $post): JsonResponse
    {
        // Check if the post belongs to the authenticated creator
        if ($post->user_id !== Auth::id() || Auth::user()->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        // Delete media if exists
        if ($post->media) {
            Storage::disk('public')->delete($post->media);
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
    public function stats(): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'creator') {
            abort(403, 'Unauthorized access');
        }

        $stats = [
            'total_posts' => Post::where('user_id', $user->id)->count(),
            'premium_posts' => Post::where('user_id', $user->id)->where('is_premium', true)->count(),
            'total_comments' => Post::where('user_id', $user->id)->withCount('comments')->get()->sum('comments_count'),
            'recent_posts' => Post::where('user_id', $user->id)->latest()->take(5)->get(),
        ];

        return response()->json($stats);
    }
}
