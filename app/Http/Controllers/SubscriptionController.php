<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    /**
     * Show subscription plans
     */
    public function showPlans(): View
    {
        $plans = Plan::where('is_active', true)->get();

        return view('subscriptions.plans', [
            'plans' => $plans,
            'userSubscription' => auth()->user()?->subscriptions()->latest()->first(),
        ]);
    }

    /**
     * Show checkout page for a plan
     */
    public function checkout(Plan $plan): View
    {
        return view('subscriptions.checkout', [
            'plan' => $plan,
        ]);
    }

    /**
     * Subscribe to a plan
     */
    public function subscribe(Plan $plan): RedirectResponse
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // For free plan, subscribe directly
        if ($plan->price === 0.00) {
            // Cancel existing subscription if any
            $existing = $user->subscriptions()->where('status', 'active')->first();
            if ($existing) {
                $existing->update(['status' => 'cancelled']);
            }

            // Create new subscription
            Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'started_at' => now(),
                'expires_at' => now()->addMonth(),
            ]);

            // Update user subscription status
            $user->update(['is_subscribed' => true]);

            return redirect()->route('subscriptions.plans')->with('success', "Successfully subscribed to {$plan->name} plan!");
        }

        // For paid plans, redirect to checkout
        return redirect()->route('subscriptions.checkout', $plan);
    }

    /**
     * Process payment and subscribe
     */
    public function processPayment(Plan $plan): RedirectResponse
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // TODO: Process actual payment with Stripe/Payment gateway
        // For now, simulate successful payment

        // Cancel existing subscription if any
        $existing = $user->subscriptions()->where('status', 'active')->first();
        if ($existing) {
            $existing->update(['status' => 'cancelled']);
        }

        // Create new subscription
        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMonth(),
            'stripe_subscription_id' => 'sub_'.uniqid(), // Placeholder
        ]);

        // Update user subscription status
        $user->update(['is_subscribed' => true]);

        return redirect()->route('subscriptions.plans')->with('success', "Successfully subscribed to {$plan->name} plan! Check your email for details.");
    }

    /**
     * Cancel subscription
     */
    public function cancel(): RedirectResponse
    {
        $user = auth()->user();
        $subscription = $user->subscriptions()->where('status', 'active')->first();

        if ($subscription) {
            $subscription->update(['status' => 'cancelled']);
            $user->update(['is_subscribed' => false]);
        }

        return redirect()->route('subscriptions.plans')->with('success', 'Subscription cancelled successfully!');
    }
}
