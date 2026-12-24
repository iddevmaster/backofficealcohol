{{-- สถิติการทดสอบตามช่วงที่เลือก (SRS F35 / SDS FD34) --}}
<style>
    @media print {
        header, #sidebar, footer, nav, .no-print { display: none !important; }
        main { margin-left: 0 !important; padding-top: 0 !important; }
    }
</style>

<div class="mt-6 p-6 shadow-sm border border-secondary-100 rounded-lg bg-white">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="text-lg font-semibold text-secondary-900">
            สถิติการทดสอบ {{ $stats['from'] ? \Carbon\Carbon::parse($stats['from'])->format('d/m/Y') : '' }}
            – {{ $stats['to'] ? \Carbon\Carbon::parse($stats['to'])->format('d/m/Y') : '' }}
        </h2>
        <button type="button" onclick="window.print()" class="no-print px-4 py-2 rounded-md border border-gray-300 text-sm">พิมพ์</button>
    </div>

    <form method="get" action="{{ route('dashboard') }}" class="no-print flex flex-wrap items-end gap-3 mb-4">
        <label class="text-sm">เดือน
            <input type="month" name="month" value="{{ $stats['month'] }}" class="block rounded border-gray-300">
        </label>
        <label class="text-sm">หรือตั้งแต่วันที่
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="block rounded border-gray-300">
        </label>
        <label class="text-sm">ถึงวันที่
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="block rounded border-gray-300">
        </label>
        <button class="px-4 py-2 rounded-md bg-slate-900 text-white text-sm">แสดง</button>
        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-md bg-gray-100 text-sm">ล้างค่า</a>
    </form>

    @if($stats['total'] === 0)
        <p class="text-sm text-secondary-500 text-center py-6">ไม่พบข้อมูลในช่วงที่เลือก</p>
    @else
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="rounded-md border border-secondary-100 p-4">
                <p class="text-sm text-secondary-600">จำนวนการทดสอบ</p>
                <p class="text-2xl font-semibold">{{ number_format($stats['total']) }} ครั้ง</p>
            </div>
            <div class="rounded-md border border-secondary-100 p-4">
                <p class="text-sm text-secondary-600">อัตราผลเป็นศูนย์</p>
                <p class="text-2xl font-semibold">{{ number_format($stats['zeroRate'], 1) }}%</p>
                <p class="text-xs text-secondary-500">{{ number_format($stats['zero']) }} จาก {{ number_format($stats['total']) }} ครั้ง</p>
            </div>
            <div class="rounded-md border border-secondary-100 p-4">
                <p class="text-sm text-secondary-600">จำนวนผู้มีผลเกินกำหนด</p>
                <p class="text-2xl font-semibold">{{ number_format($stats['over']->count()) }} คน</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="overflow-x-auto">
                <h3 class="font-semibold mb-2">จำนวนการทดสอบต่อวัน</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left">วันที่</th>
                            <th class="px-3 py-2 text-right">ทดสอบ</th>
                            <th class="px-3 py-2 text-right">ผลเป็นศูนย์</th>
                            <th class="px-3 py-2 text-right">เกินกำหนด</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stats['daily'] as $day)
                            <tr>
                                <td class="px-3 py-2">{{ \Carbon\Carbon::parse($day['date'])->format('d/m/Y') }}</td>
                                <td class="px-3 py-2 text-right">{{ $day['total'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $day['zero'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $day['over'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="overflow-x-auto">
                <h3 class="font-semibold mb-2">ผู้มีผลเกินกำหนด</h3>
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left">รหัสพนักงาน</th>
                            <th class="px-3 py-2 text-left">ชื่อ - สกุล</th>
                            <th class="px-3 py-2 text-right">จำนวนครั้ง</th>
                            <th class="px-3 py-2 text-right">สูงสุด (mg/L)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stats['over'] as $person)
                            <tr>
                                <td class="px-3 py-2">{{ $person['emp_id'] }}</td>
                                <td class="px-3 py-2">{{ $person['name'] }}</td>
                                <td class="px-3 py-2 text-right">{{ $person['times'] }}</td>
                                <td class="px-3 py-2 text-right text-red-600">{{ number_format($person['max'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-4 text-center text-secondary-500">ไม่มีผู้มีผลเกินกำหนด</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
