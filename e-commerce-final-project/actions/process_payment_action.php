<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

/*
 * Starts the payment from the checkout form in views/checkout.php: Paystack,
 * or "Pay with MoMo directly" (views/momo_pay.php) when the customer chose it.
 * Signed-in customers only; staff are sent to their dashboard.
 * Success leaves for Paystack or the MoMo page; problems return to checkout or the cart.
 */

if (!is_logged_in()) {
    $_SESSION['error'] = 'Please log in to checkout.';
    redirect(BASE_URL . 'views/login.php');
}

// Staff accounts can't place orders.
block_admin_purchase();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'views/checkout.php');
}

$customerId = get_customer_id();
$customer = (new CustomerController())->getCustomer($customerId);
if (!$customer) {
    hm_force_sign_out('We could not find your account. Please sign in again.');
}

// The controller re-checks everything on the server, saves the order and starts the payment.
$result = (new OrderController())->startCheckout($customerId, $customer, $_POST);

if (isset($result['redirect'])) {
    redirect($result['redirect']);
}
if ($result['back'] === 'cart') {
    $_SESSION['error'] = $result['error'];
    redirect(BASE_URL . 'views/cart.php');
}
hm_form_error($result['error'], [], BASE_URL . 'views/checkout.php');
