<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesToCompany;
use App\Models\Branches;
use App\Models\Device;
use App\Support\CompanyScope;
use App\Models\Organization;
use App\Models\OrgDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class OrgDeviceController extends Controller implements HasMiddleware
{
    use ScopesToCompany;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:list org_devices', only: ['index']),
            new Middleware('permission:create org_devices', only: ['store']),
            new Middleware('permission:edit org_devices', only: ['update']),
            new Middleware('permission:delete org_devices', only: ['destroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        $q = (string) $request->get('q', '');

        $devices = OrgDevice::with(['organization', 'branch'])
            ->when(! $isAdmin, function ($qq) use ($user) {
                $qq->where('org_id', $user->org_id);
            })
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('serial_num', 'like', "%{$q}%")
                        ->orWhere('note', 'like', "%{$q}%")
                        ->orWhereHas('organization', function ($orgQuery) use ($q) {
                            $orgQuery->where('name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('branch', function ($brnQuery) use ($q) {
                            $brnQuery->where('name', 'like', "%{$q}%");
                        });
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // Get organizations and devices for the add modal select dropdown
        $organizations = Organization::when(! $isAdmin, fn ($qq) => $qq->where('id', CompanyScope::id()))->orderBy('name')->get();
        $masterDevices = Device::orderBy('serial_num')->get();

        $hardwareBySerial = $masterDevices->keyBy('serial_num');

        return view('org_devices.index', compact('devices', 'organizations', 'masterDevices', 'hardwareBySerial', 'q'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDevice($request, 'ไม่สามารถเพิ่มเครื่องเป่าแอลกอฮอล์ได้', [
            'name' => 'required|string|max:255',
            'serial_num' => 'required|string|max:255|exists:devices,serial_num|unique:org_devices,serial_num',
            'org_id' => 'required|exists:organizations,id',
            'brn_id' => 'required|exists:branches,id',
            'note' => 'nullable|string|max:255',
        ], [
            'name.required' => 'กรุณากรอกชื่ออุปกรณ์',
            'serial_num.required' => 'กรุณาเลือก Serial Number',
            'serial_num.exists' => 'ไม่พบ Serial Number นี้ในระบบ',
            'serial_num.unique' => 'Serial Number นี้ถูกใช้งานโดยองค์กรอื่นแล้ว',
            'org_id.required' => 'กรุณาเลือกองค์กร',
            'org_id.exists' => 'ไม่พบข้อมูลองค์กรนี้ในระบบ',
            'brn_id.required' => 'กรุณาเลือกสาขา',
            'brn_id.exists' => 'ไม่พบข้อมูลสาขานี้ในระบบ',
        ]);

        $this->ensureOwnCompany($data['org_id']);
        $this->ensureOwnCompany(Branches::find($data['brn_id'])?->org_id);

        OrgDevice::create($data);

        return redirect()->route('org-devices.index')
            ->with('success', 'เพิ่มอุปกรณ์ขององค์กรสำเร็จแล้ว');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, OrgDevice $orgDevice): RedirectResponse
    {
        $this->ensureOwnCompany($orgDevice->org_id);

        $user = auth()->user();
        $isAdmin = $user->hasRole(['super-admin', 'admin']);

        if (! $isAdmin) {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'note' => 'nullable|string|max:255',
            ], [
                'name.required' => 'กรุณากรอกชื่ออุปกรณ์',
            ]);

            $orgDevice->update([
                'name' => $data['name'],
                'note' => $data['note'] ?? null,
            ]);
        } else {
            $data = $this->validateDevice($request, 'ไม่สามารถแก้ไขเครื่องเป่าแอลกอฮอล์ได้', [
                'name' => 'required|string|max:255',
                'serial_num' => 'required|string|max:255|exists:devices,serial_num|unique:org_devices,serial_num,'.$orgDevice->id,
                'org_id' => 'required|exists:organizations,id',
                'brn_id' => 'required|exists:branches,id',
                'note' => 'nullable|string|max:255',
            ], [
                'name.required' => 'กรุณากรอกชื่ออุปกรณ์',
                'serial_num.required' => 'กรุณาเลือก Serial Number',
                'serial_num.exists' => 'ไม่พบ Serial Number นี้ในระบบ',
                'serial_num.unique' => 'Serial Number นี้ถูกใช้งานโดยองค์กรอื่นแล้ว',
                'org_id.required' => 'กรุณาเลือกองค์กร',
                'org_id.exists' => 'ไม่พบข้อมูลองค์กรนี้ในระบบ',
                'brn_id.required' => 'กรุณาเลือกสาขา',
                'brn_id.exists' => 'ไม่พบข้อมูลสาขานี้ในระบบ',
            ]);

            $orgDevice->update($data);
        }

        return redirect()->route('org-devices.index')
            ->with('success', 'อัปเดตข้อมูลอุปกรณ์ขององค์กรสำเร็จแล้ว');
    }

    /** ตรวจข้อมูล ถ้าไม่ผ่านให้แจ้งข้อความตาม SDS เพิ่มจากข้อความรายช่อง */
    private function validateDevice(Request $request, string $sdsMessage, array $rules, array $messages): array
    {
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            throw ValidationException::withMessages($validator->errors()->messages() + ['sds' => $sdsMessage]);
        }

        return $validator->validated();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(OrgDevice $orgDevice): RedirectResponse
    {
        $this->ensureOwnCompany($orgDevice->org_id);
        $orgDevice->delete();

        return redirect()->route('org-devices.index')
            ->with('success', 'ลบอุปกรณ์ขององค์กรสำเร็จแล้ว');
    }

    /**
     * Set the public password for the device.
     */
    public function setPwd(Request $request, OrgDevice $orgDevice): RedirectResponse
    {
        if (! auth()->user()->can('list org_devices')) {
            abort(403, 'Unauthorized action.');
        }
        $this->ensureOwnCompany($orgDevice->org_id);

        $data = $request->validate([
            'public_pwd' => 'nullable|string|regex:/^[0-9]{6}$/',
        ], [
            'public_pwd.regex' => 'รหัสผ่านต้องเป็นตัวเลขความยาว 6 หลักเท่านั้น',
        ]);

        $orgDevice->update([
            'public_pwd' => $data['public_pwd'],
        ]);

        return redirect()->route('org-devices.index')
            ->with('success', 'ตั้งค่ารหัสผ่านสาธารณะสำเร็จแล้ว');
    }
}
