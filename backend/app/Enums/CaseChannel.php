<?php

namespace App\Enums;

enum CaseChannel: string
{
    case CallCentre = 'call_centre';
    case Sms = 'sms';
    case Ussd = 'ussd';
    case WhatsApp = 'whatsapp';
    case Web = 'web';
    case Mobile = 'mobile';
    case WalkIn = 'walk_in';
    case Email = 'email';
    case Api = 'api';

    public function label(): string
    {
        return match ($this) {
            self::CallCentre => 'Call centre (toll-free)',
            self::Sms => 'SMS',
            self::Ussd => 'USSD',
            self::WhatsApp => 'WhatsApp',
            self::Web => 'Web portal',
            self::Mobile => 'Mobile app',
            self::WalkIn => 'Walk-in / community',
            self::Email => 'Email',
            self::Api => 'Programme MIS (API)',
        };
    }
}
