<?php

/*
 * Order status names and badges, used by the account pages, admin pages and emails.
 * core/core.php loads this so every page has the same wording.
 */

/* ---------- Status names and what the admin can change ---------- */

const HM_ORDER_STATUSES = [
    'pending' => 'Awaiting payment',
    'paid' => 'Order received',
    'processing' => 'Being prepared',
    'out_for_delivery' => 'Out for delivery',
    'ready_for_pickup' => 'Ready for pickup',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
    'failed' => 'Payment not completed',
];

/* The statuses the admin can move an order to from each status.
   Delivered, cancelled and failed are the end of the line, hence empty lists.
   "processing" lists both next steps; hm_order_next_statuses() keeps the one
   that fits the order (delivery or pickup). */
const HM_ORDER_NEXT_STATUSES = [
    'pending' => ['cancelled'],
    'paid' => ['processing', 'cancelled'],
    'processing' => ['out_for_delivery', 'ready_for_pickup', 'cancelled'],
    'out_for_delivery' => ['delivered'],
    'ready_for_pickup' => ['delivered'],
    'delivered' => [],
    'cancelled' => [],
    'failed' => [],
];

/* The steps a paid order goes through, shown to the customer.
   Pending and failed orders sit outside this list. Pickup orders use
   hm_order_steps(), which swaps "out for delivery" for "ready for pickup". */
const HM_ORDER_STEPS = ['paid', 'processing', 'out_for_delivery', 'delivered'];

/* ---------- Delivery or in-store pickup ---------- */

function hm_is_pickup($order)
{
    return is_array($order) && ($order['fulfilment'] ?? 'delivery') === 'pickup';
}

function hm_fulfilment_label($order)
{
    return hm_is_pickup($order) ? 'In-store pickup' : 'Delivery';
}

/** The statuses the admin may move this order to next. */
function hm_order_next_statuses($order)
{
    $next = HM_ORDER_NEXT_STATUSES[$order['order_status'] ?? ''] ?? [];
    $skip = hm_is_pickup($order) ? 'out_for_delivery' : 'ready_for_pickup';
    return array_values(array_diff($next, [$skip]));
}

/** The progress steps shown to the customer for this order. */
function hm_order_steps($order)
{
    return hm_is_pickup($order)
        ? ['paid', 'processing', 'ready_for_pickup', 'delivered']
        : HM_ORDER_STEPS;
}

/* ---------- Labels, badge colours and the number shown to people ---------- */

/** Pass the order when you have it, so a collected pickup reads "Collected", not "Delivered". */
function hm_order_status_label($status, $order = null)
{
    if ($status === 'delivered' && hm_is_pickup($order)) {
        return 'Collected';
    }
    // A MoMo order whose customer has sent the transaction ID, waiting for the admin.
    if ($status === 'pending' && ($order['payment_status'] ?? '') === 'submitted') {
        return 'Payment being checked';
    }
    return HM_ORDER_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
}

function hm_order_status_class($status)
{
    switch ($status) {
        case 'delivered':
            return 'hm-status hm-status--good';
        case 'cancelled':
        case 'failed':
            return 'hm-status hm-status--bad';
        case 'pending':
            return 'hm-status hm-status--wait';
        default:
            return 'hm-status';
    }
}

/**
 * Order number shown to people, for example HM-000123.
 * invoice_no starts at 0 and is filled in after insert, so we fall back to
 * the database ID for rows caught in between (or with no invoice number).
 */
function hm_order_number($order)
{
    return 'HM-' . str_pad((string) ($order['invoice_no'] ?: $order['order_id']), 6, '0', STR_PAD_LEFT);
}
