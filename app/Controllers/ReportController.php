<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\PromotionModel;
use App\Models\RfmAnalyticsModel;
use App\Models\SalesTargetModel;
use App\Models\StoreProfileModel;

class ReportController extends BaseController
{
    public function index()
    {
        return view('owner/report', $this->buildReportData());
    }

    public function printSales()
    {
        return view('reports/print_sales', $this->buildReportData());
    }

    public function printInvoice(int $id)
    {
        $order = (new OrderModel())->getOrderDetail($id);
        $role  = (string) session('user_role');

        if (! $order || ($role === 'customer' && (int) $order['user_id'] !== (int) session('user_id'))) {
            return redirect()->to(role_home_url($role))->with('error', 'Faktur tidak ditemukan.');
        }

        return view('reports/print_invoice', [
            'title' => 'Faktur ' . $order['invoice_code'],
            'order' => $order,
            'store' => (new StoreProfileModel())->getProfile(),
        ]);
    }

    private function buildReportData(): array
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01', strtotime('-5 months')));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        $report    = (new OrderModel())->getSalesReport($startDate, $endDate);
        $analytics = (new RfmAnalyticsModel())->getOwnerDashboardData();
        $store     = (new StoreProfileModel())->getProfile();
        $targetMap = (new SalesTargetModel())->getTargetMap();
        $ymKey     = date('Y-m', strtotime($endDate));

        return [
            'title'       => 'Laporan Penjualan & Retensi CRM',
            'pageTitle'   => 'Laporan Penjualan & Evaluasi CRM',
            'startDate'   => $startDate,
            'endDate'     => $endDate,
            'report'      => $report,
            'kpis'        => $analytics['kpis'],
            'segments'    => $analytics['segment_counts'],
            'promos'      => (new PromotionModel())->getPromoUsageStats(),
            'monthTarget' => $targetMap[$ymKey] ?? 0,
            'store'       => $store,
        ];
    }
}
