<?php

require_once __DIR__ . '/../core/db_class.php';

/*
 * Custom furniture requests: the request itself, its photos, the quote and
 * the deposit/balance payments. Status changes only happen when the request
 * is in an expected status, so a double click or a late webhook can't move it
 * twice. CustomRequestController is the only caller.
 */
class CustomRequestClass extends Database
{
    /* ---------- Requests ---------- */

    /** Saves a new request. $data keys match the columns. Returns the new ID or false. */
    public function createRequest(array $data)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_custom_requests
                (customer_id, product_id, furniture_type, room, description, width_cm, depth_cm, height_cm,
                 material, finish, quantity, budget, needed_by, contact_phone, fulfilment, delivery_area_id, delivery_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "iisssdddssissssis",
            $data['customer_id'],
            $data['product_id'],
            $data['furniture_type'],
            $data['room'],
            $data['description'],
            $data['width_cm'],
            $data['depth_cm'],
            $data['height_cm'],
            $data['material'],
            $data['finish'],
            $data['quantity'],
            $data['budget'],
            $data['needed_by'],
            $data['contact_phone'],
            $data['fulfilment'],
            $data['delivery_area_id'],
            $data['delivery_address']
        );
        $ok = $stmt->execute();
        $id = $ok ? (int) $this->conn->insert_id : false;
        $stmt->close();
        return $id;
    }

    /** One request with the customer's details and the delivery area, or false. */
    public function getRequest($requestId)
    {
        $stmt = $this->conn->prepare(
            "SELECT r.*, c.customer_name, c.customer_email, c.customer_contact, c.customer_status,
                    a.area_name, a.region AS area_region, p.product_title
             FROM hm_custom_requests r
             INNER JOIN hm_customer c ON c.customer_id = r.customer_id
             LEFT JOIN hm_delivery_areas a ON a.area_id = r.delivery_area_id
             LEFT JOIN hm_products p ON p.product_id = r.product_id
             WHERE r.request_id = ?
             LIMIT 1"
        );
        $requestId = (int) $requestId;
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** A customer's requests, newest first, with the number of photos. */
    public function getRequestsForCustomer($customerId)
    {
        $stmt = $this->conn->prepare(
            "SELECT r.*, (SELECT COUNT(*) FROM hm_custom_request_images i WHERE i.request_id = r.request_id) AS photo_count
             FROM hm_custom_requests r
             WHERE r.customer_id = ?
             ORDER BY r.request_id DESC"
        );
        $customerId = (int) $customerId;
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** All requests for the admin inbox, optionally one status only. */
    public function getAllRequests($status = '')
    {
        $sql = "SELECT r.*, c.customer_name, c.customer_email
                FROM hm_custom_requests r
                INNER JOIN hm_customer c ON c.customer_id = r.customer_id";
        if ($status !== '') {
            $sql .= " WHERE r.status = ?";
        }
        $sql .= " ORDER BY r.request_id DESC";

        $stmt = $this->conn->prepare($sql);
        if ($status !== '') {
            $stmt->bind_param("s", $status);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** Number of requests in each status, for the inbox filter. */
    public function countByStatus()
    {
        $counts = [];
        $result = $this->conn->query("SELECT status, COUNT(*) AS n FROM hm_custom_requests GROUP BY status");
        foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    /**
     * Moves a request to $to, but only if it is currently in one of $from.
     * Returns true when the row changed.
     */
    public function changeStatus($requestId, array $from, $to)
    {
        $placeholders = implode(',', array_fill(0, count($from), '?'));
        $stmt = $this->conn->prepare(
            "UPDATE hm_custom_requests SET status = ? WHERE request_id = ? AND status IN ($placeholders)"
        );
        $requestId = (int) $requestId;
        $stmt->bind_param('si' . str_repeat('s', count($from)), $to, $requestId, ...$from);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }

    /** Saves (or revises) the quote; only before the customer has accepted it. */
    public function saveQuote($requestId, $price, $deliveryFee, $total, $leadTime, $notes)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_custom_requests
             SET quote_price = ?, quote_delivery_fee = ?, quote_total = ?, quote_deposit_rate = ?, quote_lead_time = ?, quote_notes = ?,
                 quoted_at = NOW(), status = 'quoted'
             WHERE request_id = ? AND status IN ('submitted', 'under_review', 'quoted')"
        );
        $requestId = (int) $requestId;
        // The deposit share in force now stays with this quote even if the admin changes it later.
        $rate = HM_CUSTOM_DEPOSIT_RATE;
        $stmt->bind_param("ddddssi", $price, $deliveryFee, $total, $rate, $leadTime, $notes, $requestId);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }

    /** Customer accepted the quote and chose how to pay the deposit. */
    public function acceptQuote($requestId, $method)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_custom_requests SET status = 'awaiting_deposit', deposit_method = ?
             WHERE request_id = ? AND status IN ('quoted', 'awaiting_deposit')"
        );
        $requestId = (int) $requestId;
        $stmt->bind_param("si", $method, $requestId);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }

    public function setAdminNote($requestId, $note)
    {
        $stmt = $this->conn->prepare("UPDATE hm_custom_requests SET admin_note = ? WHERE request_id = ?");
        $requestId = (int) $requestId;
        $stmt->bind_param("si", $note, $requestId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /* ---------- Photos ---------- */

    public function addImage($requestId, $fileName)
    {
        $stmt = $this->conn->prepare("INSERT INTO hm_custom_request_images (request_id, file_name) VALUES (?, ?)");
        $requestId = (int) $requestId;
        $stmt->bind_param("is", $requestId, $fileName);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function getImages($requestId)
    {
        $stmt = $this->conn->prepare("SELECT image_id, file_name FROM hm_custom_request_images WHERE request_id = ? ORDER BY image_id");
        $requestId = (int) $requestId;
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** One photo with the customer it belongs to, for the access check. */
    public function getImage($imageId)
    {
        $stmt = $this->conn->prepare(
            "SELECT i.image_id, i.file_name, r.customer_id
             FROM hm_custom_request_images i
             INNER JOIN hm_custom_requests r ON r.request_id = i.request_id
             WHERE i.image_id = ?"
        );
        $imageId = (int) $imageId;
        $stmt->bind_param("i", $imageId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /* ---------- Payments ---------- */

    /** Records a payment row. Returns its ID or false (for example a reused reference). */
    public function addPayment($requestId, $stage, $method, $amount, $status, $reference = null, $recordedBy = null, $paidAt = null)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_custom_payments (request_id, stage, method, amount, status, reference, recorded_by, paid_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $requestId = (int) $requestId;
        $stmt->bind_param("issdssis", $requestId, $stage, $method, $amount, $status, $reference, $recordedBy, $paidAt);
        $ok = $stmt->execute();
        $id = $ok ? (int) $this->conn->insert_id : false;
        $stmt->close();
        return $id;
    }

    public function getPaymentByReference($reference)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_custom_payments WHERE reference = ? LIMIT 1");
        $stmt->bind_param("s", $reference);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** Marks a pending online payment paid. False if it was already handled. */
    public function markPaymentPaid($paymentId, $channel, $paidAt)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_custom_payments SET status = 'paid', channel = ?, paid_at = ?
             WHERE payment_id = ? AND status = 'pending'"
        );
        $paymentId = (int) $paymentId;
        $stmt->bind_param("ssi", $channel, $paidAt, $paymentId);
        $stmt->execute();
        $changed = $stmt->affected_rows === 1;
        $stmt->close();
        return $changed;
    }

    public function markPaymentFailed($paymentId)
    {
        $stmt = $this->conn->prepare("UPDATE hm_custom_payments SET status = 'failed' WHERE payment_id = ? AND status = 'pending'");
        $paymentId = (int) $paymentId;
        $stmt->bind_param("i", $paymentId);
        $stmt->execute();
        $stmt->close();
    }

    /** Every payment attempt for a request, oldest first. */
    public function getPayments($requestId)
    {
        $stmt = $this->conn->prepare("SELECT * FROM hm_custom_payments WHERE request_id = ? ORDER BY payment_id");
        $requestId = (int) $requestId;
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** True when the deposit (or balance) has been paid, online or in person. */
    public function stagePaid($requestId, $stage)
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM hm_custom_payments WHERE request_id = ? AND stage = ? AND status = 'paid' LIMIT 1"
        );
        $requestId = (int) $requestId;
        $stmt->bind_param("is", $requestId, $stage);
        $stmt->execute();
        $paid = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $paid;
    }
}
