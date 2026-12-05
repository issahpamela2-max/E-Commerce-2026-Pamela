<?php

require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/StockClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/OrderEmail.php';
require_once __DIR__ . '/PromoController.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/DeliveryController.php';
require_once __DIR__ . '/../core/validation.php';

/*
 * Order and payment flow for checkout, the Paystack callback/webhook and the
 * admin order pages. Most calls pass straight through to OrderClass; the
 * methods at the bottom hold the business rules: checking a Paystack payment,
 * recording it (stock, cart, emails) and admin status changes.
 */
class OrderController
{
    private $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderClass();
    }

    /**
     * Returns the new order ID, or false if the order could not be saved.
     * $promo is ['code', 'discount'] when a promo code was applied.
     */
    public function createOrder(
        $customerId,
        $items,
        $delivery,
        $subtotal,
        $deliveryFee,
        $total,
        $promo = null
    ) {
        return $this->orderModel->createOrder(
            $customerId,
            $items,
            $delivery,
            $subtotal,
            $deliveryFee,
            $total,
            $promo
        );
    }

    /* ---------- Order lookups ---------- */

    public function getOrderById($orderId)
    {
        return $this->orderModel->getOrderById($orderId);
    }

    public function getAllOrders()
    {
        return $this->orderModel->getAllOrders();
    }

    public function getOrderCount()
    {
        return $this->orderModel->getOrderCount();
    }

    public function getPaidOrderCount()
    {
        return $this->orderModel->getPaidOrderCount();
    }

    public function getOrderWithCustomer($orderId)
    {
        return $this->orderModel->getOrderWithCustomer($orderId);
    }

    /** Account-page lookup that checks the order belongs to that customer. */
    public function getOrderForCustomer($orderId, $customerId)
    {
        return $this->orderModel->getOrderForCustomer(
            $orderId,
            $customerId
        );
    }

    public function getOrderByReference($reference)
    {
        return $this->orderModel->getOrderByReference($reference);
    }

    /** Every status the order passed through, with dates, oldest first. */
    public function getStatusHistory($orderId)
    {
        return $this->orderModel->getStatusHistory($orderId);
    }

    public function getOrderItems($orderId)
    {
        return $this->orderModel->getOrderItems($orderId);
    }

    public function setPaymentReference($orderId, $reference)
    {
        return $this->orderModel->setPaymentReference(
            $orderId,
            $reference
        );
    }

    public function markPaid($orderId, $reference, $channel, $paidAt)
    {
        return $this->orderModel->markPaid(
            $orderId,
            $reference,
            $channel,
            $paidAt
        );
    }

    public function markFailed($orderId, $reference)
    {
        return $this->orderModel->markFailed($orderId, $reference);
    }

    public function getOrdersForCustomer($customerId)
    {
        return $this->orderModel->getOrdersForCustomer((int) $customerId);
    }

    /**
     * Checkout: checks the form and the cart again on the server (delivery choice
     * and fee, stock, promo code), saves the order and starts the payment:
     * Paystack, or "Pay with MoMo directly" when payment_method=momo.
     * Prices always come from the database, never from the form.
     * Returns ['redirect' => Paystack or MoMo page URL] or ['error' => message, 'back' => 'checkout'|'cart'].
     */
    public function startCheckout($customerId, array $customer, array $post)
    {
        $payByMomo = ($post['payment_method'] ?? '') === 'momo';
        if ($payByMomo && !momo_is_enabled()) {
            return ['error' => 'Paying with MoMo directly is not available at the moment. Please pay with Paystack.', 'back' => 'checkout'];
        }
        if (!$payByMomo && !paystack_is_configured()) {
            return ['error' => 'Paystack test keys are not configured. Add them to core/paystack_config.php.', 'back' => 'checkout'];
        }

        $cartController = new CartController();
        $cartItems = $cartController->getCartItems($customerId);
        if (!$cartItems) {
            return ['error' => 'Your cart is empty. Add a product before checking out.', 'back' => 'cart'];
        }

        $deliveryName = trim(preg_replace('/\s+/', ' ', (string) ($post['delivery_name'] ?? '')));
        $deliveryPhone = (string) ($post['delivery_phone'] ?? '');
        $deliveryAddress = trim((string) ($post['delivery_address'] ?? ''));
        $deliveryNotes = trim(strip_tags((string) ($post['delivery_notes'] ?? '')));

        // Delivery to an area (fee from the database) or free in-store pickup.
        $choice = (new DeliveryController())->resolveChoice((string) ($post['fulfilment'] ?? ''), (int) ($post['delivery_area_id'] ?? 0));
        if (is_string($choice)) {
            return ['error' => $choice, 'back' => 'checkout'];
        }
        $isPickup = $choice['fulfilment'] === 'pickup';
        if ($isPickup) {
            $deliveryAddress = '';
        }

        $problems = array_filter([
            hm_check_name($deliveryName),
            hm_check_phone($deliveryPhone),
            !$isPickup && $deliveryAddress === '' ? 'Enter your delivery address.' : '',
            mb_strlen($deliveryAddress) > 255 || mb_strlen($deliveryNotes) > 255 ? 'The address and notes must be 255 characters or fewer.' : '',
        ]);
        if ($problems) {
            return ['error' => reset($problems), 'back' => 'checkout'];
        }

        // Stock may have changed since the cart was opened.
        if ($cartController->stockProblems($customerId)) {
            return ['error' => 'Some items in your cart are no longer available in that quantity. Please update your cart.', 'back' => 'cart'];
        }

        $subtotal = 0.0;
        foreach ($cartItems as $item) {
            $subtotal += (int) $item['qty'] * (float) $item['product_price'];
        }

        // A promo code takes money off the products (never the delivery fee), checked again here.
        $promo = null;
        $promoCode = PromoController::clean($post['promo_code'] ?? '');
        if ($promoCode !== '') {
            $promo = (new PromoController())->evaluate($promoCode, $subtotal);
            if (is_string($promo)) {
                return ['error' => $promo, 'back' => 'checkout'];
            }
        }
        $discount = $promo ? (float) $promo['discount'] : 0.0;
        $deliveryFee = $choice['fee'];
        $total = round($subtotal - $discount + $deliveryFee, 2);
        $area = $choice['area'];
        $phone = hm_normalise_phone($deliveryPhone);

        $orderId = $this->orderModel->createOrder(
            $customerId,
            $cartItems,
            [
                'name' => $deliveryName,
                'phone' => $phone,
                'city' => $area ? $area['area_name'] . ($area['region'] !== '' && $area['region'] !== $area['area_name'] ? ', ' . $area['region'] : '') : '',
                'address' => $deliveryAddress,
                'notes' => $deliveryNotes,
                'fulfilment' => $choice['fulfilment'],
                'area_id' => $area ? (int) $area['area_id'] : null,
            ],
            $subtotal,
            $deliveryFee,
            $total,
            $promo ? ['code' => $promo['code'], 'discount' => $discount] : null
        );
        if (!$orderId) {
            return ['error' => 'We could not create your order. Please try again.', 'back' => 'checkout'];
        }

        if ($payByMomo) {
            return $this->startMomoPayment($orderId, $customerId, $cartItems);
        }

        // Save the reference first so the webhook can find this order when it arrives.
        $reference = paystack_reference($orderId);
        $this->orderModel->setPaymentReference($orderId, $reference);

        $response = paystack_initialize(
            $customer['customer_email'],
            paystack_amount($total),
            $reference,
            absolute_url(BASE_URL . 'actions/verify_payment_action.php'),
            ['order_id' => $orderId, 'customer_id' => $customerId, 'fulfilment' => $choice['fulfilment'], 'delivery_name' => $deliveryName, 'delivery_phone' => $phone]
        );

        if (empty($response['status']) || empty($response['data']['authorization_url'])) {
            // Mark it failed so the order isn't left waiting for a payment that never started.
            $this->orderModel->markFailed($orderId, $reference);
            return ['error' => 'Payment could not be started: ' . ($response['message'] ?? 'Paystack did not return a checkout page.'), 'back' => 'checkout'];
        }

        return ['redirect' => $response['data']['authorization_url']];
    }

    /** Checkouts left unpaid this long are closed as "Payment not completed". */
    const PENDING_HOURS = 24;

    /**
     * Closes old unpaid checkouts (run when the order lists are opened).
     * MoMo orders held their stock, so it goes back on sale.
     */
    public function expireStalePending()
    {
        $closed = $this->orderModel->expirePending(self::PENDING_HOURS, momo_hold_hours());
        $stock = new StockClass();
        foreach ($closed as $orderId) {
            $stock->restockForOrder($orderId);
        }
        return count($closed);
    }

    /* ---------- Pay with MoMo directly ---------- */

    /**
     * The order is saved; now hold its stock while the customer pays, empty
     * their cart (the order holds the items now) and show them how to pay.
     */
    private function startMomoPayment($orderId, $customerId, array $cartItems)
    {
        $this->orderModel->setMomoMethod($orderId, momo_reference($orderId));
        (new StockClass())->deductForOrder($orderId);

        $cart = new CartClass();
        foreach ($cartItems as $item) {
            $cart->removeFromCart((int) $item['p_id'], (int) $customerId, (int) ($item['size_id'] ?? 0));
        }

        $order = $this->orderModel->getOrderWithCustomer($orderId);
        if ($order) {
            OrderEmail::sendMomoInstructions($order, $this->orderModel->getOrderItems($orderId));
        }

        return ['redirect' => BASE_URL . 'views/momo_pay.php?order_id=' . (int) $orderId];
    }

    /**
     * The customer has paid and typed in the transaction ID from their MoMo SMS.
     * Returns true, or an error message.
     */
    public function submitMomoPayment($orderId, $customerId, $txnId, $payerPhone)
    {
        $order = $this->orderModel->getOrderForCustomer((int) $orderId, (int) $customerId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that order.';
        }
        if ($order['order_status'] !== 'pending' || $order['payment_status'] !== 'pending') {
            return 'This order is not waiting for a payment.';
        }

        $txnId = momo_clean_txn_id($txnId);
        if ($txnId === '') {
            return 'Enter the transaction ID from your MoMo message. It is a long number, for example 51234567890.';
        }
        $phone = hm_normalise_phone($payerPhone);
        if ($phone === false) {
            return 'Enter the MoMo number you paid from: 10 digits starting with 0.';
        }
        $used = 'That transaction ID has already been used for another order. Please check your MoMo message.';
        if ($this->orderModel->momoTxnUsed($txnId, (int) $orderId)) {
            return $used;
        }

        $result = $this->orderModel->submitMomo((int) $orderId, (int) $customerId, $txnId, $phone);
        if ($result === 'duplicate') {
            return $used;
        }
        if ($result !== 'ok') {
            return 'We could not save your payment details. Please try again.';
        }

        $order = $this->orderModel->getOrderWithCustomer((int) $orderId);
        if ($order) {
            OrderEmail::notifyStoreMomo($order);
        }
        return true;
    }

    /** MoMo payments the admin needs to check against the MoMo SMS. */
    public function getMomoToConfirm()
    {
        return $this->orderModel->getMomoToConfirm();
    }

    /**
     * Admin: the money is on the shop's MoMo. Records the payment exactly like
     * a Paystack one (receipt email, store email, promo use). Stock was already held.
     * Returns true, or an error message.
     */
    public function confirmMomoPayment($orderId)
    {
        $order = $this->orderModel->getOrderById((int) $orderId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that MoMo order.';
        }
        if ($order['payment_status'] === 'paid') {
            return true;
        }
        if ($order['order_status'] !== 'pending') {
            return 'This order is closed, so the payment cannot be confirmed here. If the money arrived, refund the customer by MoMo or contact them.';
        }

        $reference = $order['payment_reference'] ?: momo_reference($orderId);
        return $this->completePayment($order, $reference, 'momo_direct', date('Y-m-d H:i:s'))
            ? true : 'The payment could not be recorded. Please try again.';
    }

    /**
     * Admin: no matching money arrived. The customer is told and can send the
     * details again; the order keeps its stock until it closes.
     * Returns true, or an error message.
     */
    public function rejectMomoPayment($orderId)
    {
        $order = $this->orderModel->getOrderWithCustomer((int) $orderId);
        if (!$order || !momo_is_order($order)) {
            return 'We could not find that MoMo order.';
        }
        $txnId = (string) $order['momo_txn_id'];
        if (!$this->orderModel->rejectMomo((int) $orderId)) {
            return 'This payment is not waiting to be checked.';
        }
        OrderEmail::sendMomoNotReceived($order, $txnId);
        return true;
    }

    /**
     * Checks a Paystack transaction against its order and records it.
     * Used by the browser return (verify_payment_action.php, with the signed-in
     * customer's ID) and by the webhook (no customer ID; the signature was checked).
     * $transaction is Paystack's "data" (status, amount, currency, channel, paid_at).
     * Returns ['result' => paid|failed|mismatch|not_found|error, 'order' => row|false].
     */
    public function confirmPayment($reference, array $transaction, $customerId = null)
    {
        $order = $reference !== '' ? $this->orderModel->getOrderByReference($reference) : false;
        if (!$order || ($customerId !== null && (int) $order['customer_id'] !== (int) $customerId)) {
            return ['result' => 'not_found', 'order' => false];
        }
        if ($order['payment_status'] === 'paid') {
            return ['result' => 'paid', 'order' => $order];
        }

        if ((string) ($transaction['status'] ?? '') !== 'success') {
            $this->orderModel->markFailed((int) $order['order_id'], $reference);
            return ['result' => 'failed', 'order' => $order];
        }

        // The amount and currency must match the order, not just the success flag.
        $paidAmount = (int) ($transaction['amount'] ?? 0);
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));
        if ($paidAmount !== paystack_amount($order['total_amount']) || $currency !== strtoupper(PAYSTACK_CURRENCY)) {
            hm_security_log('payment_mismatch', ['reference' => $reference, 'paid' => $paidAmount, 'currency' => $currency]);
            $this->orderModel->markFailed((int) $order['order_id'], $reference);
            return ['result' => 'mismatch', 'order' => $order];
        }

        $paidAt = !empty($transaction['paid_at']) && strtotime($transaction['paid_at']) !== false
            ? date('Y-m-d H:i:s', strtotime($transaction['paid_at']))
            : date('Y-m-d H:i:s');

        $ok = $this->completePayment($order, $reference, $transaction['channel'] ?? null, $paidAt);
        return ['result' => $ok ? 'paid' : 'error', 'order' => $order];
    }

    /**
     * Everything that happens once a payment is confirmed (from the browser
     * returning from Paystack, or from Paystack's webhook): record the payment,
     * take the items out of stock, remove them from the customer's cart and
     * email the receipt. Safe to call twice: only the first call does the work.
     * Returns true when the order is paid.
     */
    public function completePayment($order, $reference, $channel, $paidAt)
    {
        $orderId = (int) $order['order_id'];
        $result = $this->orderModel->markPaid($orderId, $reference, $channel, $paidAt);

        if ($result === false) {
            return false;
        }

        if ($result === 'new') {
            $items = $this->orderModel->getOrderItems($orderId);

            // Two customers can pay for the last piece at almost the same time:
            // note anything that is short before taking it out of stock, so the shop can act.
            // (MoMo orders took their stock when they were placed, so there is nothing to check.)
            $stock = new StockClass();
            $shortages = [];
            foreach (empty($order['stock_deducted']) ? $items : [] as $item) {
                $left = $stock->getAvailable((int) $item['product_id'], (int) $item['size_id']);
                if ($left < (int) $item['qty']) {
                    $shortages[] = $item['product_title'] . (!empty($item['size_name']) ? ' (' . hm_option_label($item) . ')' : '')
                        . ': ordered ' . (int) $item['qty'] . ', ' . $left . ' in stock';
                }
            }
            $stock->deductForOrder($orderId);

            // A promo code counts as used once its order is paid.
            if (!empty($order['promo_code'])) {
                (new PromoController())->recordUse($order['promo_code']);
            }

            $cart = new CartClass();
            foreach ($items as $item) {
                $cart->removeFromCart((int) $item['product_id'], (int) $order['customer_id'], (int) $item['size_id']);
            }

            $paidOrder = $this->orderModel->getOrderWithCustomer($orderId);
            if ($paidOrder) {
                OrderEmail::sendConfirmation($paidOrder, $items);
                OrderEmail::notifyStore($paidOrder, $items, $shortages);
            }
        }

        return true;
    }

    /**
     * Admin status change. Cancelling a paid order puts its items back in
     * stock. The customer is emailed about each change.
     * Returns true, or an error message.
     */
    public function updateStatus($orderId, $newStatus)
    {
        $orderId = (int) $orderId;

        if (!$this->orderModel->updateStatus($orderId, $newStatus)) {
            return 'This order cannot be moved to that status.';
        }

        if ($newStatus === 'cancelled') {
            (new StockClass())->restockForOrder($orderId);
        }

        $order = $this->orderModel->getOrderWithCustomer($orderId);
        if ($order && in_array($newStatus, ['processing', 'out_for_delivery', 'ready_for_pickup', 'delivered', 'cancelled'], true)) {
            OrderEmail::sendStatusUpdate($order, $this->orderModel->getOrderItems($orderId));
        }

        return true;
    }
}
