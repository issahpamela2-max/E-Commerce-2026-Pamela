<?php

require_once __DIR__ . '/../core/db_class.php';

/*
 * Delivery areas (hm_delivery_areas): where we deliver, grouped by region,
 * each with its own fee and estimated delivery time. Read by the checkout
 * and managed in views/admin/delivery_areas.php. DeliveryController is the
 * only caller.
 */
class DeliveryClass extends Database
{
    /** Areas customers can choose at checkout, in display order. */
    public function getActiveAreas()
    {
        $result = $this->conn->query(
            "SELECT area_id, region, area_name, delivery_fee, delivery_days
             FROM hm_delivery_areas
             WHERE is_active = 1
             ORDER BY sort_order, region, area_name"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** Every area with the number of orders that used it, for the admin list. */
    public function getAllAreas()
    {
        $result = $this->conn->query(
            "SELECT a.*, (SELECT COUNT(*) FROM hm_orders o WHERE o.delivery_area_id = a.area_id) AS order_count
             FROM hm_delivery_areas a
             ORDER BY a.sort_order, a.region, a.area_name"
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** One area, or false. $activeOnly is used by the checkout. */
    public function getArea($areaId, $activeOnly = false)
    {
        $sql = "SELECT * FROM hm_delivery_areas WHERE area_id = ?" . ($activeOnly ? " AND is_active = 1" : "");
        $stmt = $this->conn->prepare($sql);
        $areaId = (int) $areaId;
        $stmt->bind_param("i", $areaId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    /** True when another area already has this name (names are unique). */
    public function nameExists($name, $exceptId = 0)
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM hm_delivery_areas WHERE area_name = ? AND area_id <> ?");
        $exceptId = (int) $exceptId;
        $stmt->bind_param("si", $name, $exceptId);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_row();
        $stmt->close();
        return $exists;
    }

    public function addArea($region, $name, $fee, $days, $active, $sort)
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO hm_delivery_areas (region, area_name, delivery_fee, delivery_days, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssdsii", $region, $name, $fee, $days, $active, $sort);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function updateArea($areaId, $region, $name, $fee, $days, $active, $sort)
    {
        $stmt = $this->conn->prepare(
            "UPDATE hm_delivery_areas
             SET region = ?, area_name = ?, delivery_fee = ?, delivery_days = ?, is_active = ?, sort_order = ?
             WHERE area_id = ?"
        );
        $stmt->bind_param("ssdsiii", $region, $name, $fee, $days, $active, $sort, $areaId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    /** Only areas no order has used can be deleted; used ones are hidden instead. */
    public function deleteArea($areaId)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM hm_delivery_areas
             WHERE area_id = ?
               AND NOT EXISTS (SELECT 1 FROM hm_orders WHERE delivery_area_id = ?)"
        );
        $areaId = (int) $areaId;
        $stmt->bind_param("ii", $areaId, $areaId);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();
        return $deleted;
    }
}
