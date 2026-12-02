<?php

namespace App\Console\Commands;

use App\Support\Locale;
use Illuminate\Console\Command;
use Symfony\Component\Finder\Finder;

/**
 * Lists interface strings that a language has no translation for yet, so a translator
 * can fill lang/{code}.json. `--export=dir` writes one {code}.missing.json per language.
 */
class LangMissing extends Command
{
    protected $signature = 'lang:missing {locale? : One language code, e.g. ur} {--export= : Folder to write {code}.missing.json files to}';

    protected $description = 'Show which interface strings still need translating, per language';

    public function handle(): int
    {
        $strings = $this->strings();
        $locales = array_diff(array_keys(Locale::all()), ['en']);
        if ($only = $this->argument('locale')) {
            $locales = in_array($only, $locales, true) ? [$only] : [];
        }

        $rows = [];
        foreach ($locales as $code) {
            $path = lang_path("{$code}.json");
            $translated = is_file($path) ? (array) json_decode((string) file_get_contents($path), true) : [];
            $missing = array_values(array_filter($strings, fn (string $s) => ! isset($translated[$s]) || $translated[$s] === ''));
            $rows[] = [$code, Locale::all()[$code]['name'], count($strings) - count($missing), count($missing)];

            if ($dir = $this->option('export')) {
                @mkdir($dir, 0775, true);
                file_put_contents("{$dir}/{$code}.missing.json", json_encode(array_fill_keys($missing, ''), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        $this->table(['Code', 'Language', 'Translated', 'Missing'], $rows);
        $this->line(count($strings).' strings in the public site.');

        return self::SUCCESS;
    }

    /** @return list<string> Every __('...') / trans_choice('...') string in the public site. */
    private function strings(): array
    {
        $found = [];
        $files = Finder::create()->files()->name('*.php')
            ->in([app_path('Modules'), resource_path('views/layouts'), resource_path('views/components'), resource_path('views/partials')])
            ->notPath('Filament');

        foreach ($files as $file) {
            preg_match_all('/(?:__|trans_choice)\(\s*([\'"])((?:\\\\.|(?!\1).)*)\1/s', $file->getContents(), $matches);
            foreach ($matches[2] as $raw) {
                $found[stripcslashes($raw)] = true;
            }
        }

        $strings = array_keys($found);
        sort($strings);

        return $strings;
    }
}
