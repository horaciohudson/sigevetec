<?php

namespace App\Console\Commands;

use App\Services\HomeDemoContentService;
use Illuminate\Console\Command;

class InstallHomeDemoCommand extends Command
{
    protected $signature = 'home:install-demo';

    protected $description = 'Install the editable Home demo content when no Home sections exist';

    public function handle(HomeDemoContentService $demo): int
    {
        $result = $demo->install();

        if (! $result['created']) {
            $this->components->warn('Home sections already exist. No demo content was created.');

            return self::SUCCESS;
        }

        $this->components->info("{$result['count']} Home demo sections created.");

        return self::SUCCESS;
    }
}
