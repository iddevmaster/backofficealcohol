<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Device;
use App\Models\TestHistory;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today('Asia/Bangkok'); // วันตามเวลาไทย ให้ตรงกับ testing_date
        $user = auth()->user();
        $orgId = $user ? $user->org_id : null;

        // Base Queries
        $employeeQuery = Employee::where('status', true);
        $deviceQuery = Device::query();
        $testHistoryQuery = TestHistory::query();

        // Apply Org Filter if applicable
        // ผู้ใช้ที่ไม่ใช่ผู้ดูแลและไม่มีบริษัท ต้องไม่เห็นข้อมูลของใครเลย
        if ($orgId || !$user->hasRole(['super-admin', 'admin'])) {
            $orgId = $orgId ?: 0;
            $employeeQuery->where('org_id', $orgId);
            
            // Devices don't have org_id directly, we map via OrgDevice
            $orgSerialNums = \App\Models\OrgDevice::where('org_id', $orgId)->pluck('serial_num');
            $deviceQuery->whereIn('serial_num', $orgSerialNums);
            
            $testHistoryQuery->where('org_id', $orgId);
        }

        // Summary Metrics
        $totalEmployees = $employeeQuery->count();
        
        // Active Devices (assume status = 1 means active)
        $activeDevices = (clone $deviceQuery)->where('status', 1)->count();
        
        // Total Tests Today
        $totalTestsToday = (clone $testHistoryQuery)->whereDate('testing_date', $today)->count();
        
        // Failed Tests Today (alcohol level > 0)
        $failedTestsToday = (clone $testHistoryQuery)->whereDate('testing_date', $today)
            ->where('alcohol_level', '>', 0)
            ->count();

        // Trends (Tests Volume over last 7 days)
        $last7Days = collect();
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            
            $last7Days->push([
                'date' => $date->format('Y-m-d'),
                'label' => $date->locale('th')->minDayName,
                'tests' => (clone $testHistoryQuery)->whereDate('testing_date', $date)->count(),
                'fails' => (clone $testHistoryQuery)->whereDate('testing_date', $date)->where('alcohol_level', '>', 0)->count(),
            ]);
        }

        // Monitoring
        // Recent Infractions
        $recentInfractions = (clone $testHistoryQuery)->with('employee')
            ->where('alcohol_level', '>', 0)
            ->orderBy('testing_date', 'desc')
            ->take(5)
            ->get();

        // Device Health
        $deviceHealth = (clone $deviceQuery)->orderBy('lastseen_at', 'desc')
            ->take(5)
            ->get();

        $stats = $this->statistics($request, clone $testHistoryQuery);

        return view('dashboard', compact(
            'stats',
            'totalEmployees',
            'activeDevices',
            'totalTestsToday',
            'failedTestsToday',
            'last7Days',
            'recentInfractions',
            'deviceHealth'
        ));
    }

    /**
     * สถิติตามช่วงที่เลือก: จำนวนการทดสอบต่อวัน อัตราผลเป็นศูนย์ และผู้มีผลเกินกำหนด
     * เลือกเป็นเดือนหรือช่วงวันที่ ถ้าไม่เลือกจะใช้เดือนปัจจุบัน
     */
    private function statistics(Request $request, $query): array
    {
        $filters = $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
        ]);

        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;
        $month = $filters['month'] ?? null;

        if (!$from && !$to) {
            $start = Carbon::createFromFormat('Y-m-d', ($month ?: now('Asia/Bangkok')->format('Y-m')).'-01');
            $from = $start->toDateString();
            $to = $start->endOfMonth()->toDateString();
        }

        $rows = $query->with('employee')
            ->when($from, fn($q) => $q->whereDate('testing_date', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('testing_date', '<=', $to))
            ->get();

        $total = $rows->count();
        $zero = $rows->where('alcohol_level', '<=', 0)->count();

        $daily = $rows
            ->groupBy(fn($row) => Carbon::parse($row->testing_date)->toDateString())
            ->map(fn($day, $date) => [
                'date' => $date,
                'total' => $day->count(),
                'zero' => $day->where('alcohol_level', '<=', 0)->count(),
                'over' => $day->where('alcohol_level', '>', 0)->count(),
            ])
            ->sortKeys()
            ->values();

        $over = $rows->where('alcohol_level', '>', 0)
            ->groupBy('tester_id')
            ->map(fn($tests) => [
                'emp_id' => $tests->first()->employee?->emp_id ?? '-',
                'name' => $tests->first()->employee
                    ? $tests->first()->employee->first_name.' '.$tests->first()->employee->last_name
                    : 'ไม่ทราบชื่อ',
                'times' => $tests->count(),
                'max' => round((float) $tests->max('alcohol_level'), 2),
            ])
            ->sortByDesc('max')
            ->values();

        return [
            'month' => $month,
            'from' => $from,
            'to' => $to,
            'total' => $total,
            'zero' => $zero,
            'zeroRate' => $total ? round($zero * 100 / $total, 1) : 0.0,
            'daily' => $daily,
            'over' => $over,
        ];
    }
}
