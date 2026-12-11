<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTimeEntriesRequest extends FormRequest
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
            'project_id' => 'bail|required|integer|exists:projects,id,deleted_at,NULL'.($this->user()->isAdministrator() ? '' : ',user_id,'.$this->user()->id),
            'work_type_id' => 'bail|required|integer|exists:work_types,id,deleted_at,NULL',
            'start_time'   => 'bail|required|date_format:'.config('app.date_format').' H:i:s',
            'end_time'     => 'bail|required|date_format:'.config('app.date_format').' H:i:s|after:start_time',
        ];
    }
}
