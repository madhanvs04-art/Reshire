<?php
// Subscriptions & Payments API (Razorpay)
require_once __DIR__ . '/base.php';
require_once __DIR__ . '/../includes/utils.php';
require_once __DIR__ . '/../config/config.php';

class SubscriptionAPI extends API {
    public function __construct() {
        parent::__construct();
    }

    // Get current subscription
    public function getSubscription() {
        $userId = $this->getUserId();

        $stmt = $this->db->prepare("SELECT * FROM subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        $subscription = $stmt->fetch();

        if (!$subscription) {
            Utils::sendJson(['subscription' => null]);
        }

        // Calculate remaining searches
        $remaining = max(0, $subscription['searches_limit'] - $subscription['searches_used']);

        Utils::sendJson([
            'subscription' => $subscription,
            'remaining_searches' => $remaining,
            'is_active' => $subscription['status'] === 'active' && strtotime($subscription['current_period_end']) > time()
        ]);
    }

    // Create subscription order
    public function createOrder() {
        $userId = $this->getUserId();
        $input = Utils::getJsonInput();

        if (empty($input['plan'])) {
            Utils::sendJson(['error' => 'Plan required'], 400);
        }

        $plan = $input['plan'];
        $planPrices = [
            'starter' => 299900, // in paise (₹2999)
            'pro' => 799900,     // ₹7999
            'enterprise' => 2499900 // ₹24999
        ];

        if (!isset($planPrices[$plan])) {
            Utils::sendJson(['error' => 'Invalid plan'], 400);
        }

        $amount = $planPrices[$plan];

        // Initialize Razorpay
        require_once __DIR__ . '/../includes/Razorpay.php';
        $razorpay = new RazorpayClient(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

        try {
            // Create order
            $order = $razorpay->order->create([
                'amount' => $amount,
                'currency' => 'INR',
                'receipt' => 'order_rcpt_' . uniqid(),
                'notes' => [
                    'user_id' => $userId,
                    'plan' => $plan
                ]
            ]);

            Utils::sendJson([
                'message' => 'Order created',
                'order_id' => $order['id'],
                'amount' => $amount / 100,
                'currency' => 'INR',
                'key_id' => RAZORPAY_KEY_ID
            ]);

        } catch (Exception $e) {
            Utils::sendJson(['error' => 'Failed to create order: ' . $e->getMessage()], 500);
        }
    }

    // Verify payment and activate subscription
    public function verifyPayment() {
        $userId = $this->getUserId();
        $input = Utils::getJsonInput();

        $required = ['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'];
        if ($missing = Utils::validateRequired($input, $required)) {
            Utils::sendJson(['error' => 'Missing fields: ' . implode(', ', $missing)], 400);
        }

        // Verify signature
        require_once __DIR__ . '/../includes/Razorpay.php';
        $razorpay = new RazorpayClient(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET);

        try {
            $razorpay->utility->verifyPaymentSignature([
                'razorpay_order_id' => $input['razorpay_order_id'],
                'razorpay_payment_id' => $input['razorpay_payment_id'],
                'razorpay_signature' => $input['razorpay_signature']
            ]);

            // Get order details to find plan
            $order = $razorpay->order->fetch($input['razorpay_order_id']);
            $plan = $order['notes']['plan'] ?? 'pro';

            // Set subscription period (30 days from now)
            $startDate = date('Y-m-d H:i:s');
            $endDate = date('Y-m-d H:i:s', strtotime('+30 days'));

            // Search limits based on plan
            $searchLimits = [
                'starter' => 100,
                'pro' => PHP_INT_MAX, // unlimited
                'enterprise' => PHP_INT_MAX
            ];

            // Deactivate old subscriptions
            $this->db->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE user_id = ? AND status = 'active'")->execute([$userId]);

            // Create new subscription
            $stmt = $this->db->prepare("
                INSERT INTO subscriptions (
                    user_id, plan_type, razorpay_subscription_id, razorpay_order_id,
                    status, current_period_start, current_period_end, searches_limit
                ) VALUES (?, ?, ?, ?, 'active', ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $plan,
                $input['razorpay_payment_id'], // Using payment ID as sub ID for simplicity
                $input['razorpay_order_id'],
                $startDate,
                $endDate,
                $searchLimits[$plan]
            ]);

            // Update user plan status
            $this->db->prepare("UPDATE users SET plan = ?, plan_status = 'active' WHERE id = ?")->execute([$plan, $userId]);

            // Record payment
            $paymentStmt = $this->db->prepare("
                INSERT INTO payments (user_id, subscription_id, razorpay_payment_id, amount, currency, status)
                VALUES (?, ?, ?, ?, 'INR', 'captured')
            ");

            $subscriptionId = $this->db->lastInsertId();
            $paymentStmt->execute([
                $userId,
                $subscriptionId,
                $input['razorpay_payment_id'],
                $order['amount'] / 100 // Convert from paise
            ]);

            Utils::sendJson([
                'message' => 'Payment successful. Subscription activated.',
                'plan' => $plan,
                'valid_until' => $endDate
            ]);

        } catch (Exception $e) {
            Utils::sendJson(['error' => 'Payment verification failed: ' . $e->getMessage()], 400);
        }
    }

    // Cancel subscription
    public function cancelSubscription() {
        $userId = $this->getUserId();

        $stmt = $this->db->prepare("
            UPDATE subscriptions
            SET cancel_at_period_end = 1, status = 'cancelled'
            WHERE user_id = ? AND status = 'active'
        ");
        $stmt->execute([$userId]);

        Utils::sendJson(['message' => 'Subscription will be cancelled at period end']);
    }

    // Get billing history
    public function getBillingHistory() {
        $userId = $this->getUserId();

        $stmt = $this->db->prepare("
            SELECT p.*, s.plan_type
            FROM payments p
            LEFT JOIN subscriptions s ON p.subscription_id = s.id
            WHERE p.user_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$userId]);
        $payments = $stmt->fetchAll();

        Utils::sendJson(['data' => $payments]);
    }
}
?>
