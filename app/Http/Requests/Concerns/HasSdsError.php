<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;

/**
 * ข้อความแจ้งเมื่อบันทึกไม่สำเร็จตาม SDS เช่น "ไม่สามารถเพิ่มบริษัทได้ เนื่องจากชื่อบริษัทซ้ำ"
 * request ที่ใช้ trait นี้ต้องมี sdsSubject()
 */
trait HasSdsError
{
    public function withValidator($validator): void
    {
        $validator->after(function (Validator $validator) {
            $errors = $validator->errors();

            if ($errors->isEmpty()) {
                return;
            }

            $message = ($this->isMethod('post') ? 'ไม่สามารถเพิ่ม' : 'ไม่สามารถแก้ไข').$this->sdsSubject().'ได้';
            $duplicate = collect($errors->all())->first(fn ($error) => str_ends_with($error, 'ซ้ำ'));

            $errors->add('sds', $duplicate ? "{$message} เนื่องจาก{$duplicate}" : $message);
        });
    }
}
