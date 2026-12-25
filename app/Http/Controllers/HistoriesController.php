<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use App\Support\CompanyScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Models\TestHistory;
use App\Http\Requests\TeshistoriesRequest;
use Carbon\Carbon;
use App\Models\User;
use App\Http\Requests\UserRequest;
use App\Models\Department;
use App\Models\Device;
use App\Models\Organization;
use App\Models\Prefixes;
use App\Models\Branches;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Log;
use App\Helpers\HashidsHelper;



use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class HistoriesController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list histories', only: ['index', 'show']),
            new Middleware('permission:create histories', only: ['create', 'store']),
            new Middleware('permission:edit histories', only: ['edit', 'update']),
            new Middleware('permission:delete histories', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $q = $request->get('q');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $status = $request->get('status');
        $brnId = $request->get('brn_id');

        // ผู้ใช้ของบริษัทเห็นเฉพาะข้อมูลบริษัทตัวเอง
        $user = $request->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $query = TestHistory::with('employee')
            ->when(!$isAdmin, fn($qq) => $qq->where('org_id', $user->org_id ?: 0));

        $branches = Branches::query()
            ->when(!$isAdmin, fn($qq) => $qq->where('org_id', $user->org_id ?: 0))
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($brnId) {
            // ประวัติเก่าบางรายการไม่มี brn_id ให้ยึดสาขาของพนักงานแทน
            $query->where(function ($query) use ($brnId) {
                $query->where('brn_id', $brnId)
                    ->orWhere(function ($query) use ($brnId) {
                        $query->whereNull('brn_id')
                            ->whereHas('employee', fn($e) => $e->where('brn_id', $brnId));
                    });
            });
        }

        if ($q) {
            $query->where(function ($query) use ($q) {
                $query->where('device_sn', 'like', "%$q%")
                    ->orWhereHas('employee', function ($query) use ($q) {
                        // พิมพ์ "ชื่อ นามสกุล" ได้: ทุกคำต้องตรงกับชื่อ นามสกุล หรือรหัสพนักงาน
                        foreach (preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                            $query->where(fn($w) => $w->where('first_name', 'like', "%$word%")
                                ->orWhere('last_name', 'like', "%$word%")
                                ->orWhere('emp_id', 'like', "%$word%"));
                        }
                    });
            });
        }

        if ($dateFrom) {
            $query->whereDate('testing_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('testing_date', '<=', $dateTo);
        }

        if ($status) {
            if ($status === 'pass') {
                $query->where('alcohol_level', '<=', 0);
            } elseif ($status === 'fail') {
                $query->where('alcohol_level', '>', 0);
            }
        }

        $test = $query->orderByDesc('testing_date')->paginate(15)->withQueryString();


        return view('testhistorys.index', compact(
            'test',
            'q',
            'branches',
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //

        $scope = CompanyScope::id();

        return view('testhistorys.create', [
            'employee' => Employee::when($scope !== null, fn($q) => $q->where('org_id', $scope))->orderBy('org_id')->get(),
            'orgs' => Organization::when($scope !== null, fn($q) => $q->where('id', $scope))->orderBy('id')->get()
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TeshistoriesRequest $request): RedirectResponse
    {
        //

        $data = $request->validated();

        // ต้องเป็นบริษัทของผู้ใช้ และพนักงานต้องอยู่ในบริษัทนั้น
        $this->ensureOwnCompany($data['org_id']);
        abort_unless(Employee::where('id', $data['tester_id'])->where('org_id', $data['org_id'])->exists(), 403);

        // รองรับค่า datetime-local "YYYY-MM-DDTHH:MM"
        // if (is_string($data['created_date'])) {
        //     $data['created_date'] = Carbon::parse($data['created_date']);
        // }

        $data['testing_date'] = Carbon::now('Asia/Bangkok')->toDateTimeString();

        if (!empty($data['device_sn'])) {
            $orgDevice = \App\Models\OrgDevice::where('serial_num', $data['device_sn'])->first();
            if ($orgDevice) {
                $data['brn_id'] = $orgDevice->brn_id;
            }
        }

        $device = TestHistory::create($data);

        return redirect()->route('histories.show', HashidsHelper::encode($device->id))
            ->with('success', 'สร้างอุปกรณ์สำเร็จ');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): View
    {
        $history = $this->findHistory($id);
        $this->ensureOwnCompany($history->org_id);

        return view('testhistorys.show', compact('history'));
    }

    /**
     * Display the receipt page for a history record (route: history/receipt/{id}).
     * /test-receipt/{id} ใช้เมธอดนี้ด้วย ผู้ที่ไม่ได้เข้าสู่ระบบเปิดได้ด้วยลิงก์จากเครื่องเป่า
     */
    public function receipt(string $id): View
    {
        $history = $this->findHistory($id);

        if (auth()->check()) {
            $this->ensureOwnCompany($history->org_id);
        }

        return view('testhistorys.show', compact('history'));
    }

    public function edit(string $id): View
    {
        $history = $this->findHistory($id);
        $this->ensureOwnCompany($history->org_id);

        return view('testhistorys.edit', [
            'history' => $history,
            'employees' => Employee::where('org_id', $history->org_id)->orderBy('first_name')->get(),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $history = $this->findHistory($id);
        $this->ensureOwnCompany($history->org_id);

        $data = $request->validate([
            'tester_id' => ['required', Rule::exists('employees', 'id')->where('org_id', $history->org_id)],
            'alcohol_level' => ['required', 'numeric', 'between:0,10000'],
            'testing_date' => ['required', 'date'],
            'device_sn' => ['nullable', 'string', 'max:191'],
        ], [], [
            'tester_id' => 'พนักงาน',
            'alcohol_level' => 'ระดับแอลกอฮอล์',
            'testing_date' => 'วันที่ตรวจ',
            'device_sn' => 'SN เครื่อง',
        ]);

        $data['testing_date'] = Carbon::parse($data['testing_date'])->toDateTimeString();
        $history->update($data);

        return redirect()->route('histories.index')->with('success', 'บันทึกการแก้ไขแล้ว');
    }

    public function destroy(string $id): RedirectResponse
    {
        $history = $this->findHistory($id);
        $this->ensureOwnCompany($history->org_id);
        $history->delete();

        return redirect()->route('histories.index')->with('success', 'ลบผลการทดสอบแล้ว');
    }

    private function findHistory(string $id): TestHistory
    {
        $decryptedId = HashidsHelper::decode($id);
        if ($decryptedId === null) {
            abort(404, 'Invalid history record identifier.');
        }

        return TestHistory::with([
            'employee.prefix',
            'employee.department',
            'employee.organization',
            'employee.Branches',
            'branch',
            'organization',
        ])->findOrFail($decryptedId);
    }

    public function filteredUsersTest(Request $request): JsonResponse
    {

        // $testhist [ {n:'01',name:'นายสมชาย ใจดี',   id:'EMP001',sn:'BRZ-2024-001',lvl:0.00,date:'9 มี.ค. 68  07:02',color:'#6c63ff',init:'สจ'},
        //       {n:'02',name:'นางสมหญิง รักงาน', id:'EMP002',sn:'BRZ-2024-001',lvl:0.00,date:'9 มี.ค. 68  07:15',color:'#00b4d8',init:'สง'},
        //       {n:'03',name:'นายวิชัย มั่นคง',  id:'EMP003',sn:'BRZ-2024-002',lvl:0.52,date:'9 มี.ค. 68  07:30',color:'#f72585',init:'วม'},
        //       {n:'04',name:'นางสาวอรทัย สดใส', id:'EMP004',sn:'BRZ-2024-002',lvl:0.00,date:'9 มี.ค. 68  07:45',color:'#06d6a0',init:'อส'},
        //       {n:'05',name:'นายประสิทธิ์ เก่งกาจ',id:'EMP005',sn:'BRZ-2024-003',lvl:0.18,date:'9 มี.ค. 68  08:00',color:'#ffd166',init:'ปก'},
        //       {n:'06',name:'นายสมชาย ใจดี',   id:'EMP001',sn:'BRZ-2024-003',lvl:0.00,date:'9 มี.ค. 68  14:00',color:'#6c63ff',init:'สจ'},
        //     ], 
        $datas = [];

        $data = TestHistory::where('org_id', CompanyScope::id() ?? 1)->get();

        foreach ($data as $index => $tests) {
            $getpem = Employee::where('id', $tests->tester_id)->first();
            $deve = Device::where('serial_num', $tests->device_sn)->first();
            $org = Organization::where('id', $tests->org_id)->first();
            $datas[$index]['id'] = $tests->id;
            $datas[$index]['f_name'] = $getpem->first_name;
            $datas[$index]['l_name'] = $getpem->last_name;
            $datas[$index]['prefix_id'] = $getpem->prefix_id;
            $datas[$index]['user_code'] = $getpem->user_code;
            $datas[$index]['alcohol_level'] = $tests->alcohol_level;
            $datas[$index]['testing_image'] = $tests->testing_image;
            $datas[$index]['device_sn'] = $tests->device_sn;
            $datas[$index]['device_name'] = $deve->serial_num;
            $datas[$index]['org_name'] = $org->name;
            $datas[$index]['org_id'] = $org->org_id;
            $datas[$index]['created_at'] = $tests->created_at;
            $datas[$index]['statusFilter'] = $tests->statusFilter;


        }

        return response()->json([
            'success' => true,
            'data' => $datas,
        ]);
    }
}
