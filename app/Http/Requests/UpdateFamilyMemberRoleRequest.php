<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFamilyMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', 'in:admin,member'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Role anggota wajib dipilih.',
            'role.in' => 'Role hanya dapat berupa Admin atau Member.',
        ];
    }
}
