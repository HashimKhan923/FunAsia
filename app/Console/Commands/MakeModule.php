<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class MakeModule extends Command
{
    protected $signature = 'make:module {name : The module name in StudlyCase, e.g. Listings}';

    protected $description = 'Create a new module in app/Modules with its folders and service provider';

    /**
     * Folders every module gets. Empty ones keep a .gitkeep.
     *
     * @var list<string>
     */
    public const FOLDERS = [
        'Actions',
        'Contracts',
        'Data',
        'Database/Factories',
        'Database/Migrations',
        'Database/Seeders',
        'Enums',
        'Events',
        'Livewire',
        'Models',
        'Policies',
        'resources/views',
    ];

    public function handle(Filesystem $files): int
    {
        $name = Str::studly($this->argument('name'));
        $path = app_path("Modules/{$name}");

        if ($files->isDirectory($path)) {
            $this->components->error("Module [{$name}] already exists.");

            return self::FAILURE;
        }

        foreach (self::FOLDERS as $folder) {
            $files->ensureDirectoryExists("{$path}/{$folder}");
            $files->put("{$path}/{$folder}/.gitkeep", '');
        }

        $provider = "App\\Modules\\{$name}\\{$name}ServiceProvider";

        $files->put("{$path}/{$name}ServiceProvider.php", <<<PHP
            <?php

            namespace App\\Modules\\{$name};

            use App\\Modules\\ModuleServiceProvider;

            class {$name}ServiceProvider extends ModuleServiceProvider
            {
                protected function bootModule(): void
                {
                    //
                }
            }

            PHP);

        ServiceProvider::addProviderToBootstrapFile($provider);

        $this->components->info("Module [{$name}] created and registered in bootstrap/providers.php.");

        return self::SUCCESS;
    }
}
