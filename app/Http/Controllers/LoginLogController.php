<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use Illuminate\Http\Request;

class LoginLogController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $month = $request->input('month', 'all');
        $year = $request->input('year', 'all');

        // 1. Dapatkan daftar tahun unik yang tercatat untuk opsi filter
        $isSqlite = \DB::getDriverName() === 'sqlite';
        $yearRaw = $isSqlite ? "strftime('%Y', login_at)" : "YEAR(login_at)";
        
        $availableYears = LoginLog::selectRaw("$yearRaw as year")
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->filter()
            ->map(function($y) {
                return (int)$y;
            })
            ->toArray();

        // Pastikan tahun sekarang masuk ke daftar opsi
        $currentYear = (int)date('Y');
        if (!in_array($currentYear, $availableYears)) {
            $availableYears[] = $currentYear;
            rsort($availableYears);
        }

        // 2. Query KPI Ringkasan berdasarkan Filter Periode
        $statsQuery = LoginLog::query();
        if ($year !== 'all') {
            $statsQuery->whereYear('login_at', $year);
        }
        if ($month !== 'all') {
            $statsQuery->whereMonth('login_at', $month);
        }

        $totalLogins = (clone $statsQuery)->count();
        $uniqueUsers = (clone $statsQuery)->distinct('user_id')->count('user_id');
        
        // Kunjungan hari ini (selalu hari ini saja, tidak terpengaruh filter)
        $loginsToday = LoginLog::whereDate('login_at', now()->toDateString())->count();

        // 3. Query Tabel Log (Paginated)
        $logsQuery = LoginLog::query();
        if ($year !== 'all') {
            $logsQuery->whereYear('login_at', $year);
        }
        if ($month !== 'all') {
            $logsQuery->whereMonth('login_at', $month);
        }
        if ($search) {
            $logsQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }
        $logs = $logsQuery->orderBy('login_at', 'desc')->paginate(20)->withQueryString();

        // 4. Pengolahan Data Grafik Tren
        $trendLabels = [];
        $trendValues = [];

        if ($month !== 'all' && $year !== 'all') {
            // Kasus A: Bulan & Tahun Spesifik -> Tampilkan Tren Harian di Bulan tersebut
            $daysInMonth = \Carbon\Carbon::create($year, $month, 1)->daysInMonth;
            $dateFilterRaw = $isSqlite ? "strftime('%Y-%m-%d', login_at)" : "DATE(login_at)";

            $dailyLogins = LoginLog::selectRaw("$dateFilterRaw as date, count(*) as count")
                ->whereYear('login_at', $year)
                ->whereMonth('login_at', $month)
                ->groupBy('date')
                ->get()
                ->pluck('count', 'date');

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                $trendLabels[] = sprintf('%02d', $d);
                $trendValues[] = $dailyLogins->get($dateStr, 0);
            }
        } elseif ($month === 'all' && $year !== 'all') {
            // Kasus B: Tahun Spesifik, Semua Bulan -> Tampilkan Tren Bulanan (Jan - Des)
            $monthFilterRaw = $isSqlite ? "strftime('%m', login_at)" : "MONTH(login_at)";

            $monthlyLogins = LoginLog::selectRaw("$monthFilterRaw as month_num, count(*) as count")
                ->whereYear('login_at', $year)
                ->groupBy('month_num')
                ->get()
                ->pluck('count', 'month_num');

            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%02d', $m);
                $count = $monthlyLogins->get($key) ?? $monthlyLogins->get($m) ?? 0;
                $trendLabels[] = $monthNames[$m - 1];
                $trendValues[] = $count;
            }
        } elseif ($month !== 'all' && $year === 'all') {
            // Kasus C: Bulan Spesifik, Semua Tahun -> Tampilkan Tren Bulan Tersebut selama 5 Tahun Terakhir
            $yearFilterRaw = $isSqlite ? "strftime('%Y', login_at)" : "YEAR(login_at)";

            $yearlyLoginsForMonth = LoginLog::selectRaw("$yearFilterRaw as year_num, count(*) as count")
                ->whereMonth('login_at', $month)
                ->groupBy('year_num')
                ->orderBy('year_num', 'asc')
                ->get()
                ->pluck('count', 'year_num');

            for ($y = $currentYear - 4; $y <= $currentYear; $y++) {
                $trendLabels[] = (string)$y;
                $trendValues[] = $yearlyLoginsForMonth->get($y) ?? $yearlyLoginsForMonth->get((string)$y) ?? 0;
            }
        } else {
            // Kasus D: Semua Bulan & Semua Tahun -> Tampilkan Tren 12 Bulan Terakhir (Rolling)
            for ($i = 11; $i >= 0; $i--) {
                $carbon = now()->subMonths($i);
                $m = $carbon->month;
                $y = $carbon->year;

                $count = LoginLog::whereYear('login_at', $y)
                    ->whereMonth('login_at', $m)
                    ->count();

                $trendLabels[] = $carbon->translatedFormat('M Y');
                $trendValues[] = $count;
            }
        }

        // 5. Pengolahan Data Grafik Proporsi Role
        $roleQuery = LoginLog::query();
        if ($year !== 'all') {
            $roleQuery->whereYear('login_at', $year);
        }
        if ($month !== 'all') {
            $roleQuery->whereMonth('login_at', $month);
        }

        $roleDistribution = $roleQuery->selectRaw("role, count(*) as count")
            ->groupBy('role')
            ->get();

        $roleLabels = $roleDistribution->pluck('role')->map(function($role) {
            return ucwords(str_replace('_', ' ', $role));
        });
        $roleValues = $roleDistribution->pluck('count');

        return view('login-logs.index', compact(
            'logs', 'totalLogins', 'loginsToday', 'uniqueUsers', 'search',
            'trendLabels', 'trendValues', 'roleLabels', 'roleValues',
            'month', 'year', 'availableYears'
        ));
    }
}
