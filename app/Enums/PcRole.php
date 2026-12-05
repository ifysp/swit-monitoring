<?php

namespace App\Enums;

// File: app/Enums/PcRole.php  (FILE BARU)

use Filament\Support\Contracts\HasLabel;

/** Peran PC di jaringan ViewPoint. */
enum PcRole: string implements HasLabel
{
    case Standalone = 'standalone';
    case ServerClient = 'server_client';
    case Server = 'server';
    case Client = 'client';

    public function getLabel(): string
    {
        return match ($this) {
            self::Standalone => 'Standalone',
            self::ServerClient => 'Server + Client',
            self::Server => 'Server',
            self::Client => 'Client',
        };
    }
}