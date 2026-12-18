<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Live = 'live';
    case Successful = 'successful';
    case Failed = 'failed';
    case Suspended = 'suspended';
    case Deleted = 'deleted';
    case Canceled = 'canceled';
}
