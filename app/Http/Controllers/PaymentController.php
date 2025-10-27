<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\PaymentGateways\PaymentGatewayManager;
use App\Models\Payment;
use App\Models\Order;
use App\Models\Subscription;

class PaymentController extends Controller
{
    private $paymentManager;

    public function __construct(PaymentGatewayManager $paymentManager)
    {
        $this->paymentManager = $paymentManager;
    }

    /**
     * Get available payment gateways
     */
    public function getAvailableGateways(): JsonResponse
    {
        try {
            $availableGateways = $this->paymentManager->getAvailableGateways();
            
            $gateways = [];
            foreach ($availableGateways as $name => $gateway) {
                $gateways[] = [
                    'name' => $name,
                    'display_name' => $gateway->getName(),
                    'supported_currencies' => $gateway->getSupportedCurrencies(),
                    'is_available' => $gateway->isAvailable(),
                ];
            }

            return response()->json([
                'gateways' => $gateways,
                'message' => 'Available payment gateways retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve payment gateways: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payment for an order
     */
    public function processOrderPayment(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'gateway' => 'required|string',
                'payment_method_data' => 'required|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $order = Order::findOrFail($request->order_id);
            
            // Check if user owns the order
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'message' => 'Unauthorized access to order'
                ], 403);
            }

            // Check if order is already paid
            if ($order->payment_status === Order::PAYMENT_STATUS_PAID) {
                return response()->json([
                    'message' => 'Order is already paid'
                ], 422);
            }

            DB::beginTransaction();

            try {
                // Prepare payment data
                $paymentData = [
                    'order_id' => $order->id,
                    'amount' => $order->total_amount,
                    'currency' => $order->currency,
                    'customer_name' => $order->customer_name,
                    'customer_email' => $order->customer_email,
                    'customer_phone' => $order->customer_phone,
                    'customer_address' => $order->customer_address,
                    'customer_city' => $order->customer_city,
                    'customer_postal_code' => $order->customer_postal_code,
                    'description' => "Order #{$order->order_number}",
                    'user_id' => Auth::id(),
                    'items' => $order->orderItems->map(function ($item) {
                        return [
                            'name' => $item->product_name,
                            'quantity' => $item->quantity,
                            'price' => $item->unit_price,
                        ];
                    })->toArray(),
                ];

                // Merge payment method specific data
                $paymentData = array_merge($paymentData, $request->payment_method_data);

                // Process payment
                $result = $this->paymentManager->processPayment($request->gateway, $paymentData);

                if (!$result['success']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Payment processing failed',
                        'error' => $result['error']
                    ], 400);
                }

                // Create payment record
                $payment = Payment::create([
                    'payment_id' => 'pay_' . time() . '_' . $order->id,
                    'subscription_id' => null, // Not a subscription payment
                    'payer_id' => Auth::id(),
                    'payer_name' => $order->customer_name,
                    'type' => Payment::TYPE_SUBSCRIPTION, // We can add ORDER type later
                    'method' => $this->getPaymentMethodFromGateway($request->gateway),
                    'status' => $this->mapGatewayStatus($request->gateway, $result['status']),
                    'amount' => $order->total_amount,
                    'final_amount' => $order->total_amount,
                    'currency' => $order->currency,
                    'payment_date' => now(),
                    'transaction_id' => $result['transaction_id'],
                    'metadata' => [
                        'order_id' => $order->id,
                        'gateway' => $request->gateway,
                        'gateway_response' => $result,
                    ],
                ]);

                // Update order payment status
                $order->update([
                    'payment_status' => $this->mapGatewayStatus($request->gateway, $result['status']) === 'completed' 
                        ? Order::PAYMENT_STATUS_PAID 
                        : Order::PAYMENT_STATUS_PENDING,
                    'payment_reference' => $result['transaction_id'],
                ]);

                DB::commit();

                return response()->json([
                    'payment' => $payment,
                    'order' => $order->fresh(),
                    'gateway_response' => $result,
                    'message' => 'Payment processed successfully'
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process payment for a subscription
     */
    public function processSubscriptionPayment(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'subscription_id' => 'required|exists:subscriptions,subscription_id',
                'gateway' => 'required|string',
                'payment_method_data' => 'required|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $subscription = Subscription::where('subscription_id', $request->subscription_id)->firstOrFail();
            
            // Check if user owns the subscription
            if ($subscription->user_id !== Auth::id()) {
                return response()->json([
                    'message' => 'Unauthorized access to subscription'
                ], 403);
            }

            DB::beginTransaction();

            try {
                // Prepare payment data
                $paymentData = [
                    'subscription_id' => $subscription->subscription_id,
                    'amount' => $subscription->total_amount,
                    'currency' => $subscription->currency,
                    'customer_name' => $subscription->user_name,
                    'customer_email' => Auth::user()->email,
                    'customer_phone' => Auth::user()->phone_number,
                    'description' => "Subscription: {$subscription->plan->name}",
                    'user_id' => Auth::id(),
                ];

                // Merge payment method specific data
                $paymentData = array_merge($paymentData, $request->payment_method_data);

                // Process payment
                $result = $this->paymentManager->processPayment($request->gateway, $paymentData);

                if (!$result['success']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Payment processing failed',
                        'error' => $result['error']
                    ], 400);
                }

                // Create payment record
                $payment = Payment::create([
                    'payment_id' => 'pay_' . time() . '_' . $subscription->id,
                    'subscription_id' => $subscription->subscription_id,
                    'payer_id' => Auth::id(),
                    'payer_name' => $subscription->user_name,
                    'type' => Payment::TYPE_SUBSCRIPTION,
                    'method' => $this->getPaymentMethodFromGateway($request->gateway),
                    'status' => $this->mapGatewayStatus($request->gateway, $result['status']),
                    'amount' => $subscription->total_amount,
                    'final_amount' => $subscription->total_amount,
                    'currency' => $subscription->currency,
                    'payment_date' => now(),
                    'transaction_id' => $result['transaction_id'],
                    'metadata' => [
                        'subscription_id' => $subscription->subscription_id,
                        'gateway' => $request->gateway,
                        'gateway_response' => $result,
                    ],
                ]);

                // Update subscription payment status
                if ($this->mapGatewayStatus($request->gateway, $result['status']) === 'completed') {
                    $subscription->update([
                        'status' => Subscription::STATUS_ACTIVE,
                        'last_payment_date' => now(),
                        'next_payment_date' => $subscription->calculateNextPaymentDate(),
                    ]);
                }

                DB::commit();

                return response()->json([
                    'payment' => $payment,
                    'subscription' => $subscription->fresh(),
                    'gateway_response' => $result,
                    'message' => 'Subscription payment processed successfully'
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process subscription payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify payment status
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'transaction_id' => 'required|string',
                'gateway' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $result = $this->paymentManager->verifyPayment($request->gateway, $request->transaction_id);

            if (!$result['success']) {
                return response()->json([
                    'message' => 'Payment verification failed',
                    'error' => $result['error']
                ], 400);
            }

            // Update payment record if found
            $payment = Payment::where('transaction_id', $request->transaction_id)->first();
            if ($payment) {
                $payment->update([
                    'status' => $this->mapGatewayStatus($request->gateway, $result['status']),
                    'processed_at' => now(),
                ]);
            }

            return response()->json([
                'payment_status' => $result,
                'message' => 'Payment verified successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to verify payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Refund payment
     */
    public function refundPayment(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'transaction_id' => 'required|string',
                'gateway' => 'required|string',
                'amount' => 'nullable|numeric|min:0.01',
                'reason' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $payment = Payment::where('transaction_id', $request->transaction_id)->firstOrFail();
            
            // Check if user owns the payment or is admin
            if ($payment->payer_id !== Auth::id() && !Auth::user()->isAdmin()) {
                return response()->json([
                    'message' => 'Unauthorized access to payment'
                ], 403);
            }

            // Check if payment is refundable
            if (!$payment->isRefundable()) {
                return response()->json([
                    'message' => 'Payment is not refundable'
                ], 422);
            }

            $refundAmount = $request->amount ?? $payment->getRemainingRefundableAmount();

            $result = $this->paymentManager->refundPayment($request->gateway, $request->transaction_id, $refundAmount);

            if (!$result['success']) {
                return response()->json([
                    'message' => 'Refund processing failed',
                    'error' => $result['error']
                ], 400);
            }

            // Create refund record
            $refund = $payment->refund($refundAmount, $request->reason);

            return response()->json([
                'refund' => $refund,
                'gateway_response' => $result,
                'message' => 'Refund processed successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to process refund: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment history for user
     */
    public function getPaymentHistory(Request $request): JsonResponse
    {
        try {
            $query = Payment::where('payer_id', Auth::id())
                ->with(['subscription.plan'])
                ->orderBy('created_at', 'desc');

            // Apply filters
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            if ($request->has('method')) {
                $query->where('method', $request->method);
            }

            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            if ($request->has('date_from')) {
                $query->whereDate('payment_date', '>=', $request->date_from);
            }

            if ($request->has('date_to')) {
                $query->whereDate('payment_date', '<=', $request->date_to);
            }

            $payments = $query->paginate($request->get('per_page', 20));

            return response()->json([
                'payments' => $payments,
                'message' => 'Payment history retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve payment history: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get payment details
     */
    public function getPaymentDetails(string $paymentId): JsonResponse
    {
        try {
            $payment = Payment::where('payment_id', $paymentId)
                ->with(['subscription.plan'])
                ->firstOrFail();

            // Check if user owns the payment or is admin
            if ($payment->payer_id !== Auth::id() && !Auth::user()->isAdmin()) {
                return response()->json([
                    'message' => 'Unauthorized access to payment'
                ], 403);
            }

            return response()->json([
                'payment' => $payment,
                'message' => 'Payment details retrieved successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve payment details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle payment webhooks
     */
    public function handleWebhook(Request $request, string $gateway): JsonResponse
    {
        try {
            // Verify webhook signature
            if (!$this->verifyWebhookSignature($request, $gateway)) {
                return response()->json([
                    'message' => 'Invalid webhook signature'
                ], 401);
            }

            $payload = $request->all();
            
            // Process webhook based on gateway
            switch ($gateway) {
                case 'stripe':
                    return $this->handleStripeWebhook($payload);
                case 'paypal':
                    return $this->handlePayPalWebhook($payload);
                case 'paytabs':
                    return $this->handlePayTabsWebhook($payload);
                case 'tamara':
                    return $this->handleTamaraWebhook($payload);
                case 'paymob':
                    return $this->handlePaymobWebhook($payload);
                default:
                    return response()->json([
                        'message' => 'Unsupported gateway'
                    ], 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Webhook processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper methods
     */
    private function getPaymentMethodFromGateway(string $gateway): string
    {
        $mapping = config('payment.method_mapping');
        return $mapping[$gateway] ?? 'credit_card';
    }

    private function mapGatewayStatus(string $gateway, string $status): string
    {
        $mapping = config('payment.status_mapping');
        return $mapping[$gateway][$status] ?? $status;
    }

    private function verifyWebhookSignature(Request $request, string $gateway): bool
    {
        // Implement webhook signature verification for each gateway
        // This is a simplified version - implement proper verification
        return true;
    }

    private function handleStripeWebhook(array $payload): JsonResponse
    {
        // Handle Stripe webhook events
        return response()->json(['message' => 'Stripe webhook processed']);
    }

    private function handlePayPalWebhook(array $payload): JsonResponse
    {
        // Handle PayPal webhook events
        return response()->json(['message' => 'PayPal webhook processed']);
    }

    private function handlePayTabsWebhook(array $payload): JsonResponse
    {
        // Handle PayTabs webhook events
        return response()->json(['message' => 'PayTabs webhook processed']);
    }

    private function handleTamaraWebhook(array $payload): JsonResponse
    {
        // Handle Tamara webhook events
        return response()->json(['message' => 'Tamara webhook processed']);
    }

    private function handlePaymobWebhook(array $payload): JsonResponse
    {
        try {
            // Get the Paymob gateway for signature verification
            $paymobGateway = $this->paymentManager->getGateway('paymob');
            
            if (!$paymobGateway) {
                return response()->json(['message' => 'Paymob gateway not available'], 400);
            }

            // Verify webhook signature
            $signature = request()->header('X-Paymob-Signature');
            if (!$paymobGateway->verifyWebhookSignature($payload, $signature)) {
                return response()->json(['message' => 'Invalid webhook signature'], 401);
            }

            // Process the webhook payload
            $transactionId = $payload['obj']['id'] ?? null;
            $success = $payload['obj']['success'] ?? false;
            $amountCents = $payload['obj']['amount_cents'] ?? 0;
            $orderId = $payload['obj']['order']['id'] ?? null;

            if ($success && $transactionId) {
                // Update payment status in database
                $this->updatePaymentStatus($transactionId, 'completed', $payload);
                
                Log::info('Paymob payment successful', [
                    'transaction_id' => $transactionId,
                    'order_id' => $orderId,
                    'amount' => $amountCents / 100
                ]);
            } else {
                // Payment failed
                $this->updatePaymentStatus($transactionId, 'failed', $payload);
                
                Log::warning('Paymob payment failed', [
                    'transaction_id' => $transactionId,
                    'order_id' => $orderId,
                    'payload' => $payload
                ]);
            }

            return response()->json(['message' => 'Paymob webhook processed successfully']);

        } catch (\Exception $e) {
            Log::error('Paymob webhook processing error: ' . $e->getMessage());
            return response()->json(['message' => 'Webhook processing failed'], 500);
        }
    }

    private function updatePaymentStatus(string $transactionId, string $status, array $payload): void
    {
        try {
            // Find payment by transaction ID
            $payment = \App\Models\Payment::where('transaction_id', $transactionId)->first();
            
            if ($payment) {
                $payment->update([
                    'status' => $status,
                    'metadata' => array_merge($payment->metadata ?? [], [
                        'webhook_payload' => $payload,
                        'webhook_processed_at' => now()
                    ])
                ]);

                // Update related order if exists
                if ($payment->metadata && isset($payment->metadata['order_id'])) {
                    $order = \App\Models\Order::find($payment->metadata['order_id']);
                    if ($order) {
                        $order->update([
                            'payment_status' => $status === 'completed' ? 'paid' : 'failed',
                            'payment_reference' => $transactionId
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('Failed to update payment status: ' . $e->getMessage());
        }
    }
}



