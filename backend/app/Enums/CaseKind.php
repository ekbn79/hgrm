<?php

namespace App\Enums;

enum CaseKind: string
{
    case Claim = 'claim';
    case Grievance = 'grievance';
    case Suggestion = 'suggestion';
    case Query = 'query';
    case Compliment = 'compliment';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
