<?php

namespace App\Enums;

enum SuratStatus: string
{
    case Dibooking = 'dibooking';
    case Terbit = 'terbit';
    case TidakTerpakai = 'tidak_terpakai';
    case Kedaluwarsa = 'kedaluwarsa';
    case Dibatalkan = 'dibatalkan';
}
