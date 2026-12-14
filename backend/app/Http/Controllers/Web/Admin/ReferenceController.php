<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\CaseKind;
use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Models\CaseType;
use App\Models\District;
use App\Models\Programme;
use App\Models\TraditionalAuthority;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceController extends Controller
{
    public function index(): View
    {
        return view('admin.reference', [
            'caseTypes' => CaseType::query()->orderBy('kind')->orderBy('name')->get(),
            'programmes' => Programme::query()->orderBy('name')->get(),
            'districts' => District::query()->withCount('traditionalAuthorities')->orderBy('name')->get(),
            'kinds' => CaseKind::cases(),
            'priorities' => Priority::cases(),
        ]);
    }

    public function storeCaseType(Request $request): RedirectResponse
    {
        $data = $this->caseTypeRules($request);
        $data['code'] = Str::upper(Str::slug($data['code'] ?? $data['name'], '_'));
        $type = CaseType::query()->create($data);
        AuditLogger::log('case_type.created', $type, [], $data);

        return back()->with('success', 'Case type added.');
    }

    public function updateCaseType(Request $request, CaseType $caseType): RedirectResponse
    {
        $data = $this->caseTypeRules($request, $caseType);
        unset($data['code']);
        $old = $caseType->only(array_keys($data));
        $caseType->update($data);
        AuditLogger::log('case_type.updated', $caseType, $old, $data);

        return back()->with('success', 'Case type updated.');
    }

    public function updateProgramme(Request $request, Programme $programme): RedirectResponse
    {
        $data = $request->validate(['notification_email' => ['nullable', 'email'], 'uses_catchment' => ['nullable', 'boolean'], 'is_active' => ['nullable', 'boolean']]);
        $data['uses_catchment'] = $request->boolean('uses_catchment');
        $data['is_active'] = $request->boolean('is_active');
        $programme->update($data);
        AuditLogger::log('programme.updated', $programme, [], $data);

        return back()->with('success', 'Programme updated.');
    }

    public function updateDistrict(Request $request, District $district): RedirectResponse
    {
        $data = $request->validate(['notification_email' => ['nullable', 'email']]);
        $district->update($data);
        AuditLogger::log('district.updated', $district, [], $data);

        return back()->with('success', 'District updated.');
    }

    /** CSV import of Traditional Authorities: district_code,ta_name (FR admin 12, with validation). */
    public function importTas(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $added = 0;
        $skipped = [];
        $line = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($line === 1 && Str::lower($row[0] ?? '') === 'district_code') {
                continue;
            }
            $district = District::query()->where('code', trim($row[0] ?? ''))->first();
            $name = trim($row[1] ?? '');
            if (! $district || $name === '' || mb_strlen($name) > 120) {
                $skipped[] = $line;

                continue;
            }
            $added += (int) TraditionalAuthority::query()->firstOrCreate(['district_id' => $district->id, 'name' => $name])->wasRecentlyCreated;
        }
        fclose($handle);
        AuditLogger::log('reference.tas_imported', null, [], ['added' => $added, 'skipped_lines' => $skipped]);

        return back()->with($skipped ? 'warning' : 'success', "Imported {$added} TA(s).".($skipped ? ' Skipped lines: '.implode(', ', array_slice($skipped, 0, 20)) : ''));
    }

    private function caseTypeRules(Request $request, ?CaseType $type = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['nullable', 'string', 'max:40', Rule::unique('case_types', 'code')->ignore($type?->id)],
            'kind' => ['required', Rule::enum(CaseKind::class)],
            'parent_id' => ['nullable', 'exists:case_types,id'],
            'default_priority' => ['required', Rule::enum(Priority::class)],
            'sla_days' => ['required', 'integer', 'min:1', 'max:365'],
            'is_sensitive' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_sensitive'] = $request->boolean('is_sensitive');
        $data['is_active'] = $type ? $request->boolean('is_active') : true;

        return $data;
    }
}
