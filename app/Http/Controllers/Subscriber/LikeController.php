<?php

namespace App\Http\Controllers\Subscriber;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;

class LikeController extends Controller
{
    public function toggle(Post $post): RedirectResponse
    {
        $user = auth()->user();

        if ($user->role !== 'subscriber') {
            abort(403);
        }

        if ($post->likers()->where('users.id', $user->id)->exists()) {
            $post->likers()->detach($user->id);
        } else {
            $post->likers()->attach($user->id);
        }

        return back();
    }
}
