<?php

namespace App\Console\Commands;

use App\Services\DoseLogGenerator;
use Illuminate\Console\Command;

class GenerateDoseLogs extends Command
{
    protected $signature = 'doses:generate';

    protected $description = 'Create pending dose logs for today and tomorrow (box local time) for every enabled schedule';

    public function handle(DoseLogGenerator $generator): int
    {
        $created = $generator->generateAll();

        $this->info("Created {$created} pending dose log(s).");

        return self::SUCCESS;
    }
}
