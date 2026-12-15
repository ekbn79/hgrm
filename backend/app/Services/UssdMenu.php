<?php

namespace App\Services;

use App\Enums\CaseChannel;
use App\Enums\CaseKind;
use App\Enums\CaseStatus;
use App\Models\District;
use App\Models\GrmCase;
use App\Support\PhoneHasher;
use Illuminate\Support\Str;

/**
 * USSD menu (Africa's Talking style: the full input path arrives as "1*2*Zomba*text").
 * Works on any feature phone, no data bundle needed. Responses start with CON (continue) or END.
 */
class UssdMenu
{
    private const PROGRAMMES = ['1' => 'SCTP', '2' => 'CSEPWP', '3' => 'UBR', '4' => null];

    private const KINDS = ['1' => CaseKind::Grievance, '2' => CaseKind::Query, '3' => CaseKind::Suggestion];

    public function __construct(private readonly ConversationEngine $engine) {}

    public function handle(string $phone, string $text): string
    {
        $parts = $text === '' ? [] : explode('*', $text);
        $lang = 'en';
        if (($parts[0] ?? null) === '5') { // Chichewa: the rest of the path is shifted by one
            $lang = 'ny';
            array_shift($parts);
        }
        app()->setLocale($lang);

        if ($parts === []) {
            return 'CON '.__('bot.ussd_welcome');
        }
        [$choice] = $parts;

        if ($choice === '4') {
            if (! isset($parts[1])) {
                return 'CON '.__('bot.ask_reference');
            }

            return 'END '.$this->status($parts[1], $phone);
        }
        if (! isset(self::KINDS[$choice])) {
            return 'END '.__('bot.invalid');
        }

        return match (count($parts)) {
            1 => 'CON '.__('bot.programme'),
            2 => array_key_exists($parts[1], self::PROGRAMMES) ? 'CON '.__('bot.district') : 'END '.__('bot.invalid'),
            3 => 'CON '.__('bot.description'), // unknown district names are kept as null; the call centre completes them
            4 => 'CON '.__('bot.beneficiary_ref'),
            5 => 'CON '.__('bot.confirm', ['summary' => Str::limit($parts[3], 60)]),
            default => $this->submit($phone, $parts),
        };
    }

    private function submit(string $phone, array $parts): string
    {
        if (($parts[5] ?? '') !== '1') {
            return 'END '.__('bot.cancelled');
        }
        $district = $this->district($parts[2]);
        $case = $this->engine->createCase(CaseChannel::Ussd, $phone, [
            'kind' => self::KINDS[$parts[0]]->value,
            'programme' => self::PROGRAMMES[$parts[1]] ?? null,
            'district_id' => $district ?: null,
            'description' => mb_substr($parts[3], 0, 2000),
            'beneficiary_ref' => $parts[4] === '0' ? null : $parts[4],
        ]);

        return 'END '.__('bot.registered', ['ref' => $case->reference]);
    }

    /** @return int|null|false district id, null when skipped, false when unknown */
    private function district(string $name): int|null|false
    {
        if ($name === '0') {
            return null;
        }
        $d = District::query()->whereRaw('LOWER(name) LIKE ?', [Str::lower(trim($name)).'%'])->first();

        return $d?->id ?? false;
    }

    private function status(string $reference, string $phone): string
    {
        $case = GrmCase::query()->where('reference', Str::upper(trim($reference)))
            ->whereHas('complainant', fn ($q) => $q->where('phone_hash', PhoneHasher::hash($phone)))->first();
        if (! $case) {
            return __('bot.not_found');
        }
        $extra = in_array($case->status->value, CaseStatus::open(), true) && $case->due_at ? __('bot.status_due', ['date' => $case->due_at->toDateString()]) : '';

        return __('bot.status', ['ref' => $case->reference, 'status' => $case->status->label(), 'extra' => $extra]);
    }
}
