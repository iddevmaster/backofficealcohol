<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasSdsError;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrganizationRequest extends FormRequest
{
    use HasSdsError;

    protected function sdsSubject(): string
    {
        return 'บริษัท';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
 public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'org_id'   => ['nullable','uuid'],  // ถ้าไม่ส่งมา จะ gen อัตโนมัติใน Controller
            'org_code' => ['required','string','max:50', Rule::unique('organizations','org_code')->ignore($this->route('organization')?->id)],
            'name'     => ['required','string','max:255', Rule::unique('organizations','name')->ignore($this->route('organization')?->id)],
            'logo'     => ['nullable','string','max:255'], // เก็บ path/URL เป็น string
            'status'   => ['required','boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'ชื่อบริษัทซ้ำ',
            'org_code.unique' => 'ตัวย่อองค์กรซ้ำ',
        ];
    }

    public function attributes(): array
    {
        return [
            'org_id'   => 'รหัสองค์กร (UUID)',
            'org_code' => 'ตัวย่อองค์กร',
            'name'     => 'ชื่อองค์กร',
            'logo'     => 'โลโก้',
            'status'   => 'สถานะ',
        ];
    }
}
