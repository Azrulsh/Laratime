<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Factory;

class ReportRequest extends FormRequest
{
    public function authorize()
    {
        return $this->user() !== null;
    }

    protected function validationData()
    {
        return array_merge(['from' => date(config('app.date_format')), 'to' => date(config('app.date_format'))], $this->all());
    }

    public function rules()
    {
        return [
            'from' => 'bail|required|date_format:'.config('app.date_format'),
            'to' => 'bail|required|date_format:'.config('app.date_format'),
        ];
    }

    public function validator(Factory $factory)
    {
        $data = $this->validationData();
        $validator = $factory->make($data, $this->rules());
        $validator->after(function ($validator) use ($data) {
            if (!$validator->errors()->has('from') && !$validator->errors()->has('to')) {
                $format = '!'.config('app.date_format');
                $from = Carbon::createFromFormat($format, $data['from']);
                $to = Carbon::createFromFormat($format, $data['to']);
                if ($to->lt($from)) {
                    $validator->errors()->add('to', 'The end date must be on or after the start date.');
                }
            }
        });

        return $validator;
    }
}
