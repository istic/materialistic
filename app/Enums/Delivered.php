<?php

namespace App\Enums;

enum Delivered: string
{
    case No = 'No';
    case Partially = 'Partially';
    case Yes = 'Yes';
    case Failed = 'Failed';
}
