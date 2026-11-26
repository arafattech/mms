<?php

namespace App\Console\Commands;

use App\Services\DoseSweeper;
use Illuminate\Console\Command;

class SweepDoseLogs extends Command
{
    protected $signature = 'doses:sweep';

    protected $description = 'Mark old pending or snoozed doses as missed (covers boxes that are offline)';

    public function handle(DoseSweeper $sweeper): int
    {
        $changed = $sweeper->sweep();

        $this->info("Marked {$changed} dose log(s) as missed.");

        return self::SUCCESS;
    }
}
