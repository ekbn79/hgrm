<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['settings' => Setting::query()->orderBy('key')->get()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = $request->input('settings', []);
        foreach (Setting::query()->get() as $s) {
            $current = $s->value;
            $new = match (true) {
                is_bool($current) => isset($input[$s->key]),
                is_int($current) => isset($input[$s->key]) ? max(0, (int) $input[$s->key]) : $current,
                is_array($current) => array_values(array_filter(array_map('trim', explode(',', (string) ($input[$s->key] ?? ''))))),
                default => $input[$s->key] ?? $current,
            };
            if ($new !== $current) {
                Setting::put($s->key, $new);
                AuditLogger::log('setting.changed', null, [$s->key => $current], [$s->key => $new]);
            }
        }

        return back()->with('success', 'Settings saved.');
    }
}
