<?php

namespace App\Services;

use App\Enums\CaseChannel;
use App\Enums\CaseKind;
use App\Enums\CaseStatus;
use App\Models\CaseType;
use App\Models\ChannelSession;
use App\Models\District;
use App\Models\GrmCase;
use App\Models\Programme;
use App\Services\Notifications\Notifier;
use App\Support\PhoneHasher;
use Illuminate\Support\Str;

/**
 * Menu-driven chatbot shared by WhatsApp and two-way SMS (incl. free SMS for deaf callers, TOR q).
 * Conversation state lives in channel_sessions, keyed by channel + phone hash, and expires after 30 minutes.
 */
class ConversationEngine
{
    private const PROGRAMMES = ['1' => 'SCTP', '2' => 'CSEPWP', '3' => 'UBR', '4' => null];

    private const KINDS = ['1' => CaseKind::Grievance, '2' => CaseKind::Query, '3' => CaseKind::Suggestion];

    public function __construct(private readonly CaseWorkflow $workflow, private readonly Notifier $notifier) {}

    /** @return array{reply: string, buttons: array<int, array{id: string, title: string}>} */
    public function handle(CaseChannel $channel, string $phone, string $text): array
    {
        $text = trim($text);
        $session = $this->session($channel, $phone);
        app()->setLocale($session->data['lang'] ?? 'en');
        $upper = Str::upper($text);

        // Global keywords work from any state
        if (in_array($upper, ['HI', 'HELLO', 'MENU', 'START', 'MONI', '0'], true) && $session->state !== 'beneficiary_ref' && $session->state !== 'district') {
            return $this->go($session, 'menu', __('bot.welcome'));
        }
        if (preg_match('/^(STATUS|MLANDU)\s+(\S+)/i', $text, $m)) {
            return $this->reply($this->statusText($m[2], $phone));
        }
        if (preg_match('/^(RATE)\s+(\S+)\s+([1-5])/i', $text, $m)) {
            return $this->reply($this->rate($m[2], $phone, (int) $m[3]));
        }

        // SMS without an active flow: register the message directly so deaf users need one SMS only
        if ($channel === CaseChannel::Sms && $session->state === 'new' && mb_strlen($text) >= 15) {
            $case = $this->createCase($channel, $phone, ['kind' => CaseKind::Grievance->value, 'description' => $text]);
            $this->end($session);

            return $this->reply(__('bot.registered', ['ref' => $case->reference]));
        }

        return match ($session->state) {
            'menu' => $this->onMenu($session, $text),
            'programme' => $this->onProgramme($session, $text),
            'district' => $this->onDistrict($session, $text),
            'description' => $this->onDescription($session, $text),
            'beneficiary_ref' => $this->onBeneficiaryRef($session, $text),
            'confirm' => $this->onConfirm($session, $channel, $phone, $text),
            'status' => $this->onStatus($session, $phone, $text),
            'rating' => $this->onRating($session, $phone, $text),
            default => $this->go($session, 'menu', __('bot.welcome')),
        };
    }

    /** Ask the complainant to rate a resolved case on their channel (FRQ011). */
    public function startRating(GrmCase $case): ?string
    {
        $phone = $case->complainant?->phone;
        if (! $phone) {
            return null;
        }
        $session = $this->session($case->channel, $phone);
        $this->go($session, 'rating', '', ['reference' => $case->reference]);

        return __('bot.rate', ['ref' => $case->reference]);
    }

    private function onMenu(ChannelSession $s, string $text): array
    {
        if ($text === '4') {
            return $this->go($s, 'status', __('bot.ask_reference'));
        }
        if ($text === '5') {
            $lang = ($s->data['lang'] ?? 'en') === 'en' ? 'ny' : 'en';
            app()->setLocale($lang);

            return $this->go($s, 'menu', __('bot.welcome'), ['lang' => $lang]);
        }
        if (! isset(self::KINDS[$text])) {
            return $this->reply(__('bot.invalid')."\n\n".__('bot.welcome'));
        }

        return $this->go($s, 'programme', __('bot.programme'), ['kind' => self::KINDS[$text]->value]);
    }

    private function onProgramme(ChannelSession $s, string $text): array
    {
        if (! array_key_exists($text, self::PROGRAMMES)) {
            return $this->reply(__('bot.invalid')."\n".__('bot.programme'));
        }

        return $this->go($s, 'district', __('bot.district'), ['programme' => self::PROGRAMMES[$text]]);
    }

    private function onDistrict(ChannelSession $s, string $text): array
    {
        if ($text === '0') {
            return $this->go($s, 'description', __('bot.description'), ['district_id' => null]);
        }
        $district = District::query()->whereRaw('LOWER(name) = ?', [Str::lower($text)])->first()
            ?? District::query()->whereRaw('LOWER(name) LIKE ?', [Str::lower($text).'%'])->first();
        if (! $district) {
            return $this->reply(__('bot.district_unknown'));
        }

        return $this->go($s, 'description', __('bot.description'), ['district_id' => $district->id]);
    }

    private function onDescription(ChannelSession $s, string $text): array
    {
        if (mb_strlen($text) < 5) {
            return $this->reply(__('bot.description'));
        }

        return $this->go($s, 'beneficiary_ref', __('bot.beneficiary_ref'), ['description' => mb_substr($text, 0, 2000)]);
    }

    private function onBeneficiaryRef(ChannelSession $s, string $text): array
    {
        $ref = $text === '0' ? null : mb_substr($text, 0, 60);
        $d = $s->data + ['beneficiary_ref' => $ref];
        $summary = Str::limit($d['description'], 120)."\n".($d['programme'] ?? '-').' / '.(District::query()->find($d['district_id'] ?? 0)?->name ?? '-');

        return $this->go($s, 'confirm', __('bot.confirm', ['summary' => $summary]), ['beneficiary_ref' => $ref]);
    }

    private function onConfirm(ChannelSession $s, CaseChannel $channel, string $phone, string $text): array
    {
        if ($text === '2') {
            $this->end($s);

            return $this->reply(__('bot.cancelled'));
        }
        if ($text !== '1') {
            return $this->reply(__('bot.invalid'));
        }
        $case = $this->createCase($channel, $phone, $s->data);
        $this->end($s);

        return $this->reply(__('bot.registered', ['ref' => $case->reference]));
    }

    private function onStatus(ChannelSession $s, string $phone, string $text): array
    {
        $this->end($s);

        return $this->reply($this->statusText($text, $phone));
    }

    private function onRating(ChannelSession $s, string $phone, string $text): array
    {
        if (! preg_match('/^[1-5]$/', $text)) {
            return $this->reply(__('bot.invalid'));
        }
        $ref = $s->data['reference'] ?? '';
        $this->end($s);

        return $this->reply($this->rate($ref, $phone, (int) $text));
    }

    public function createCase(CaseChannel $channel, string $phone, array $d): GrmCase
    {
        $programme = ! empty($d['programme']) ? Programme::query()->where('code', $d['programme'])->first() : null;
        // Map the caller's choice to the generic type of that kind; the call centre refines it when classifying
        $type = CaseType::query()->where('kind', $d['kind'] ?? 'grievance')->whereNull('parent_id')->where('code', 'like', '%GENERAL%')->first();

        return $this->workflow->register([
            'description' => $d['description'],
            'programme_id' => $programme?->id,
            'district_id' => $d['district_id'] ?? null,
            'beneficiary_ref' => $d['beneficiary_ref'] ?? null,
            'case_type_id' => $type?->id,
            'complainant' => ['phone' => PhoneHasher::normalize($phone), 'is_deaf' => $channel === CaseChannel::Sms, 'preferred_language' => app()->getLocale()],
        ], null, $channel);
    }

    private function statusText(string $reference, string $phone): string
    {
        $case = $this->findOwnCase($reference, $phone);
        if (! $case) {
            return __('bot.not_found');
        }
        $extra = in_array($case->status->value, CaseStatus::open(), true) && $case->due_at ? __('bot.status_due', ['date' => $case->due_at->toDateString()]) : '';

        return __('bot.status', ['ref' => $case->reference, 'status' => $case->status->label(), 'extra' => $extra]);
    }

    private function rate(string $reference, string $phone, int $rating): string
    {
        $case = $this->findOwnCase($reference, $phone);
        if (! $case) {
            return __('bot.not_found');
        }
        $this->workflow->rate($case, $rating);

        return __('bot.rated');
    }

    /** A caller may only query cases registered from their own phone (no enumeration of others' cases). */
    private function findOwnCase(string $reference, string $phone): ?GrmCase
    {
        return GrmCase::query()->where('reference', Str::upper(trim($reference)))
            ->whereHas('complainant', fn ($q) => $q->where('phone_hash', PhoneHasher::hash($phone)))
            ->first();
    }

    private function session(CaseChannel $channel, string $phone): ChannelSession
    {
        $hash = PhoneHasher::hash($phone);
        $s = ChannelSession::query()->firstOrNew(['channel' => $channel->value, 'session_key' => $hash]);
        if (! $s->exists || $s->expires_at->isPast()) {
            $lang = $s->data['lang'] ?? 'en';
            $s->fill(['phone_hash' => $hash, 'phone' => PhoneHasher::normalize($phone), 'state' => 'new', 'data' => ['lang' => $lang]]);
        }
        $s->expires_at = now()->addMinutes(30);
        $s->save();

        return $s;
    }

    private function go(ChannelSession $s, string $state, string $reply, array $data = []): array
    {
        $s->state = $state;
        $s->data = array_merge($s->data ?? [], $data);
        $s->save();

        return $this->reply($reply);
    }

    private function end(ChannelSession $s): void
    {
        $s->state = 'new';
        $s->data = ['lang' => $s->data['lang'] ?? 'en'];
        $s->save();
    }

    private function reply(string $text, array $buttons = []): array
    {
        return ['reply' => $text, 'buttons' => $buttons];
    }
}
