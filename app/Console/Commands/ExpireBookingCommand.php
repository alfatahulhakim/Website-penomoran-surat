<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Services\NomorSuratService;

#[Signature('surat:expire-booking')]
#[Description('Kedaluwarsakan nomor booking yang telah melewati tenggat')]
class ExpireBookingCommand extends Command
{
    public function handle(NomorSuratService $service): int
    {
        $count = $service->expireBookings();
        $this->info("{$count} booking kedaluwarsa diperbarui.");

        return self::SUCCESS;
    }
}
