<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MassDestroyRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    public function rules()
    {
        return [
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'bail|required|integer|min:1|distinct',
        ];
    }
}
