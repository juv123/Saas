<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalPosts' => Post::count(),
            'totalComments' => Comment::count(),
            'recentUsers' => User::latest()->limit(5)->get(),
            'recentPosts' => Post::with('user')->latest()->limit(5)->get(),
            'totalSubscribers' => User::where('role', 'subscriber')->where('is_subscribed', true)->count(),
        ]);
    }
}
