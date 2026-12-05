<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

/*
 * Where Paystack sends the browser after checkout (reference or trxref in the URL).
 * Signed-in customers only, and the order must belong to them.
 * Success goes to views/payment_success.php, problems to views/payment_failed.php or the cart.
 */

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please sign in to confirm your payment.';
    redirect(BASE_URL . 'views/login.php');
}

$reference = trim($_GET['reference'] ?? $_GET['trxref'] ?? '');

if ($reference === '') {
    $_SESSION['error'] = 'The payment reference is missing.';
    redirect(BASE_URL . 'views/cart.php');
}

$customerId = get_customer_id();

$orderController = new OrderController();
$order = $orderController->getOrderByReference($reference);

if (!$order || (int) $order['customer_id'] !== $customerId) {
    $_SESSION['error'] = 'We could not find an order for this payment reference.';
    redirect(BASE_URL . 'views/cart.php');
}

$orderId = (int) $order['order_id'];
$failedPage = BASE_URL . 'views/payment_failed.php?order_id=' . $orderId . '&reference=' . urlencode($reference);

// A refreshed callback should not check or record the payment twice.
if ($order['payment_status'] === 'paid') {
    redirect(BASE_URL . 'views/payment_success.php?order_id=' . $orderId);
}

// Ask Paystack directly; what the browser reports isn't enough to trust a payment.
$response = paystack_verify($reference);
if (empty($response['status']) || empty($response['data'])) {
    $_SESSION['error'] = 'We could not verify this payment yet. If you were charged, contact us with reference ' . $reference . '.';
    redirect($failedPage);
}

// The controller checks status, amount and currency, then records the payment
// (stock, cart, receipt and the shop's alert), only once even if the webhook also arrives.
$outcome = $orderController->confirmPayment($reference, $response['data'], $customerId);

switch ($outcome['result']) {
    case 'paid':
        redirect(BASE_URL . 'views/payment_success.php?order_id=' . $orderId);
    case 'failed':
        $_SESSION['error'] = 'Your payment was not successful. You can try again from your cart.';
        break;
    case 'mismatch':
        $_SESSION['error'] = 'The payment amount did not match your order total. Please contact us with reference ' . $reference . '.';
        break;
    default:
        $_SESSION['error'] = 'Your payment succeeded, but we could not update the order. Please contact us with reference ' . $reference . '.';
}
redirect($failedPage);
