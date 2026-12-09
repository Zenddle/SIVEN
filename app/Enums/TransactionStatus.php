<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case Success = 'SUCCESS';
    case Failed = 'FAILED';
    case RolledBack = 'ROLLED_BACK';
}
