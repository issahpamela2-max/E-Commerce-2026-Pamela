<?php

require_once __DIR__ . '/../classes/ReportClass.php';

/*
 * Reports for the admin dashboard and analytics page. Checks the date range
 * once, then passes calls through to ReportClass (see that class for what
 * each figure counts).
 */
class ReportController
{
    private $reports;

    public function __construct()
    {
        $this->reports = new ReportClass();
    }

    /**
     * A safe date range from the address bar: both dates valid, in order and
     * not in the future. Anything else falls back to the last 30 days.
     * Returns [start, end] as 'Y-m-d'.
     */
    public static function dateRange($start, $end)
    {
        $today = date('Y-m-d');
        $valid = function ($date) {
            $parsed = DateTime::createFromFormat('Y-m-d', (string) $date);
            return $parsed && $parsed->format('Y-m-d') === $date;
        };

        if ($valid($start) && $valid($end) && $start <= $end && $end <= $today) {
            return [$start, $end];
        }
        return [date('Y-m-d', strtotime('-29 days')), $today];
    }

    public function shopSummary($start, $end) { return $this->reports->shopSummary($start, $end); }
    public function customSummary($start, $end) { return $this->reports->customSummary($start, $end); }
    public function incomeOverTime($start, $end) { return $this->reports->incomeOverTime($start, $end); }
    public function topProducts($start, $end) { return $this->reports->topProducts($start, $end); }
    public function categorySales($start, $end) { return $this->reports->categorySales($start, $end); }
    public function ordersByArea($start, $end) { return $this->reports->ordersByArea($start, $end); }
    public function paymentMethods($start, $end) { return $this->reports->paymentMethods($start, $end); }
    public function recentOrders($start, $end) { return $this->reports->recentOrders($start, $end); }
    public function salesLines($start, $end) { return $this->reports->salesLines($start, $end); }
    public function customPipeline() { return $this->reports->customPipeline(); }
    public function attention() { return $this->reports->attention(); }
}
