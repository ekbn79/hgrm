<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Shared case registration rules (web, mobile, interop). Complainant details are optional (TOR i). */
class StoreCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('cases.create');
    }

    public function rules(): array
    {
        return self::caseRules();
    }

    public static function caseRules(): array
    {
        return [
            'client_uuid' => ['nullable', 'uuid'],
            'channel' => ['nullable', 'string', 'in:call_centre,walk_in,email,web,mobile,sms,whatsapp,ussd'],
            'case_type_id' => ['nullable', 'integer', Rule::exists('case_types', 'id')->where('is_active', true)],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'priority' => ['nullable', Rule::enum(Priority::class)],
            'subject' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'traditional_authority_id' => ['nullable', 'integer', 'exists:traditional_authorities,id'],
            'group_village_head' => ['nullable', 'string', 'max:120'],
            'village' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'catchment' => ['nullable', 'string', 'max:120'],
            'beneficiary_ref' => ['nullable', 'string', 'max:60'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'complainant' => ['nullable', 'array'],
            'complainant.first_name' => ['nullable', 'string', 'max:100'],
            'complainant.last_name' => ['nullable', 'string', 'max:100'],
            'complainant.phone' => ['nullable', 'string', 'max:20', 'regex:/^[+0-9 ()-]{7,20}$/'],
            'complainant.national_id' => ['nullable', 'string', 'max:30'],
            'complainant.gender' => ['nullable', 'in:female,male,other'],
            'complainant.age_group' => ['nullable', 'in:under_18,18_35,36_59,60_plus'],
            'complainant.has_disability' => ['nullable', 'boolean'],
            'complainant.is_deaf' => ['nullable', 'boolean'],
            'complainant.is_anonymous' => ['nullable', 'boolean'],
            'complainant.preferred_language' => ['nullable', 'in:en,ny'],
        ];
    }
}
