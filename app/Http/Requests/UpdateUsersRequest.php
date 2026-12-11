<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUsersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'password' => 'sometimes|nullable|string|min:8|max:72',
            'name'    => 'bail|required|string|max:255',
            'email'   => 'bail|required|string|email|max:255|unique:users,email,'.(int) $this->route('user'),
            'role_id' => 'bail|required|integer|exists:roles,id,deleted_at,NULL',
        ];
    }
}
