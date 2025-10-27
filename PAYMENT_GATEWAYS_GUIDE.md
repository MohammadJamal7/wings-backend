# 💳 Payment Gateway Integration Guide

## 🚀 **AVAILABLE PAYMENT GATEWAYS**

### **✅ Currently Supported:**

#### **1. Stripe** 🌟
- **Best for**: International payments, credit/debit cards
- **Currencies**: SAR, USD, EUR, GBP, AED, KWD, QAR, BHD, OMR
- **Features**: 3D Secure, Apple Pay, Google Pay, recurring payments
- **Setup**: Easy, developer-friendly
- **Fees**: 2.9% + 30¢ per transaction

#### **2. PayPal** 💙
- **Best for**: Global payments, buyer protection
- **Currencies**: SAR, USD, EUR, GBP, AED
- **Features**: Express checkout, recurring payments
- **Setup**: Moderate complexity
- **Fees**: 3.4% + fixed fee per transaction

#### **3. PayTabs** 🇸🇦
- **Best for**: Middle East, Saudi Arabia
- **Currencies**: SAR, AED, KWD, QAR, BHD, OMR, USD, EUR
- **Features**: Local payment methods, Arabic support
- **Setup**: Easy for Middle East
- **Fees**: Competitive rates for MENA region

#### **4. Tamara** 🛍️
- **Best for**: Buy now, pay later (BNPL)
- **Currencies**: SAR, AED, KWD, QAR, BHD, OMR
- **Features**: Split payments, no interest
- **Setup**: Easy integration
- **Fees**: Merchant pays fees

#### **5. Tabby** 💳
- **Best for**: Buy now, pay later (BNPL)
- **Currencies**: SAR, AED, KWD, QAR, BHD, OMR
- **Features**: 4 interest-free payments
- **Setup**: Easy integration
- **Fees**: Merchant pays fees

#### **6. Razorpay** 🇮🇳
- **Best for**: India, Middle East
- **Currencies**: SAR, USD, EUR, GBP, AED
- **Features**: Multiple payment methods
- **Setup**: Easy for Indian/Middle East markets
- **Fees**: Competitive rates

#### **7. Square** ⬜
- **Best for**: US, UK, Canada, Australia
- **Currencies**: SAR, USD, EUR, GBP, CAD, AUD
- **Features**: Point of sale integration
- **Setup**: Moderate complexity
- **Fees**: 2.9% + 30¢ per transaction

#### **8. STC Pay** 📱
- **Best for**: Saudi Arabia
- **Currencies**: SAR
- **Features**: Mobile payments, local integration
- **Setup**: Saudi-specific
- **Fees**: Competitive local rates

#### **9. Mada** 🏦
- **Best for**: Saudi Arabia
- **Currencies**: SAR
- **Features**: National payment system
- **Setup**: Saudi-specific
- **Fees**: Government-regulated rates

#### **10. Apple Pay** 🍎
- **Best for**: iOS users
- **Currencies**: SAR, USD, EUR, GBP, AED
- **Features**: Touch ID, Face ID, secure
- **Setup**: Requires Apple Developer account
- **Fees**: Same as underlying payment method

#### **11. Google Pay** 📱
- **Best for**: Android users
- **Currencies**: SAR, USD, EUR, GBP, AED
- **Features**: Fingerprint, PIN, secure
- **Setup**: Requires Google Developer account
- **Fees**: Same as underlying payment method

---

## 🔧 **HOW TO INTEGRATE PAYMENT GATEWAYS**

### **Step 1: Install Required Packages**

```bash
# Install Stripe PHP SDK
composer require stripe/stripe-php

# Install PayPal SDK (if using PayPal)
composer require paypal/rest-api-sdk-php

# Install Guzzle HTTP (for API calls)
composer require guzzlehttp/guzzle
```

### **Step 2: Configure Environment Variables**

Add the following to your `.env` file:

```env
# Copy from payment_gateways.env.example
PAYMENT_DEFAULT_GATEWAY=stripe
STRIPE_SECRET_KEY=sk_test_your_key_here
STRIPE_PUBLISHABLE_KEY=pk_test_your_key_here
# ... (see payment_gateways.env.example for full list)
```

### **Step 3: Register Payment Service Provider**

Add to `config/app.php`:

```php
'providers' => [
    // ... other providers
    App\Services\PaymentGateways\PaymentGatewayManager::class,
],
```

### **Step 4: Test Integration**

```bash
# Test payment gateway availability
php artisan tinker
>>> app(\App\Services\PaymentGateways\PaymentGatewayManager::class)->getAvailableGateways()
```

---

## 📱 **FLUTTER INTEGRATION**

### **Step 1: Add Payment Dependencies**

Add to `pubspec.yaml`:

```yaml
dependencies:
  # Stripe Flutter SDK
  flutter_stripe: ^9.0.0
  
  # PayPal Flutter SDK
  paypal_flutter: ^1.0.0
  
  # HTTP for API calls
  http: ^1.1.0
```

### **Step 2: Create Payment Service**

```dart
// lib/core/services/payment_service.dart
class PaymentService {
  static PaymentService? _instance;
  static PaymentService get instance => _instance ??= PaymentService._();
  PaymentService._();

  final http.Client _client = http.Client();
  final Duration _timeout = AppConfig.apiTimeout;

  // Get available payment gateways
  Future<ApiResponse<List<PaymentGateway>>> getAvailableGateways() async {
    try {
      final uri = Uri.parse('${ApiEndpoints.baseUrl}/payment/gateways');
      
      final response = await _client
          .get(uri, headers: _authHeaders)
          .timeout(_timeout);

      return _handleResponse<List<PaymentGateway>>(
        response,
        (data) => (data['gateways'] as List)
            .map((gateway) => PaymentGateway.fromJson(gateway))
            .toList(),
      );
    } catch (e) {
      return _handleError<List<PaymentGateway>>(e);
    }
  }

  // Process order payment
  Future<ApiResponse<PaymentResult>> processOrderPayment({
    required int orderId,
    required String gateway,
    required Map<String, dynamic> paymentMethodData,
  }) async {
    try {
      final uri = Uri.parse('${ApiEndpoints.baseUrl}/payment/order');
      
      final body = {
        'order_id': orderId,
        'gateway': gateway,
        'payment_method_data': paymentMethodData,
      };

      final response = await _client
          .post(uri, headers: _authHeaders, body: jsonEncode(body))
          .timeout(_timeout);

      return _handleResponse<PaymentResult>(
        response,
        (data) => PaymentResult.fromJson(data),
      );
    } catch (e) {
      return _handleError<PaymentResult>(e);
    }
  }

  // Process subscription payment
  Future<ApiResponse<PaymentResult>> processSubscriptionPayment({
    required String subscriptionId,
    required String gateway,
    required Map<String, dynamic> paymentMethodData,
  }) async {
    try {
      final uri = Uri.parse('${ApiEndpoints.baseUrl}/payment/subscription');
      
      final body = {
        'subscription_id': subscriptionId,
        'gateway': gateway,
        'payment_method_data': paymentMethodData,
      };

      final response = await _client
          .post(uri, headers: _authHeaders, body: jsonEncode(body))
          .timeout(_timeout);

      return _handleResponse<PaymentResult>(
        response,
        (data) => PaymentResult.fromJson(data),
      );
    } catch (e) {
      return _handleError<PaymentResult>(e);
    }
  }

  // Verify payment
  Future<ApiResponse<PaymentStatus>> verifyPayment({
    required String transactionId,
    required String gateway,
  }) async {
    try {
      final uri = Uri.parse('${ApiEndpoints.baseUrl}/payment/verify');
      
      final body = {
        'transaction_id': transactionId,
        'gateway': gateway,
      };

      final response = await _client
          .post(uri, headers: _authHeaders, body: jsonEncode(body))
          .timeout(_timeout);

      return _handleResponse<PaymentStatus>(
        response,
        (data) => PaymentStatus.fromJson(data['payment_status']),
      );
    } catch (e) {
      return _handleError<PaymentStatus>(e);
    }
  }

  // Get payment history
  Future<ApiResponse<List<Payment>>> getPaymentHistory({
    String? status,
    String? method,
    String? type,
    String? dateFrom,
    String? dateTo,
    int? page,
    int? perPage,
  }) async {
    try {
      final queryParams = <String, String>{};
      if (status != null) queryParams['status'] = status;
      if (method != null) queryParams['method'] = method;
      if (type != null) queryParams['type'] = type;
      if (dateFrom != null) queryParams['date_from'] = dateFrom;
      if (dateTo != null) queryParams['date_to'] = dateTo;
      if (page != null) queryParams['page'] = page.toString();
      if (perPage != null) queryParams['per_page'] = perPage.toString();

      final uri = _buildUri('/payment/history', queryParams);
      
      final response = await _client
          .get(uri, headers: _authHeaders)
          .timeout(_timeout);

      return _handleResponse<List<Payment>>(
        response,
        (data) => (data['payments']['data'] as List)
            .map((payment) => Payment.fromJson(payment))
            .toList(),
      );
    } catch (e) {
      return _handleError<List<Payment>>(e);
    }
  }

  // Refund payment
  Future<ApiResponse<RefundResult>> refundPayment({
    required String transactionId,
    required String gateway,
    double? amount,
    String? reason,
  }) async {
    try {
      final uri = Uri.parse('${ApiEndpoints.baseUrl}/payment/refund');
      
      final body = {
        'transaction_id': transactionId,
        'gateway': gateway,
        if (amount != null) 'amount': amount,
        if (reason != null) 'reason': reason,
      };

      final response = await _client
          .post(uri, headers: _authHeaders, body: jsonEncode(body))
          .timeout(_timeout);

      return _handleResponse<RefundResult>(
        response,
        (data) => RefundResult.fromJson(data),
      );
    } catch (e) {
      return _handleError<RefundResult>(e);
    }
  }
}
```

### **Step 3: Create Payment Models**

```dart
// lib/core/models/payment_models.dart
class PaymentGateway {
  final String name;
  final String displayName;
  final List<String> supportedCurrencies;
  final bool isAvailable;

  PaymentGateway({
    required this.name,
    required this.displayName,
    required this.supportedCurrencies,
    required this.isAvailable,
  });

  factory PaymentGateway.fromJson(Map<String, dynamic> json) {
    return PaymentGateway(
      name: json['name'],
      displayName: json['display_name'],
      supportedCurrencies: List<String>.from(json['supported_currencies']),
      isAvailable: json['is_available'],
    );
  }
}

class PaymentResult {
  final Payment payment;
  final Order? order;
  final Subscription? subscription;
  final Map<String, dynamic> gatewayResponse;

  PaymentResult({
    required this.payment,
    this.order,
    this.subscription,
    required this.gatewayResponse,
  });

  factory PaymentResult.fromJson(Map<String, dynamic> json) {
    return PaymentResult(
      payment: Payment.fromJson(json['payment']),
      order: json['order'] != null ? Order.fromJson(json['order']) : null,
      subscription: json['subscription'] != null ? Subscription.fromJson(json['subscription']) : null,
      gatewayResponse: json['gateway_response'],
    );
  }
}

class PaymentStatus {
  final bool success;
  final String status;
  final double? amount;
  final String? currency;
  final Map<String, dynamic>? metadata;

  PaymentStatus({
    required this.success,
    required this.status,
    this.amount,
    this.currency,
    this.metadata,
  });

  factory PaymentStatus.fromJson(Map<String, dynamic> json) {
    return PaymentStatus(
      success: json['success'],
      status: json['status'],
      amount: json['amount']?.toDouble(),
      currency: json['currency'],
      metadata: json['metadata'],
    );
  }
}

class RefundResult {
  final Payment refund;
  final Map<String, dynamic> gatewayResponse;

  RefundResult({
    required this.refund,
    required this.gatewayResponse,
  });

  factory RefundResult.fromJson(Map<String, dynamic> json) {
    return RefundResult(
      refund: Payment.fromJson(json['refund']),
      gatewayResponse: json['gateway_response'],
    );
  }
}
```

---

## 🎯 **RECOMMENDED PAYMENT GATEWAY SETUP**

### **For Saudi Arabia:**
1. **Primary**: PayTabs (local, Arabic support)
2. **Secondary**: Stripe (international)
3. **BNPL**: Tamara + Tabby
4. **Mobile**: STC Pay + Apple Pay + Google Pay

### **For Middle East:**
1. **Primary**: PayTabs (MENA region)
2. **Secondary**: Stripe (international)
3. **BNPL**: Tamara + Tabby
4. **Mobile**: Apple Pay + Google Pay

### **For International:**
1. **Primary**: Stripe (global)
2. **Secondary**: PayPal (buyer trust)
3. **BNPL**: Available in supported regions
4. **Mobile**: Apple Pay + Google Pay

---

## 🔒 **SECURITY CONSIDERATIONS**

### **1. PCI Compliance**
- Never store credit card details
- Use tokenization
- Implement proper encryption

### **2. Webhook Security**
- Verify webhook signatures
- Use HTTPS only
- Implement idempotency

### **3. Fraud Prevention**
- Implement 3D Secure
- Use address verification
- Monitor suspicious transactions

### **4. Data Protection**
- Encrypt sensitive data
- Implement proper logging
- Follow GDPR/CCPA guidelines

---

## 📊 **TESTING PAYMENT GATEWAYS**

### **Test Cards (Stripe)**
```
Success: 4242424242424242
Decline: 4000000000000002
3D Secure: 4000002500003155
```

### **Test Cards (PayPal)**
```
Success: Use PayPal sandbox accounts
Decline: Use invalid card numbers
```

### **Test Cards (PayTabs)**
```
Success: 4111111111111111
Decline: 4000000000000002
```

---

## 🚀 **QUICK START**

1. **Choose your primary gateway** (recommend Stripe for international, PayTabs for MENA)
2. **Get API credentials** from the gateway
3. **Add credentials to .env** file
4. **Test with sandbox mode** first
5. **Implement in Flutter** using the PaymentService
6. **Test thoroughly** before going live
7. **Monitor transactions** and implement webhooks

---

## 📞 **SUPPORT**

- **Stripe**: https://support.stripe.com
- **PayPal**: https://developer.paypal.com/support
- **PayTabs**: https://support.paytabs.com
- **Tamara**: https://developers.tamara.co
- **Tabby**: https://docs.tabby.ai

---

## 🎉 **YOU'RE READY!**

Your Wings app now supports **11 payment gateways** with:
- ✅ **Complete backend integration**
- ✅ **Flutter service ready**
- ✅ **Security best practices**
- ✅ **Webhook support**
- ✅ **Refund capabilities**
- ✅ **Payment history**
- ✅ **Multi-currency support**

Choose your gateways, configure them, and start accepting payments! 💳🚀




