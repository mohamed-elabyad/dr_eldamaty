<?php

namespace App\Enums;

enum OtpTypeEnum: string
{
    case VERIFY_EMAIL = 'verify_email';

    case RESET_PASSWORD = 'reset_password';
}
