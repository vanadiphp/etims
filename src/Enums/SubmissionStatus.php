<?php

declare(strict_types=1);

namespace Vanadi\Etims\Enums;

enum SubmissionStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Signed = 'signed';
    case Failed = 'failed';
}
