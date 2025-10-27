<?php

namespace App\Services\PaymentGateways;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Payment Gateway Interface
 * All payment gateways must implement this interface
 */
interface PaymentGatewayInterface
{
    /**
     * Process a payment
     */
    public function processPayment(array $paymentData): array;
    
    /**
     * Verify a payment
     */
    public function verifyPayment(string $transactionId): array;
    
    /**
     * Refund a payment
     */
    public function refundPayment(string $transactionId, float $amount = null): array;
    
    /**
     * Get payment status
     */
    public function getPaymentStatus(string $transactionId): array;
    
    /**
     * Get supported currencies
     */
    public function getSupportedCurrencies(): array;
    
    /**
     * Get gateway name
     */
    public function getName(): string;
    
    /**
     * Check if gateway is available
     */
    public function isAvailable(): bool;
}

/**
 * Stripe Payment Gateway
 */
class StripeGateway implements PaymentGatewayInterface
{
    private $secretKey;
    private $publishableKey;
    private $webhookSecret;
    
    public function __construct()
    {
        $this->secretKey = config('payment.stripe.secret_key');
        $this->publishableKey = config('payment.stripe.publishable_key');
        $this->webhookSecret = config('payment.stripe.webhook_secret');
    }
    
    public function processPayment(array $paymentData): array
    {
        try {
            \Stripe\Stripe::setApiKey($this->secretKey);
            
            $intent = \Stripe\PaymentIntent::create([
                'amount' => $paymentData['amount'] * 100, // Convert to cents
                'currency' => strtolower($paymentData['currency']),
                'payment_method' => $paymentData['payment_method_id'],
                'confirmation_method' => 'manual',
                'confirm' => true,
                'metadata' => [
                    'order_id' => $paymentData['order_id'],
                    'user_id' => $paymentData['user_id'],
                ],
            ]);
            
            return [
                'success' => true,
                'transaction_id' => $intent->id,
                'status' => $intent->status,
                'client_secret' => $intent->client_secret,
                'requires_action' => $intent->status === 'requires_action',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ];
        }
    }
    
    public function verifyPayment(string $transactionId): array
    {
        try {
            \Stripe\Stripe::setApiKey($this->secretKey);
            
            $intent = \Stripe\PaymentIntent::retrieve($transactionId);
            
            return [
                'success' => true,
                'status' => $intent->status,
                'amount' => $intent->amount / 100,
                'currency' => strtoupper($intent->currency),
                'metadata' => $intent->metadata,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function refundPayment(string $transactionId, float $amount = null): array
    {
        try {
            \Stripe\Stripe::setApiKey($this->secretKey);
            
            $refund = \Stripe\Refund::create([
                'payment_intent' => $transactionId,
                'amount' => $amount ? $amount * 100 : null, // Convert to cents
            ]);
            
            return [
                'success' => true,
                'refund_id' => $refund->id,
                'status' => $refund->status,
                'amount' => $refund->amount / 100,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getPaymentStatus(string $transactionId): array
    {
        return $this->verifyPayment($transactionId);
    }
    
    public function getSupportedCurrencies(): array
    {
        return ['SAR', 'USD', 'EUR', 'GBP', 'AED', 'KWD', 'QAR', 'BHD', 'OMR'];
    }
    
    public function getName(): string
    {
        return 'Stripe';
    }
    
    public function isAvailable(): bool
    {
        return !empty($this->secretKey) && !empty($this->publishableKey);
    }
}

/**
 * PayPal Payment Gateway
 */
class PayPalGateway implements PaymentGatewayInterface
{
    private $clientId;
    private $clientSecret;
    private $mode; // sandbox or live
    
    public function __construct()
    {
        $this->clientId = config('payment.paypal.client_id');
        $this->clientSecret = config('payment.paypal.client_secret');
        $this->mode = config('payment.paypal.mode', 'sandbox');
    }
    
    public function processPayment(array $paymentData): array
    {
        try {
            $accessToken = $this->getAccessToken();
            
            $orderData = [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'amount' => [
                            'currency_code' => $paymentData['currency'],
                            'value' => number_format($paymentData['amount'], 2),
                        ],
                        'reference_id' => $paymentData['order_id'],
                    ]
                ],
                'application_context' => [
                    'return_url' => config('app.url') . '/payment/paypal/return',
                    'cancel_url' => config('app.url') . '/payment/paypal/cancel',
                ]
            ];
            
            $response = $this->makeRequest('POST', '/v2/checkout/orders', $orderData, $accessToken);
            
            return [
                'success' => true,
                'transaction_id' => $response['id'],
                'status' => $response['status'],
                'approval_url' => $response['links'][1]['href'], // Approve link
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function verifyPayment(string $transactionId): array
    {
        try {
            $accessToken = $this->getAccessToken();
            $response = $this->makeRequest('GET', "/v2/checkout/orders/{$transactionId}", null, $accessToken);
            
            return [
                'success' => true,
                'status' => $response['status'],
                'amount' => $response['purchase_units'][0]['amount']['value'],
                'currency' => $response['purchase_units'][0]['amount']['currency_code'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function refundPayment(string $transactionId, float $amount = null): array
    {
        // PayPal refund implementation
        return [
            'success' => false,
            'error' => 'PayPal refund not implemented yet',
        ];
    }
    
    public function getPaymentStatus(string $transactionId): array
    {
        return $this->verifyPayment($transactionId);
    }
    
    public function getSupportedCurrencies(): array
    {
        return ['SAR', 'USD', 'EUR', 'GBP', 'AED'];
    }
    
    public function getName(): string
    {
        return 'PayPal';
    }
    
    public function isAvailable(): bool
    {
        return !empty($this->clientId) && !empty($this->clientSecret);
    }
    
    private function getAccessToken(): string
    {
        $response = $this->makeRequest('POST', '/v1/oauth2/token', [
            'grant_type' => 'client_credentials',
        ], null, true);
        
        return $response['access_token'];
    }
    
    private function makeRequest(string $method, string $endpoint, array $data = null, string $accessToken = null, bool $isAuth = false): array
    {
        $baseUrl = $this->mode === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
        $url = $baseUrl . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        
        if ($accessToken) {
            $headers[] = "Authorization: Bearer {$accessToken}";
        }
        
        if ($isAuth) {
            $auth = base64_encode($this->clientId . ':' . $this->clientSecret);
            $headers[] = "Authorization: Basic {$auth}";
        }
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) {
            throw new \Exception("PayPal API Error: HTTP {$httpCode}");
        }
        
        return json_decode($response, true);
    }
}

/**
 * PayTabs Payment Gateway (Middle East)
 */
class PayTabsGateway implements PaymentGatewayInterface
{
    private $merchantEmail;
    private $secretKey;
    private $profileId;
    
    public function __construct()
    {
        $this->merchantEmail = config('payment.paytabs.merchant_email');
        $this->secretKey = config('payment.paytabs.secret_key');
        $this->profileId = config('payment.paytabs.profile_id');
    }
    
    public function processPayment(array $paymentData): array
    {
        try {
            $requestData = [
                'profile_id' => $this->profileId,
                'tran_type' => 'sale',
                'tran_class' => 'ecom',
                'cart_id' => $paymentData['order_id'],
                'cart_currency' => $paymentData['currency'],
                'cart_amount' => $paymentData['amount'],
                'cart_description' => $paymentData['description'] ?? 'Order Payment',
                'paypage_lang' => 'ar',
                'customer_details' => [
                    'name' => $paymentData['customer_name'],
                    'email' => $paymentData['customer_email'],
                    'phone' => $paymentData['customer_phone'],
                    'street1' => $paymentData['customer_address'],
                    'city' => $paymentData['customer_city'],
                    'state' => $paymentData['customer_city'],
                    'country' => 'SA',
                    'zip' => $paymentData['customer_postal_code'] ?? '12345',
                ],
                'return' => config('app.url') . '/payment/paytabs/return',
                'callback' => config('app.url') . '/payment/paytabs/callback',
            ];
            
            $response = $this->makeRequest('POST', '/payment/request', $requestData);
            
            return [
                'success' => true,
                'transaction_id' => $response['tran_ref'],
                'status' => 'pending',
                'payment_url' => $response['redirect_url'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function verifyPayment(string $transactionId): array
    {
        try {
            $response = $this->makeRequest('POST', '/payment/query', [
                'profile_id' => $this->profileId,
                'tran_ref' => $transactionId,
            ]);
            
            return [
                'success' => true,
                'status' => $response['payment_result']['response_status'],
                'amount' => $response['cart_amount'],
                'currency' => $response['cart_currency'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function refundPayment(string $transactionId, float $amount = null): array
    {
        try {
            $response = $this->makeRequest('POST', '/payment/refund', [
                'profile_id' => $this->profileId,
                'tran_ref' => $transactionId,
                'refund_amount' => $amount,
            ]);
            
            return [
                'success' => true,
                'refund_id' => $response['refund_ref'],
                'status' => $response['refund_result']['response_status'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getPaymentStatus(string $transactionId): array
    {
        return $this->verifyPayment($transactionId);
    }
    
    public function getSupportedCurrencies(): array
    {
        return ['SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'USD', 'EUR'];
    }
    
    public function getName(): string
    {
        return 'PayTabs';
    }
    
    public function isAvailable(): bool
    {
        return !empty($this->merchantEmail) && !empty($this->secretKey) && !empty($this->profileId);
    }
    
    private function makeRequest(string $method, string $endpoint, array $data): array
    {
        $url = 'https://secure.paytabs.sa' . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: ' . $this->secretKey,
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) {
            throw new \Exception("PayTabs API Error: HTTP {$httpCode}");
        }
        
        return json_decode($response, true);
    }
}

/**
 * Tamara Payment Gateway (Buy Now, Pay Later)
 */
class TamaraGateway implements PaymentGatewayInterface
{
    private $apiUrl;
    private $apiToken;
    private $merchantId;
    
    public function __construct()
    {
        $this->apiUrl = config('payment.tamara.api_url');
        $this->apiToken = config('payment.tamara.api_token');
        $this->merchantId = config('payment.tamara.merchant_id');
    }
    
    public function processPayment(array $paymentData): array
    {
        try {
            $orderData = [
                'order_reference_id' => $paymentData['order_id'],
                'total_amount' => [
                    'amount' => number_format($paymentData['amount'], 2),
                    'currency' => $paymentData['currency'],
                ],
                'items' => $paymentData['items'] ?? [],
                'consumer' => [
                    'first_name' => $paymentData['customer_name'],
                    'last_name' => $paymentData['customer_last_name'] ?? '',
                    'email' => $paymentData['customer_email'],
                    'phone_number' => $paymentData['customer_phone'],
                ],
                'billing_address' => [
                    'first_name' => $paymentData['customer_name'],
                    'last_name' => $paymentData['customer_last_name'] ?? '',
                    'line1' => $paymentData['customer_address'],
                    'city' => $paymentData['customer_city'],
                    'country_code' => 'SA',
                ],
                'shipping_address' => [
                    'first_name' => $paymentData['customer_name'],
                    'last_name' => $paymentData['customer_last_name'] ?? '',
                    'line1' => $paymentData['customer_address'],
                    'city' => $paymentData['customer_city'],
                    'country_code' => 'SA',
                ],
                'merchant_urls' => [
                    'success' => config('app.url') . '/payment/tamara/success',
                    'failure' => config('app.url') . '/payment/tamara/failure',
                    'cancel' => config('app.url') . '/payment/tamara/cancel',
                    'notification' => config('app.url') . '/payment/tamara/notification',
                ],
            ];
            
            $response = $this->makeRequest('POST', '/checkout/sessions', $orderData);
            
            return [
                'success' => true,
                'transaction_id' => $response['order_id'],
                'status' => 'pending',
                'checkout_url' => $response['checkout_url'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function verifyPayment(string $transactionId): array
    {
        try {
            $response = $this->makeRequest('GET', "/orders/{$transactionId}");
            
            return [
                'success' => true,
                'status' => $response['status'],
                'amount' => $response['total_amount']['amount'],
                'currency' => $response['total_amount']['currency'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function refundPayment(string $transactionId, float $amount = null): array
    {
        try {
            $response = $this->makeRequest('POST', "/orders/{$transactionId}/refunds", [
                'refund_amount' => [
                    'amount' => number_format($amount, 2),
                    'currency' => 'SAR',
                ],
            ]);
            
            return [
                'success' => true,
                'refund_id' => $response['refund_id'],
                'status' => $response['status'],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    public function getPaymentStatus(string $transactionId): array
    {
        return $this->verifyPayment($transactionId);
    }
    
    public function getSupportedCurrencies(): array
    {
        return ['SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR'];
    }
    
    public function getName(): string
    {
        return 'Tamara';
    }
    
    public function isAvailable(): bool
    {
        return !empty($this->apiUrl) && !empty($this->apiToken) && !empty($this->merchantId);
    }
    
    private function makeRequest(string $method, string $endpoint, array $data = null): array
    {
        $url = $this->apiUrl . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiToken,
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode >= 400) {
            throw new \Exception("Tamara API Error: HTTP {$httpCode}");
        }
        
        return json_decode($response, true);
    }
}

/**
 * Payment Gateway Manager
 */
class PaymentGatewayManager
{
    private $gateways = [];
    
    public function __construct()
    {
        $this->registerGateways();
    }
    
    private function registerGateways(): void
    {
        $this->gateways = [
            'stripe' => new StripeGateway(),
            'paypal' => new PayPalGateway(),
            'paytabs' => new PayTabsGateway(),
            'tamara' => new TamaraGateway(),
            'paymob' => new PaymobGateway(),
        ];
    }
    
    public function getGateway(string $name): ?PaymentGatewayInterface
    {
        return $this->gateways[$name] ?? null;
    }
    
    public function getAvailableGateways(): array
    {
        return array_filter($this->gateways, function ($gateway) {
            return $gateway->isAvailable();
        });
    }
    
    public function getAllGateways(): array
    {
        return $this->gateways;
    }
    
    public function processPayment(string $gatewayName, array $paymentData): array
    {
        $gateway = $this->getGateway($gatewayName);
        
        if (!$gateway) {
            return [
                'success' => false,
                'error' => "Gateway '{$gatewayName}' not found",
            ];
        }
        
        if (!$gateway->isAvailable()) {
            return [
                'success' => false,
                'error' => "Gateway '{$gatewayName}' is not available",
            ];
        }
        
        return $gateway->processPayment($paymentData);
    }
    
    public function verifyPayment(string $gatewayName, string $transactionId): array
    {
        $gateway = $this->getGateway($gatewayName);
        
        if (!$gateway) {
            return [
                'success' => false,
                'error' => "Gateway '{$gatewayName}' not found",
            ];
        }
        
        return $gateway->verifyPayment($transactionId);
    }
    
    public function refundPayment(string $gatewayName, string $transactionId, float $amount = null): array
    {
        $gateway = $this->getGateway($gatewayName);
        
        if (!$gateway) {
            return [
                'success' => false,
                'error' => "Gateway '{$gatewayName}' not found",
            ];
        }
        
        return $gateway->refundPayment($transactionId, $amount);
    }
}



