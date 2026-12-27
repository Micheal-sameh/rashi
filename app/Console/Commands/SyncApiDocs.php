<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncApiDocs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docs:sync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Regenerate the Swagger/OpenAPI JSON in resources/api-docs';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Written outside public/ and served by l5-swagger behind swagger.auth.
        return $this->call('l5-swagger:generate');
    }
}
