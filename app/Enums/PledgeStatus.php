<?php

namespace App\Enums;

enum PledgeStatus: string
{
    case Arrived = 'arrived';
    case ArrivedLate = 'arrived_late';
    case Failed = 'failed';
    case InProgress = 'in_progress';
    case InProgressLate = 'in_progress_late';

    public function label(): string
    {
        return match ($this) {
            self::Arrived => 'Arrived',
            self::ArrivedLate => 'Arrived Late',
            self::Failed => 'Failed',
            self::InProgress => 'In Progress',
            self::InProgressLate => 'In Progress, but Late',
        };
    }
}
