<?php

namespace App\Console\Commands;

use App\Actions\GenerateTranslation;
use Illuminate\Console\Command;

class CheckTranslation extends Command
{
    protected $signature = 'nexora:translation-check';

    protected $description = 'Check the private offline Arabic-to-English AI runtime without writing catalog records';

    public function handle(): int
    {
        try {
            $values = app(GenerateTranslation::class)(['sample' => 'قميص قطني مريح يناسب الاستخدام اليومي.']);
            $this->info($values['sample']);
            $this->line('Local CPU inference; no API key, no catalog changes.');

            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error('Local model is unavailable. Run node tools/local-translation/worker.mjs --prepare once, then retry.');

            return self::FAILURE;
        }
    }
}
