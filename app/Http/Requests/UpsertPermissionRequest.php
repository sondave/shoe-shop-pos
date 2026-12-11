<?php

namespace App\Http\Requests;

use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertPermissionRequest extends FormRequest
{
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
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $permission = $this->route('permission');
        $nameRules = [
            'required',
            'string',
            'max:255',
            Rule::unique('permissions', 'name')
                ->where('guard_name', 'web')
                ->ignore(is_object($permission) ? $permission->id : null),
        ];

        if ($permission instanceof Permission
            && in_array($permission->name, Permission::SYSTEM_PERMISSION_NAMES, true)) {
            $nameRules[] = Rule::in([$permission->name]);
        }

        return [
            'name' => $nameRules,
            'group' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
