<?php

namespace App\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use LogicException;
use ReflectionClass;

/**
 * Base provider for every module in app/Modules/{Name}.
 *
 * It wires up the module's own migrations, routes and views by convention,
 * so a module is self-contained and can be extracted later.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /**
     * The module's folder name, e.g. "Listings".
     */
    public function moduleName(): string
    {
        return Str::beforeLast(class_basename(static::class), 'ServiceProvider');
    }

    /**
     * Absolute path inside the module folder.
     */
    public function modulePath(string $path = ''): string
    {
        $file = (new ReflectionClass(static::class))->getFileName();

        if ($file === false) {
            throw new LogicException('Cannot locate the file of module provider ['.static::class.'].');
        }

        $dir = dirname($file);

        return $path === '' ? $dir : $dir.DIRECTORY_SEPARATOR.$path;
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom($this->modulePath('Database/Migrations'));

        if (is_dir($views = $this->modulePath('resources/views'))) {
            // Views resolve as e.g. view('listings::show').
            $this->loadViewsFrom($views, Str::kebab($this->moduleName()));
        }

        if (is_file($routes = $this->modulePath('routes/web.php')) && ! $this->app->routesAreCached()) {
            Route::middleware('web')->group($routes);
        }

        $this->bootModule();
    }

    /**
     * Module-specific boot logic (policies, event listeners, etc.).
     */
    protected function bootModule(): void
    {
        //
    }
}
