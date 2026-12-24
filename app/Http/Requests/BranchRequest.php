<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasSdsError;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    use HasSdsError;

    protected function sdsSubject(): string
    {
        return 'สาขา';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
         return [
            'brn_id'      => ['nullable','string','max:50'/*, Rule::unique('branches','brn_id')->ignore($id)*/],
            'name'        => ['required','string','max:255', Rule::unique('branches','name')
                                ->where('org_id', $this->input('org_id'))
                                ->ignore($this->route('branch')?->id)],
            'address'     => ['required','string','max:500'],
            'tambon_id'   => ['required','integer'],
            'amphur_id'   => ['required','integer'],
            'province_id' => ['required','integer'],
            'org_id'      => ['required','string','max:50'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'ชื่อสาขาซ้ำ'];
    }

        public function attributes(): array
    {
        return [
            'brn_id'      => 'รหัสสาขา',
            'name'        => 'ชื่อสาขา',
            'address'     => 'ที่อยู่',
            'tambon_id'   => 'ตำบล',
            'amphur_id'   => 'อำเภอ',
            'province_id' => 'จังหวัด',
            'org_id'      => 'รหัสองค์กร',
        ];
    }
}
