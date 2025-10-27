<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\Product;
use App\Models\Category;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Coupon;

class ShopController extends Controller
{
    // ===== CATEGORIES =====

    /**
     * Get all active categories
     */
    public function getCategories(): JsonResponse
    {
        try {
            $categories = Category::active()
                ->ordered()
                ->get();

            return response()->json([
                'categories' => $categories,
                'message' => 'Categories retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve categories: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get category with products
     */
    public function getCategory($id): JsonResponse
    {
        try {
            $category = Category::with(['products' => function ($query) {
                $query->active()->inStock();
            }])->findOrFail($id);

            return response()->json([
                'category' => $category,
                'message' => 'Category retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Category not found'
            ], 404);
        }
    }

    // ===== PRODUCTS =====

    /**
     * Get all products with filters
     */
    public function getProducts(Request $request): JsonResponse
    {
        try {
            $query = Product::with('category')->active();

            // Apply filters
            if ($request->has('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->has('search')) {
                $query->search($request->search);
            }

            if ($request->has('featured')) {
                $query->featured();
            }

            if ($request->has('on_sale')) {
                $query->onSale();
            }

            if ($request->has('in_stock')) {
                $query->inStock();
            }

            // Sorting
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');
            $query->orderBy($sortBy, $sortOrder);

            // Pagination
            $perPage = $request->get('per_page', 20);
            $products = $query->paginate($perPage);

            return response()->json([
                'products' => $products,
                'message' => 'Products retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve products: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get product details
     */
    public function getProduct($id): JsonResponse
    {
        try {
            $product = Product::with('category')->findOrFail($id);
            
            // Increment view count
            $product->incrementViewCount();

            return response()->json([
                'product' => $product,
                'message' => 'Product retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Product not found'
            ], 404);
        }
    }

    /**
     * Get featured products
     */
    public function getFeaturedProducts(): JsonResponse
    {
        try {
            $products = Product::with('category')
                ->active()
                ->featured()
                ->inStock()
                ->orderBy('sort_order')
                ->limit(10)
                ->get();

            return response()->json([
                'products' => $products,
                'message' => 'Featured products retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve featured products: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get products on sale
     */
    public function getProductsOnSale(): JsonResponse
    {
        try {
            $products = Product::with('category')
                ->active()
                ->onSale()
                ->inStock()
                ->orderBy('discount_price')
                ->limit(20)
                ->get();

            return response()->json([
                'products' => $products,
                'message' => 'Products on sale retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve products on sale: ' . $e->getMessage()
            ], 500);
        }
    }

    // ===== CART =====

    /**
     * Get user's cart items
     */
    public function getCart(): JsonResponse
    {
        try {
            $cartItems = CartItem::with('product.category')
                ->where('user_id', Auth::id())
                ->get();

            $subtotal = $cartItems->sum('total_price');
            $totalItems = $cartItems->sum('quantity');

            return response()->json([
                'cart_items' => $cartItems,
                'subtotal' => $subtotal,
                'total_items' => $totalItems,
                'message' => 'Cart retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve cart: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add item to cart
     */
    public function addToCart(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|exists:products,id',
                'quantity' => 'required|integer|min:1',
                'selected_options' => 'nullable|array',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $product = Product::findOrFail($request->product_id);

            if (!$product->is_active) {
                return response()->json([
                    'message' => 'Product is not available'
                ], 422);
            }

            if ($product->stock_quantity < $request->quantity) {
                return response()->json([
                    'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                ], 422);
            }

            // Check if item already exists in cart
            $cartItem = CartItem::where('user_id', Auth::id())
                ->where('product_id', $request->product_id)
                ->first();

            if ($cartItem) {
                // Update existing item
                $newQuantity = $cartItem->quantity + $request->quantity;
                if ($product->stock_quantity < $newQuantity) {
                    return response()->json([
                        'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                    ], 422);
                }
                $cartItem->update([
                    'quantity' => $newQuantity,
                    'price' => $product->price,
                    'discount_price' => $product->discount_price,
                    'selected_options' => $request->selected_options,
                    'notes' => $request->notes,
                ]);
            } else {
                // Create new cart item
                $cartItem = CartItem::create([
                    'user_id' => Auth::id(),
                    'product_id' => $request->product_id,
                    'quantity' => $request->quantity,
                    'price' => $product->price,
                    'discount_price' => $product->discount_price,
                    'selected_options' => $request->selected_options,
                    'notes' => $request->notes,
                ]);
            }

            return response()->json([
                'cart_item' => $cartItem->load('product.category'),
                'message' => 'Item added to cart successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to add item to cart: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateCartItem(Request $request, $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'quantity' => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $cartItem = CartItem::where('user_id', Auth::id())
                ->where('id', $id)
                ->firstOrFail();

            $product = $cartItem->product;

            if (!$product->is_active) {
                return response()->json([
                    'message' => 'Product is not available'
                ], 422);
            }

            if ($product->stock_quantity < $request->quantity) {
                return response()->json([
                    'message' => 'Insufficient stock. Available: ' . $product->stock_quantity
                ], 422);
            }

            $cartItem->update([
                'quantity' => $request->quantity,
                'price' => $product->price,
                'discount_price' => $product->discount_price,
            ]);

            return response()->json([
                'cart_item' => $cartItem->load('product.category'),
                'message' => 'Cart item updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update cart item: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove item from cart
     */
    public function removeFromCart($id): JsonResponse
    {
        try {
            $cartItem = CartItem::where('user_id', Auth::id())
                ->where('id', $id)
                ->firstOrFail();

            $cartItem->delete();

            return response()->json([
                'message' => 'Item removed from cart successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to remove item from cart: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clear user's cart
     */
    public function clearCart(): JsonResponse
    {
        try {
            CartItem::where('user_id', Auth::id())->delete();

            return response()->json([
                'message' => 'Cart cleared successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to clear cart: ' . $e->getMessage()
            ], 500);
        }
    }

    // ===== COUPONS =====

    /**
     * Validate coupon code
     */
    public function validateCoupon(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'code' => 'required|string',
                'order_amount' => 'required|numeric|min:0',
                'product_ids' => 'nullable|array',
                'category_ids' => 'nullable|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $coupon = Coupon::where('code', $request->code)->first();

            if (!$coupon) {
                return response()->json([
                    'message' => 'Invalid coupon code'
                ], 404);
            }

            if (!$coupon->is_valid) {
                return response()->json([
                    'message' => 'Coupon is not valid'
                ], 422);
            }

            $productIds = $request->product_ids ?? [];
            $categoryIds = $request->category_ids ?? [];

            if (!$coupon->canBeAppliedToOrder($request->order_amount, $productIds, $categoryIds)) {
                return response()->json([
                    'message' => 'Coupon cannot be applied to this order'
                ], 422);
            }

            $discount = $coupon->calculateDiscount($request->order_amount);

            return response()->json([
                'coupon' => $coupon,
                'discount_amount' => $discount,
                'message' => 'Coupon is valid'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to validate coupon: ' . $e->getMessage()
            ], 500);
        }
    }

    // ===== ORDERS =====

    /**
     * Create new order
     */
    public function createOrder(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email|max:255',
                'customer_phone' => 'required|string|max:20',
                'customer_address' => 'required|string',
                'customer_city' => 'required|string|max:100',
                'customer_postal_code' => 'nullable|string|max:20',
                'payment_method' => 'required|string',
                'shipping_method' => 'nullable|string',
                'coupon_code' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Get cart items
            $cartItems = CartItem::with('product')->where('user_id', Auth::id())->get();

            if ($cartItems->isEmpty()) {
                return response()->json([
                    'message' => 'Cart is empty'
                ], 422);
            }

            // Validate cart items
            foreach ($cartItems as $cartItem) {
                if (!$cartItem->is_product_available) {
                    return response()->json([
                        'message' => 'Product "' . $cartItem->product->name . '" is not available'
                    ], 422);
                }
            }

            DB::beginTransaction();

            try {
                // Calculate totals
                $subtotal = $cartItems->sum('total_price');
                $shippingFee = $request->shipping_method === 'express' ? 40.0 : 20.0;
                $taxAmount = $subtotal * 0.15; // 15% VAT
                $couponDiscount = 0;

                // Apply coupon if provided
                if ($request->coupon_code) {
                    $coupon = Coupon::where('code', $request->coupon_code)->first();
                    if ($coupon && $coupon->is_valid) {
                        $productIds = $cartItems->pluck('product_id')->toArray();
                        $categoryIds = $cartItems->pluck('product.category_id')->unique()->toArray();
                        
                        if ($coupon->canBeAppliedToOrder($subtotal, $productIds, $categoryIds)) {
                            $couponDiscount = $coupon->calculateDiscount($subtotal);
                            $coupon->incrementUsage();
                        }
                    }
                }

                $totalAmount = $subtotal + $shippingFee + $taxAmount - $couponDiscount;

                // Create order
                $order = Order::create([
                    'order_number' => Order::generateOrderNumber(),
                    'user_id' => Auth::id(),
                    'status' => Order::STATUS_PENDING,
                    'payment_status' => Order::PAYMENT_STATUS_PENDING,
                    'payment_method' => $request->payment_method,
                    'customer_name' => $request->customer_name,
                    'customer_email' => $request->customer_email,
                    'customer_phone' => $request->customer_phone,
                    'customer_address' => $request->customer_address,
                    'customer_city' => $request->customer_city,
                    'customer_postal_code' => $request->customer_postal_code,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'tax_amount' => $taxAmount,
                    'discount_amount' => $couponDiscount,
                    'total_amount' => $totalAmount,
                    'shipping_method' => $request->shipping_method,
                    'coupon_code' => $request->coupon_code,
                    'coupon_discount' => $couponDiscount,
                    'notes' => $request->notes,
                ]);

                // Create order items
                foreach ($cartItems as $cartItem) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $cartItem->product_id,
                        'product_name' => $cartItem->product->name,
                        'product_sku' => $cartItem->product->sku,
                        'quantity' => $cartItem->quantity,
                        'unit_price' => $cartItem->price,
                        'discount_price' => $cartItem->discount_price,
                        'total_price' => $cartItem->total_price,
                        'product_options' => $cartItem->selected_options,
                        'product_image' => $cartItem->product->main_image,
                    ]);

                    // Update product stock and sold count
                    $cartItem->product->decrementStock($cartItem->quantity);
                    $cartItem->product->incrementSoldCount($cartItem->quantity);
                }

                // Clear cart
                CartItem::where('user_id', Auth::id())->delete();

                DB::commit();

                return response()->json([
                    'order' => $order->load('orderItems.product'),
                    'payment_data' => [
                        'order_id' => $order->id,
                        'amount' => $totalAmount,
                        'currency' => 'SAR',
                        'items' => $cartItems->map(function($item) {
                            return [
                                'id' => $item->product_id,
                                'name' => $item->product->name,
                                'price' => $item->price,
                                'quantity' => $item->quantity,
                                'description' => $item->product->description ?? ''
                            ];
                        })->toArray(),
                        'customer' => [
                            'name' => $request->customer_name,
                            'email' => $request->customer_email,
                            'phone' => $request->customer_phone,
                        ]
                    ],
                    'message' => 'Order created successfully'
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's orders
     */
    public function getUserOrders(Request $request): JsonResponse
    {
        try {
            $query = Order::with('orderItems.product')
                ->where('user_id', Auth::id());

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Sorting
            $query->orderBy('created_at', 'desc');

            // Pagination
            $perPage = $request->get('per_page', 20);
            $orders = $query->paginate($perPage);

            return response()->json([
                'orders' => $orders,
                'message' => 'Orders retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve orders: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get order details
     */
    public function getOrder($id): JsonResponse
    {
        try {
            $order = Order::with('orderItems.product')
                ->where('user_id', Auth::id())
                ->findOrFail($id);

            return response()->json([
                'order' => $order,
                'message' => 'Order retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Order not found'
            ], 404);
        }
    }

    /**
     * Cancel order
     */
    public function cancelOrder(Request $request, $id): JsonResponse
    {
        try {
            $order = Order::where('user_id', Auth::id())
                ->findOrFail($id);

            if (!$order->can_be_cancelled) {
                return response()->json([
                    'message' => 'Order cannot be cancelled'
                ], 422);
            }

            $order->cancel($request->reason);

            return response()->json([
                'order' => $order,
                'message' => 'Order cancelled successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to cancel order: ' . $e->getMessage()
            ], 500);
        }
    }

    // ===== ADMIN METHODS =====

    /**
     * Get all orders (admin only)
     */
    public function getAllOrders(Request $request): JsonResponse
    {
        try {
            if (Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $query = Order::with(['user', 'orderItems.product']);

            // Filter by status
            if ($request->has('status')) {
                $query->where('status', $request->status);
            }

            // Filter by payment status
            if ($request->has('payment_status')) {
                $query->where('payment_status', $request->payment_status);
            }

            // Search
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                      ->orWhere('customer_name', 'like', "%{$search}%")
                      ->orWhere('customer_email', 'like', "%{$search}%");
                });
            }

            // Sorting
            $query->orderBy('created_at', 'desc');

            // Pagination
            $perPage = $request->get('per_page', 20);
            $orders = $query->paginate($perPage);

            return response()->json([
                'orders' => $orders,
                'message' => 'Orders retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve orders: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update order status (admin only)
     */
    public function updateOrderStatus(Request $request, $id): JsonResponse
    {
        try {
            if (Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $validator = Validator::make($request->all(), [
                'status' => 'required|string|in:pending,processing,shipped,delivered,cancelled',
                'tracking_number' => 'nullable|string',
                'shipping_company' => 'nullable|string',
                'admin_notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $order = Order::findOrFail($id);

            $order->update([
                'status' => $request->status,
                'tracking_number' => $request->tracking_number,
                'shipping_company' => $request->shipping_company,
                'admin_notes' => $request->admin_notes,
            ]);

            // Update timestamps based on status
            switch ($request->status) {
                case Order::STATUS_PROCESSING:
                    $order->markAsProcessed();
                    break;
                case Order::STATUS_SHIPPED:
                    $order->markAsShipped($request->tracking_number, $request->shipping_company);
                    break;
                case Order::STATUS_DELIVERED:
                    $order->markAsDelivered();
                    break;
            }

            return response()->json([
                'order' => $order->load('orderItems.product'),
                'message' => 'Order status updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update order status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get shop statistics (admin only)
     */
    public function getShopStatistics(): JsonResponse
    {
        try {
            if (Auth::user()->role !== 'company') {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $stats = [
                'total_products' => Product::count(),
                'active_products' => Product::active()->count(),
                'low_stock_products' => Product::whereRaw('stock_quantity <= min_stock_level')->count(),
                'total_orders' => Order::count(),
                'pending_orders' => Order::where('status', Order::STATUS_PENDING)->count(),
                'processing_orders' => Order::where('status', Order::STATUS_PROCESSING)->count(),
                'shipped_orders' => Order::where('status', Order::STATUS_SHIPPED)->count(),
                'delivered_orders' => Order::where('status', Order::STATUS_DELIVERED)->count(),
                'cancelled_orders' => Order::where('status', Order::STATUS_CANCELLED)->count(),
                'total_revenue' => Order::where('payment_status', Order::PAYMENT_STATUS_PAID)->sum('total_amount'),
                'pending_payments' => Order::where('payment_status', Order::PAYMENT_STATUS_PENDING)->sum('total_amount'),
                'total_categories' => Category::count(),
                'active_categories' => Category::active()->count(),
            ];

            return response()->json([
                'statistics' => $stats,
                'message' => 'Shop statistics retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve shop statistics: ' . $e->getMessage()
            ], 500);
        }
    }
}
