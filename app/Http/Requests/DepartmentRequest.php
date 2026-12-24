<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasSdsError;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    use HasSdsError;

    protected function sdsSubject(): string
    {
        return 'ฝ่าย';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
          return true; // ชั่วคราวเพื่อให้ผ่านก่อน
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
               return [
            'dpm_id' => [
                'nullable','string','max:50',
                // Rule::unique('departments','dpm_id')->ignore($id),
            ],
            'name'   => ['required','string','max:255', Rule::unique('departments','name')
                            ->where('brn_id', $this->input('brn_id'))
                            ->ignore($this->route('department')?->id)],
            'brn_id' => ['required','string','max:50'],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'ชื่อฝ่ายซ้ำ'];
    }

      public function attributes(): array
    {
        return [
            'dpm_id' => 'รหัสแผนก',
            'name'   => 'ชื่อแผนก',
            'brn_id' => 'รหัสสาขา',
        ];
    }
}
