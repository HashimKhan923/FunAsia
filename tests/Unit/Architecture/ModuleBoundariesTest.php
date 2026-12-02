<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Enforces the module rules from the master plan (section 7):
 * a module may depend on another module's public surface only
 * (Contracts, Data, Enums, Events), never its internals.
 */
class ModuleBoundariesTest extends TestCase
{
    /** Namespaces of another module that are off limits. */
    private const PRIVATE_PARTS = ['Models', 'Actions', 'Database', 'Livewire', 'Policies'];

    private function modulesPath(): string
    {
        return dirname(__DIR__, 3).'/app/Modules';
    }

    /**
     * @return list<string>
     */
    private function modules(): array
    {
        return array_values(array_map(
            'basename',
            array_filter(glob($this->modulesPath().'/*'), 'is_dir'),
        ));
    }

    #[Test]
    public function modules_do_not_reach_into_other_modules_internals(): void
    {
        $violations = [];

        foreach ($this->modules() as $module) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->modulesPath().'/'.$module, RecursiveDirectoryIterator::SKIP_DOTS),
            );

            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $code = file_get_contents($file->getPathname());

                preg_match_all('/App\\\\Modules\\\\(\w+)\\\\(\w+)/', $code, $matches, PREG_SET_ORDER);

                foreach ($matches as [$reference, $target, $part]) {
                    if ($target !== $module && in_array($part, self::PRIVATE_PARTS, true)) {
                        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($this->modulesPath()) + 1));
                        $violations[] = "{$relative} uses {$reference}";
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($violations)),
            "Modules may only use another module's Contracts, Data, Enums or Events.");
    }

    #[Test]
    public function every_module_has_a_registered_service_provider(): void
    {
        $providers = file_get_contents(dirname(__DIR__, 3).'/bootstrap/providers.php');

        foreach ($this->modules() as $module) {
            $this->assertFileExists("{$this->modulesPath()}/{$module}/{$module}ServiceProvider.php");
            $this->assertStringContainsString(
                "App\\Modules\\{$module}\\{$module}ServiceProvider",
                $providers,
                "Module [{$module}] is not registered in bootstrap/providers.php.",
            );
        }
    }
}
