<?php

namespace App\Http\Controllers\Subscriber;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    //
    public function subscribe(Request $request): RedirectResponse
    {
        return redirect()
            ->route('subscriptions.plans')
            ->with('success', 'Choose a plan to complete your subscription.');
    }

    public function unsubscribe(Request $request): RedirectResponse
    {
        $user = $request->user();

        $activeSubscription = $user->subscriptions()->where('status', 'active')->first();

        if ($activeSubscription) {
            $activeSubscription->update(['status' => 'cancelled']);
        }

        $user->is_subscribed = false;
        $user->save();

        return redirect()->route('subscriber.dashboard')->with('success', 'You have unsubscribed successfully!');
    }
}
