<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Pedagang\DashboardController as WebDashboardController;

class ReportController extends Controller
{
    /** PDF yang sama dengan halaman web: penjualan bulan berjalan, A4 portrait. */
    public function export(WebDashboardController $dashboard)
    {
        return $dashboard->exportReport();
    }
}
