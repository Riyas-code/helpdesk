<?php

namespace App\Console\Commands;

use App\Models\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateIntakeKey extends Command
{
    protected $signature = 'helpdesk:intake-key {organization : Organization id}';

    protected $description = 'Generate (or rotate) the public intake key for an organization';

    public function handle(): int
    {
        $organization = Organization::find($this->argument('organization'));

        if (! $organization) {
            $this->error('Organization not found.');

            return self::FAILURE;
        }

        $key = 'hdk_'.Str::random(40);

        $organization->forceFill(['intake_key_hash' => hash('sha256', $key)])->save();

        $this->info("Intake key for {$organization->name} (shown once, store it safely):");
        $this->line($key);

        return self::SUCCESS;
    }
}