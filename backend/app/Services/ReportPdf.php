<?php

namespace App\Services;

use App\Models\District;
use App\Models\Programme;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/** Renders an aggregate report as a PDF (FRQ056). */
class ReportPdf
{
    public static function render(string $title, User $user, array $filters, string $groupBy, Collection $rows, ?array $kpis = null): string
    {
        return Pdf::loadView('reports.pdf', [
            'title' => $title,
            'user' => $user,
            'filterText' => self::describeFilters($filters),
            'groupLabel' => ReportBuilder::GROUPS[$groupBy] ?? 'Group',
            'rows' => $rows,
            'totals' => ReportBuilder::totals($rows),
            'kpis' => $kpis,
        ])->setPaper('a4', 'landscape')->setOption(['isFontSubsettingEnabled' => true])->output();
    }

    public static function describeFilters(array $f): string
    {
        $parts = [];
        if (! empty($f['programme_id'])) {
            $parts[] = 'Programme: '.Programme::query()->whereKey($f['programme_id'])->value('code');
        }
        if (! empty($f['district_id'])) {
            $parts[] = 'District: '.District::query()->whereKey($f['district_id'])->value('name');
        }
        foreach (['kind' => 'Kind', 'channel' => 'Channel', 'status' => 'Status', 'assigned_level' => 'Level'] as $k => $label) {
            if (! empty($f[$k])) {
                $parts[] = "{$label}: ".str_replace('_', ' ', $f[$k]);
            }
        }
        if (! empty($f['from']) || ! empty($f['to'])) {
            $parts[] = 'Received '.($f['from'] ?? 'start').' to '.($f['to'] ?? 'today');
        }

        return $parts ? implode(' · ', $parts) : 'All cases';
    }
}
