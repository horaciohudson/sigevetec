<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'host',
    'port',
    'username',
    'password',
    'from_address',
    'from_name',
    'enabled',
    'authentication_enabled',
    'starttls',
    'ssl',
])]
class MailSetting extends Model
{
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'enabled' => 'boolean',
            'authentication_enabled' => 'boolean',
            'starttls' => 'boolean',
            'ssl' => 'boolean',
        ];
    }
}
