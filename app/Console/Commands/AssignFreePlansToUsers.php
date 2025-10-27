<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\SubscriptionPlan;
use App\Models\Subscription;

class AssignFreePlansToUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:assign-free-plans';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Assign free plans to users who do not have any active subscription';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting to assign free plans to users...');

        $usersWithoutSubscriptions = User::whereDoesntHave('subscriptions', function ($query) {
            $query->where('status', 'active');
        })->get();

        $this->info("Found {$usersWithoutSubscriptions->count()} users without active subscriptions");

        $assignedCount = 0;
        $errorCount = 0;

        foreach ($usersWithoutSubscriptions as $user) {
            try {
                // Get the free plan for the user's role
                $freePlan = SubscriptionPlan::where('target_role', $user->role)
                    ->where('monthly_price', '0.00')
                    ->where('yearly_price', '0.00')
                    ->first();

                if (!$freePlan) {
                    $this->warn("No free plan found for role: {$user->role} (User ID: {$user->id})");
                    continue;
                }

                // Create free subscription
                $subscription = Subscription::create([
                    'subscription_id' => 'free_' . $user->id . '_' . time(),
                    'user_id' => $user->id,
                    'user_type' => $user->role,
                    'user_name' => $user->first_name . ' ' . $user->last_name,
                    'plan_id' => $freePlan->id,
                    'status' => Subscription::STATUS_ACTIVE,
                    'type' => Subscription::TYPE_REGULAR,
                    'start_date' => now(),
                    'end_date' => now()->addYear(), // Free plan lasts 1 year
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
                    'notes' => 'Automatically assigned free plan via command',
                ]);

                $this->line("✓ Assigned free plan to {$user->first_name} {$user->last_name} (ID: {$user->id})");
                $assignedCount++;

            } catch (\Exception $e) {
                $this->error("✗ Failed to assign free plan to user {$user->id}: " . $e->getMessage());
                $errorCount++;
            }
        }

        $this->info("\nSummary:");
        $this->info("✓ Successfully assigned: {$assignedCount}");
        $this->info("✗ Errors: {$errorCount}");
        $this->info("📊 Total processed: " . ($assignedCount + $errorCount));

        return Command::SUCCESS;
    }
}