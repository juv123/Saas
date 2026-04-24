<?php

namespace App\Http\Controllers\Subscriber;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $query = Post::query();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%'.$request->search.'%')
                    ->orWhere('content', 'like', '%'.$request->search.'%');
            });
        }

        $posts = $query
            ->with(['user', 'comments.user'])
            ->withCount('likers')
            ->withExists([
                'likers as liked_by_user' => function ($q) {
                    $q->where('post_likes.user_id', auth()->id());
                },
            ])
            ->latest()
            ->paginate(10);

        return view('subscriber.posts.index', compact('posts'));
    }
}
