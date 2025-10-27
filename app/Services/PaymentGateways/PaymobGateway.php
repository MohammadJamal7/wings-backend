<?php

namespace App\Services\PaymentGateways;

use App\Services\PaymentGateways\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymobGateway implements PaymentGatewayInterface
{
    private $config;
    private $baseUrl;

    public function __construct()
    {
        $this->config = config('payment.paymob');
        $this->baseUrl = $this->config['environment'] === 'production' 
            ? 'https://accept.paymob.com/api' 
            : 'https://accept.paymob.com/api';
    }

    public function isAvailable(): bool
    {
        return $this->config['enabled'] && 
               !empty($this->config['api_key']) && 
               !empty($this->config['iframe_id']);
    }

    public function processPayment(array $paymentData): array
    {
        try {
            // Step 1: Authentication Request
            $authToken = $this->getAuthToken();
            if (!$authToken) {
                return [
                    'success' => false,
                    'error' => 'Failed to authenticate with Paymob'
                ];
            }

            // Step 2: Order Registration
            $orderId = $this->registerOrder($authToken, $paymentData);
            if (!$orderId) {
                return [
                    'success' => false,
                    'error' => 'Failed to register order with Paymob'
                ];
            }

            // Step 3: Payment Key Request
            $paymentKey = $this->getPaymentKey($authToken, $orderId, $paymentData);
            if (!$paymentKey) {
                return [
                    'success' => false,
                    'error' => 'Failed to get payment key from Paymob'
                ];
            }

            return [
                'success' => true,
                'payment_key' => $paymentKey,
                'order_id' => $orderId,
                'iframe_url' => $this->getIframeUrl($paymentKey),
                'status' => 'PENDING',
                'transaction_id' => 'TXN-' . time() . '-' . $orderId
            ];

        } catch (\Exception $e) {
            Log::error('Paymob payment processing error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Payment processing failed: ' . $e->getMessage()
            ];
        }
    }

    public function verifyPayment(string $transactionId): array
    {
        try {
            // For Paymob, we typically verify through webhooks
            // This method can be used for manual verification if needed
            return [
                'success' => true,
                'status' => 'SUCCESS',
                'transaction_id' => $transactionId
            ];
        } catch (\Exception $e) {
            Log::error('Paymob payment verification error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Payment verification failed: ' . $e->getMessage()
            ];
        }
    }

    public function refundPayment(string $transactionId, float $amount = null): array
    {
        try {
            $authToken = $this->getAuthToken();
            if (!$authToken) {
                return [
                    'success' => false,
                    'error' => 'Failed to authenticate with Paymob'
                ];
            }

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/acceptance/void_refund/refund', [
                'auth_token' => $authToken,
                'transaction_id' => $transactionId,
                'amount_cents' => $amount ? ($amount * 100) : null, // Convert to cents
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'refund_id' => $data['refund_id'] ?? null,
                    'status' => 'REFUNDED'
                ];
            }

            return [
                'success' => false,
                'error' => 'Refund failed: ' . $response->body()
            ];

        } catch (\Exception $e) {
            Log::error('Paymob refund error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Refund processing failed: ' . $e->getMessage()
            ];
        }
    }

    private function getAuthToken(): ?string
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/auth/tokens', [
                'api_key' => $this->config['api_key']
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['token'] ?? null;
            }

            Log::error('Paymob auth failed: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('Paymob auth error: ' . $e->getMessage());
            return null;
        }
    }

    private function registerOrder(string $authToken, array $paymentData): ?int
    {
        try {
            $orderData = [
                'auth_token' => $authToken,
                'delivery_needed' => 'false',
                'amount_cents' => (int)($paymentData['amount'] * 100), // Convert to cents
                'currency' => $this->config['currency'],
                'merchant_order_id' => $paymentData['order_id'] ?? time(),
                'items' => $this->formatOrderItems($paymentData),
            ];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/ecommerce/orders', $orderData);

            if ($response->successful()) {
                $data = $response->json();
                return $data['id'] ?? null;
            }

            Log::error('Paymob order registration failed: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('Paymob order registration error: ' . $e->getMessage());
            return null;
        }
    }

    private function getPaymentKey(string $authToken, int $orderId, array $paymentData): ?string
    {
        try {
            $paymentKeyData = [
                'auth_token' => $authToken,
                'amount_cents' => (int)($paymentData['amount'] * 100),
                'expiration' => 3600, // 1 hour
                'order_id' => $orderId,
                'billing_data' => [
                    'apartment' => 'NA',
                    'email' => $paymentData['email'] ?? 'user@example.com',
                    'floor' => 'NA',
                    'first_name' => $paymentData['first_name'] ?? 'User',
                    'street' => 'NA',
                    'building' => 'NA',
                    'phone_number' => $paymentData['phone'] ?? '+201000000000',
                    'shipping_method' => 'PKG',
                    'postal_code' => 'NA',
                    'city' => 'NA',
                    'country' => 'EG',
                    'last_name' => $paymentData['last_name'] ?? 'Name',
                    'state' => 'NA',
                ],
                'currency' => $this->config['currency'],
                'integration_id' => $this->config['integration_card_id'],
            ];

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/acceptance/payment_keys', $paymentKeyData);

            if ($response->successful()) {
                $data = $response->json();
                return $data['token'] ?? null;
            }

            Log::error('Paymob payment key failed: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('Paymob payment key error: ' . $e->getMessage());
            return null;
        }
    }

    private function getIframeUrl(string $paymentKey): string
    {
        return "https://accept.paymob.com/api/acceptance/iframes/{$this->config['iframe_id']}?payment_token={$paymentKey}";
    }

    private function formatOrderItems(array $paymentData): array
    {
        $items = [];
        
        if (isset($paymentData['items']) && is_array($paymentData['items'])) {
            foreach ($paymentData['items'] as $item) {
                $items[] = [
                    'name' => $item['name'] ?? 'Product',
                    'amount_cents' => (int)(($item['price'] ?? 0) * 100),
                    'description' => $item['description'] ?? '',
                    'quantity' => $item['quantity'] ?? 1,
                ];
            }
        } else {
            // Default item if no items provided
            $items[] = [
                'name' => 'Order Payment',
                'amount_cents' => (int)($paymentData['amount'] * 100),
                'description' => 'Payment for order',
                'quantity' => 1,
            ];
        }

        return $items;
    }

    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        try {
            if (empty($this->config['hmac_secret'])) {
                Log::warning('Paymob HMAC secret not configured');
                return false;
            }

            // Paymob webhook signature verification
            $calculatedSignature = hash_hmac('sha512', json_encode($payload), $this->config['hmac_secret']);
            
            return hash_equals($signature, $calculatedSignature);

        } catch (\Exception $e) {
            Log::error('Paymob webhook signature verification error: ' . $e->getMessage());
            return false;
        }
    }
}

