<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasSdsError;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    use HasSdsError;

    protected function sdsSubject(): string
    {
        return 'ตำแหน่ง';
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
    $id = $this->route('role')?->id;
    $guard = $this->input('guard_name', 'web');
    return [
      'name' => ['required', 'string', 'max:191', Rule::unique('roles', 'name')->where('guard_name', $guard)->ignore($id)],
      'org_id' => ['nullable', 'exists:organizations,id'],
      'guard_name' => ['required', 'string', 'max:50'],
      'permissions' => ['sometimes', 'array'],
      'permissions.*' => ['integer', 'exists:permissions,id'],
    ];
  }

  public function messages(): array
  {
    return ['name.unique' => 'ชื่อตำแหน่งซ้ำ'];
  }
}
