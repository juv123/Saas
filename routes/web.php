<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AIController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Subscriber\CommentController;
use App\Http\Controllers\Subscriber\LikeController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = Auth::user();

    if ($user->role === 'admin') {
        return redirect()->route('admin.dashboard');
    } elseif ($user->role === 'creator') {
        return view('creator.dashboard');
    } elseif ($user->role === 'subscriber') {
        return view('subscriber.dashboard');
    }

    return view('dashboard'); // fallback
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/subscriptions/plans', [SubscriptionController::class, 'showPlans'])->name('subscriptions.plans');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Subscription routes
    Route::get('/subscriptions/checkout/{plan}', [SubscriptionController::class, 'checkout'])->name('subscriptions.checkout');
    Route::post('/subscriptions/{plan}', [SubscriptionController::class, 'subscribe'])->name('subscriptions.subscribe');
    Route::post('/subscriptions/{plan}/payment', [SubscriptionController::class, 'processPayment'])->name('subscriptions.payment');
    Route::delete('/subscriptions', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
});

// Admin routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::resource('users', UserController::class);
        Route::resource('posts', AdminPostController::class);
    });

// Creator routes
Route::middleware(['auth', 'role:creator'])
    ->prefix('creator')
    ->name('creator.')
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('creator.dashboard');
        })->name('dashboard');

        // Post management routes
        Route::get('/posts', [\App\Http\Controllers\Creator\PostController::class, 'index'])->name('posts.index');
        Route::get('/posts/create', [\App\Http\Controllers\Creator\PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [\App\Http\Controllers\Creator\PostController::class, 'store'])->name('posts.store');
        Route::get('/posts/stats', [\App\Http\Controllers\Creator\PostController::class, 'stats'])->name('posts.stats');
        Route::get('/posts/{post}', [\App\Http\Controllers\Creator\PostController::class, 'show'])->name('posts.show');
        Route::get('/posts/{post}/edit', [\App\Http\Controllers\Creator\PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [\App\Http\Controllers\Creator\PostController::class, 'update'])->name('posts.update');
        Route::delete('/posts/{post}', [\App\Http\Controllers\Creator\PostController::class, 'destroy'])->name('posts.destroy');
    });

Route::middleware(['auth', 'role:subscriber'])
    ->prefix('subscriber')
    ->name('subscriber.')
    ->group(function () {
        Route::get('/dashboard', fn () => view('subscriber.dashboard'))->name('dashboard');

        // Subscriber routes (e.g., viewing posts)
        Route::get('/posts', [\App\Http\Controllers\Subscriber\PostController::class, 'index'])->name('posts.index');
        Route::post('/posts/{post}/like', [LikeController::class, 'toggle'])->name('posts.like.toggle');
        Route::post('/subscribe', [\App\Http\Controllers\Subscriber\SubscriptionController::class, 'subscribe'])->name('subscribe');
        Route::post('/unsubscribe', [\App\Http\Controllers\Subscriber\SubscriptionController::class, 'unsubscribe'])
            ->name('unsubscribe');
        Route::post('/comments/{post}', [CommentController::class, 'store'])
            ->name('comments.store');
    });

// AI routes
Route::middleware(['auth'])->prefix('ai')->name('ai.')->group(function () {
    Route::get('/assistant', function () {
        return view('ai.assistant');
    })->name('assistant');

    Route::post('/generate-text', [AIController::class, 'generateText'])->name('generate-text');
    Route::post('/generate-suggestions', [AIController::class, 'generatePostSuggestions'])->name('generate-suggestions');
    Route::post('/analyze-sentiment', [AIController::class, 'analyzeSentiment'])->name('analyze-sentiment');
    Route::post('/summarize-content', [AIController::class, 'summarizeContent'])->name('summarize-content');
    Route::post('/generate-seo', [AIController::class, 'generateSEOMetadata'])->name('generate-seo');
    Route::get('/history', [AIController::class, 'getHistory'])->name('history');
    Route::get('/usage-stats', [AIController::class, 'getUsageStats'])->name('usage-stats');
});

require __DIR__.'/auth.php';
