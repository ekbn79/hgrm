<?php

namespace App\Enums;

enum ActionType: string
{
    case Note = 'note';
    case Call = 'call';
    case Sms = 'sms';
    case Visit = 'visit';
    case Investigation = 'investigation';
    case Referral = 'referral';
    case Escalation = 'escalation';
    case Resolution = 'resolution';
    case Feedback = 'feedback';
    case StatusChange = 'status_change';
    case System = 'system';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** Actions an officer may record manually on a case. */
    public static function manual(): array
    {
        return [self::Note, self::Call, self::Sms, self::Visit, self::Investigation];
    }
}
