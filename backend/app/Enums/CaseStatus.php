<?php

namespace App\Enums;

enum CaseStatus: string
{
    case Registered = 'registered';
    case Classified = 'classified';
    case Referred = 'referred';
    case UnderInvestigation = 'under_investigation';
    case Resolved = 'resolved';
    case FeedbackGiven = 'feedback_given';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Registered',
            self::Classified => 'Classified',
            self::Referred => 'Referred',
            self::UnderInvestigation => 'Under investigation',
            self::Resolved => 'Resolved',
            self::FeedbackGiven => 'Feedback given',
            self::Closed => 'Closed',
        };
    }

    /** Statuses that count as "open" on dashboards (feedback-given cases are subtracted: TOR m). */
    public static function open(): array
    {
        return [self::Registered->value, self::Classified->value, self::Referred->value, self::UnderInvestigation->value, self::Resolved->value];
    }

    /** Allowed transitions: the workflow is the only way to change status (NFFRQ007). */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Registered => [self::Classified, self::Referred, self::Resolved, self::Closed],
            self::Classified => [self::Referred, self::UnderInvestigation, self::Resolved, self::Closed],
            self::Referred => [self::UnderInvestigation, self::Resolved, self::Referred],
            self::UnderInvestigation => [self::Resolved, self::Referred],
            self::Resolved => [self::FeedbackGiven, self::UnderInvestigation, self::Closed],
            self::FeedbackGiven => [self::Closed, self::UnderInvestigation],
            self::Closed => [self::UnderInvestigation], // re-open / appeal
        }, true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Registered => 'sky',
            self::Classified => 'indigo',
            self::Referred => 'violet',
            self::UnderInvestigation => 'amber',
            self::Resolved => 'emerald',
            self::FeedbackGiven => 'teal',
            self::Closed => 'slate',
        };
    }
}
