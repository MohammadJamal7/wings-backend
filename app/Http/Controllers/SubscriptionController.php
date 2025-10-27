<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\RaceFee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    /**
     * Display a listing of subscription plans.
     */
    public function getPlans(Request $request): JsonResponse
    {
        $query = SubscriptionPlan::active()->ordered();

        // Filter by target role
        if ($request->has('target_role')) {
            $query->forRole($request->target_role);
        }

        // Filter by plan type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Show popular plans first
        if ($request->boolean('popular_first')) {
            $query->orderBy('is_popular', 'desc');
        }

        $plans = $query->get();

        return response()->json([
            'data' => $plans,
            'message' => 'Subscription plans retrieved successfully'
        ]);
    }

    /**
     * Display a listing of user subscriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Subscription::with(['plan', 'payments', 'invoices'])
            ->forUser(Auth::id(), Auth::user()->role);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by plan
        if ($request->has('plan_id')) {
            $query->where('plan_id', $request->plan_id);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $subscriptions = $query->paginate($perPage);

        return response()->json([
            'data' => $subscriptions->items(),
            'pagination' => [
                'current_page' => $subscriptions->currentPage(),
                'last_page' => $subscriptions->lastPage(),
                'per_page' => $subscriptions->perPage(),
                'total' => $subscriptions->total(),
            ],
            'message' => 'Subscriptions retrieved successfully'
        ]);
    }

    /**
     * Store a newly created subscription.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'billing_cycle' => ['required', 'string', Rule::in(['monthly', 'yearly'])],
            'payment_method' => ['required', 'string', Rule::in([
                'cash', 'bank_transfer', 'credit_card', 'debit_card', 
                'stc_pay', 'apple_pay', 'google_pay', 'paypal', 'check'
            ])],
            'start_date' => 'nullable|date|after_or_equal:today',
            'auto_renewal' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $plan = SubscriptionPlan::findOrFail($request->plan_id);

        // Check if user already has an active subscription
        $existingSubscription = Subscription::forUser(Auth::id(), Auth::user()->role)
            ->active()
            ->first();

        // If user has an existing subscription, check if it's an upgrade
        if ($existingSubscription) {
            // Check if this is an upgrade (from free plan to paid plan)
            $currentAmount = (float) $existingSubscription->total_amount;
            $newPrice = (float) $plan->getPriceForBillingCycle($request->billing_cycle);
            $isUpgrade = $currentAmount == 0 && $newPrice > 0;
            
            // Debug logging
            \Log::info("Upgrade check - Current amount: {$currentAmount}, New price: {$newPrice}, Is upgrade: " . ($isUpgrade ? 'true' : 'false'));
            
            if (!$isUpgrade) {
                return response()->json([
                    'message' => 'User already has an active subscription. Only upgrades from free plans are allowed.',
                    'debug' => [
                        'current_amount' => $currentAmount,
                        'new_price' => $newPrice,
                        'is_upgrade' => $isUpgrade
                    ]
                ], 422);
            }
            
            // Cancel the existing free subscription
            $existingSubscription->update([
                'status' => Subscription::STATUS_CANCELLED,
                'notes' => 'Cancelled due to upgrade to ' . $plan->name
            ]);
        }

        // Check if plan is suitable for user role
        if (!$plan->isSuitableForRole(Auth::user()->role)) {
            return response()->json([
                'message' => 'This plan is not suitable for your role'
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Calculate pricing
            $price = $plan->getPriceForBillingCycle($request->billing_cycle);
            $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now();
            $endDate = $request->billing_cycle === 'monthly' 
                ? $startDate->copy()->addMonth()
                : $startDate->copy()->addYear();

            // Create subscription
            $subscription = Subscription::create([
                'subscription_id' => 'sub_' . Auth::id() . '_' . time(),
                'user_id' => Auth::id(),
                'user_type' => Auth::user()->role,
                'user_name' => Auth::user()->first_name . ' ' . Auth::user()->last_name,
                'plan_id' => $plan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'type' => Subscription::TYPE_REGULAR,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_amount' => $price,
                'paid_amount' => 0,
                'remaining_amount' => $price,
                'currency' => $plan->currency,
                'auto_renewal' => $request->auto_renewal ?? true,
                'grace_period_days' => 7,
                'features' => $plan->features,
                'metadata' => $plan->permissions,
                'billing_cycle' => $request->billing_cycle,
                'billing_interval' => 1,
                'is_trial' => $plan->has_trial,
                'trial_end_date' => $plan->has_trial ? $startDate->copy()->addDays($plan->trial_days) : null,
                'notes' => $request->notes,
            ]);

            // Create initial payment record
            $payment = Payment::create([
                'payment_id' => 'pay_' . $subscription->subscription_id . '_' . time(),
                'subscription_id' => $subscription->subscription_id,
                'payer_id' => Auth::id(),
                'payer_name' => $subscription->user_name,
                'type' => Payment::TYPE_SUBSCRIPTION,
                'method' => $request->payment_method,
                'status' => Payment::STATUS_PENDING,
                'amount' => $price,
                'final_amount' => $price,
                'currency' => $plan->currency,
                'payment_date' => Carbon::now(),
                'due_date' => $startDate->copy()->addDays(7),
                'notes' => 'Initial subscription payment',
            ]);

            // Create invoice
            $invoice = Invoice::create([
                'invoice_id' => 'inv_' . $subscription->subscription_id . '_' . time(),
                'invoice_number' => $this->generateInvoiceNumber(),
                'subscription_id' => $subscription->subscription_id,
                'customer_id' => Auth::id(),
                'customer_name' => $subscription->user_name,
                'customer_email' => Auth::user()->email,
                'customer_phone' => Auth::user()->phone_number,
                'subtotal' => $price,
                'total_amount' => $price,
                'currency' => $plan->currency,
                'status' => Invoice::STATUS_DRAFT,
                'issue_date' => Carbon::now(),
                'due_date' => $startDate->copy()->addDays(7),
            ]);

            // Add invoice item
            $invoice->addItem(
                "اشتراك {$plan->name} - {$request->billing_cycle}",
                1,
                $price
            );

            DB::commit();

            return response()->json([
                'subscription' => $subscription->load(['plan', 'payments', 'invoices']),
                'payment' => $payment,
                'invoice' => $invoice->load('items'),
                'message' => 'Subscription created successfully'
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate invoice number.
     */
    private function generateInvoiceNumber(): string
    {
        $year = Carbon::now()->year;
        $month = Carbon::now()->format('m');
        $sequence = str_pad(Invoice::count() + 1, 4, '0', STR_PAD_LEFT);
        
        return "INV-{$year}{$month}-{$sequence}";
    }

    /**
     * Display the specified subscription.
     */
    public function show($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);
            
            // Check authorization
            if ($subscription->user_id != Auth::id() && Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return response()->json([
                'subscription' => $subscription->load(['plan', 'payments', 'invoices', 'raceFees']),
                'message' => 'Subscription retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Subscription not found'
            ], 404);
        }
    }

    /**
     * Update the specified subscription.
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);
            
            // Check authorization
            if ($subscription->user_id != Auth::id() && Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $request->validate([
                'auto_renewal' => 'boolean',
                'notes' => 'nullable|string',
            ]);

            $subscription->update($request->only(['auto_renewal', 'notes']));

            return response()->json([
                'subscription' => $subscription->load(['plan', 'payments', 'invoices']),
                'message' => 'Subscription updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel the specified subscription.
     */
    public function cancel($id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);
            
            // Check authorization
            if ($subscription->user_id != Auth::id() && Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            if ($subscription->status === Subscription::STATUS_CANCELLED) {
                return response()->json([
                    'message' => 'Subscription is already cancelled'
                ], 422);
            }

            $subscription->cancel();

            return response()->json([
                'message' => 'Subscription cancelled successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Renew the specified subscription.
     */
    public function renew(Request $request, $id): JsonResponse
    {
        try {
            $subscription = Subscription::findOrFail($id);
            
            // Check authorization
            if ($subscription->user_id != Auth::id() && Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

        $request->validate([
            'months' => 'integer|min:1|max:12',
            'payment_method' => ['required', 'string', Rule::in([
                'cash', 'bank_transfer', 'credit_card', 'debit_card', 
                'stc_pay', 'apple_pay', 'google_pay', 'paypal', 'check'
            ])],
        ]);

        $months = $request->months ?? 12;
        $price = $subscription->plan->getPriceForBillingCycle($subscription->billing_cycle) * ($months / 12);

        DB::beginTransaction();
        try {
            // Extend subscription
            $subscription->extend($months * 30);

            // Create renewal payment
            $payment = Payment::create([
                'payment_id' => 'pay_' . $subscription->subscription_id . '_renewal_' . time(),
                'subscription_id' => $subscription->subscription_id,
                'payer_id' => Auth::id(),
                'payer_name' => $subscription->user_name,
                'type' => Payment::TYPE_SUBSCRIPTION,
                'method' => $request->payment_method,
                'status' => Payment::STATUS_PENDING,
                'amount' => $price,
                'final_amount' => $price,
                'currency' => $subscription->currency,
                'payment_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays(7),
                'notes' => "Renewal for {$months} months",
            ]);

            DB::commit();

            return response()->json([
                'subscription' => $subscription->load(['plan', 'payments', 'invoices']),
                'payment' => $payment,
                'message' => 'Subscription renewed successfully'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to renew subscription: ' . $e->getMessage()
            ], 500);
        }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to renew subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get subscription statistics.
     */
    public function statistics(): JsonResponse
    {
        $userId = Auth::id();
        $userType = Auth::user()->role;

        $stats = [
            'total_subscriptions' => Subscription::forUser($userId, $userType)->count(),
            'active_subscriptions' => Subscription::forUser($userId, $userType)->active()->count(),
            'expired_subscriptions' => Subscription::forUser($userId, $userType)->expired()->count(),
            'expiring_soon' => Subscription::forUser($userId, $userType)->expiringSoon()->count(),
            'total_paid' => Payment::forPayer($userId)->completed()->sum('final_amount'),
            'pending_payments' => Payment::forPayer($userId)->pending()->count(),
            'overdue_payments' => Payment::forPayer($userId)->overdue()->count(),
            'current_subscription' => Subscription::forUser($userId, $userType)->active()->first(),
        ];

        return response()->json([
            'statistics' => $stats,
            'message' => 'Statistics retrieved successfully'
        ]);
    }

    /**
     * Get payment history.
     */
    public function paymentHistory(Request $request): JsonResponse
    {
        $query = Payment::forPayer(Auth::id())
            ->with(['subscription.plan', 'invoice']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('payment_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('payment_date', '<=', $request->to_date);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'payment_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $payments = $query->paginate($perPage);

        return response()->json([
            'data' => $payments->items(),
            'pagination' => [
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
                'per_page' => $payments->perPage(),
                'total' => $payments->total(),
            ],
            'message' => 'Payment history retrieved successfully'
        ]);
    }

    /**
     * Get invoice history.
     */
    public function invoiceHistory(Request $request): JsonResponse
    {
        $query = Invoice::forCustomer(Auth::id())
            ->with(['subscription.plan', 'items', 'payment']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('issue_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->where('issue_date', '<=', $request->to_date);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'issue_date');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $invoices = $query->paginate($perPage);

        return response()->json([
            'data' => $invoices->items(),
            'pagination' => [
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
            ],
            'message' => 'Invoice history retrieved successfully'
        ]);
    }

    /**
     * Get race fees for user.
     */
    public function raceFees(Request $request): JsonResponse
    {
        $query = RaceFee::forRacer(Auth::id())
            ->with(['race', 'payment']);

        // Filter by payment status
        if ($request->has('is_paid')) {
            $isPaid = filter_var($request->is_paid, FILTER_VALIDATE_BOOLEAN);
            $query->where('is_paid', $isPaid);
        }

        // Filter by fee type
        if ($request->has('fee_type')) {
            $query->where('fee_type', $request->fee_type);
        }

        // Filter by race
        if ($request->has('race_id')) {
            $query->where('race_id', $request->race_id);
        }

        // Sort
        $sortBy = $request->get('sort_by', 'due_date');
        $sortOrder = $request->get('sort_order', 'asc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $raceFees = $query->paginate($perPage);

        return response()->json([
            'data' => $raceFees->items(),
            'pagination' => [
                'current_page' => $raceFees->currentPage(),
                'last_page' => $raceFees->lastPage(),
                'per_page' => $raceFees->perPage(),
                'total' => $raceFees->total(),
            ],
            'message' => 'Race fees retrieved successfully'
        ]);
    }

    /**
     * Downgrade user to free plan
     */
    public function downgradeToFree(Request $request)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        
        // Get current active subscription
        $currentSubscription = Subscription::forUser($user->id, $user->role)
            ->active()
            ->first();

        if (!$currentSubscription) {
            return response()->json([
                'message' => 'No active subscription found'
            ], 404);
        }

        // Check if already on free plan
        if ($currentSubscription->total_amount == 0) {
            return response()->json([
                'message' => 'User is already on free plan'
            ], 422);
        }

        // Get free plan
        $freePlan = SubscriptionPlan::where('target_role', $user->role)
            ->where('monthly_price', '0.00')
            ->where('yearly_price', '0.00')
            ->first();

        if (!$freePlan) {
            return response()->json([
                'message' => 'Free plan not available for your role'
            ], 404);
        }

        DB::beginTransaction();
        try {
            // Cancel current subscription
            $currentSubscription->update([
                'status' => Subscription::STATUS_CANCELLED,
                'notes' => 'Downgraded to free plan. Reason: ' . ($request->reason ?? 'User request')
            ]);

            // Create free subscription
            $freeSubscription = Subscription::create([
                'subscription_id' => 'free_' . $user->id . '_' . time(),
                'user_id' => $user->id,
                'user_type' => $user->role,
                'user_name' => $user->first_name . ' ' . $user->last_name,
                'plan_id' => $freePlan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'type' => Subscription::TYPE_REGULAR,
                'start_date' => now(),
                'end_date' => now()->addYear(),
                'total_amount' => 0,
                'paid_amount' => 0,
                'remaining_amount' => 0,
                'currency' => $freePlan->currency,
                'auto_renewal' => true,
                'grace_period_days' => 0,
                'features' => $freePlan->features,
                'metadata' => $freePlan->permissions,
                'billing_cycle' => 'yearly',
                'billing_interval' => 1,
                'is_trial' => false,
                'trial_end_date' => null,
                'notes' => 'Downgraded from ' . $currentSubscription->plan->name,
            ]);

            DB::commit();

            return response()->json([
                'subscription' => $freeSubscription->load('plan'),
                'message' => 'Successfully downgraded to free plan'
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to downgrade: ' . $e->getMessage()
            ], 500);
        }
    }
}
