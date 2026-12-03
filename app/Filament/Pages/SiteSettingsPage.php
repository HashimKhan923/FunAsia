<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SuperAdminOnly;
use App\Models\StaffActivity;
use App\Support\Settings\SiteSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Prices, free limits and offers, changed without a code change (super admins only).
 * Each field overrides a value in config/funasia.php; the hint shows the default.
 *
 * @property-read Schema $form
 */
class SiteSettingsPage extends Page
{
    use SuperAdminOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Prices and limits';

    protected static ?string $title = 'Prices and limits';

    protected static ?string $slug = 'site-settings';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Form field names cannot contain dots (they mean nesting), so config paths are encoded. */
    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function mount(): void
    {
        $values = [];
        foreach (SiteSettings::DEFINITIONS as $key => [, , $type]) {
            $value = config($key);
            $values[self::field($key)] = $type === 'money' ? round(((int) $value) / 100, 2) : $value;
        }
        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];
        foreach (SiteSettings::DEFINITIONS as $key => [$group, $label, $type, $help]) {
            $default = SiteSettings::default($key);
            $hint = match ($type) {
                'bool' => $default ? __('Default: on') : __('Default: off'),
                'money' => __('Default: :amount', ['amount' => number_format(((int) $default) / 100, 2)]),
                default => __('Default: :value', ['value' => $default]),
            };
            $field = match ($type) {
                'bool' => Toggle::make(self::field($key)),
                'money' => TextInput::make(self::field($key))->numeric()->minValue(0)->step(0.01)->prefix('$')->required(),
                default => TextInput::make(self::field($key))->integer()->minValue(0)->required(),
            };
            $sections[$group][] = $field->label(__($label))->hint($hint)->helperText(filled($help) ? $help : null); // the admin panel is English-only
        }

        return $schema
            ->components(array_map(
                fn (string $group, array $fields) => Section::make(__($group))->columns(2)->schema($fields),
                array_keys($sections),
                $sections,
            ))
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label(__('Save settings'))->submit('save')])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $values = [];
        foreach (SiteSettings::DEFINITIONS as $key => [, , $type]) {
            $raw = $state[self::field($key)] ?? null;
            $values[$key] = match ($type) {
                'bool' => (bool) $raw,
                'money' => (int) round(((float) $raw) * 100),
                default => (int) $raw,
            };
        }

        $changed = SiteSettings::save($values, (int) auth()->id());
        if ($changed !== []) {
            StaffActivity::record('settings', 'Changed site settings: '.implode(', ', array_map(fn ($k) => SiteSettings::DEFINITIONS[$k][1], $changed)), null, $changed);
        }

        Notification::make()->success()
            ->title($changed === [] ? __('Nothing changed') : trans_choice(':count setting saved|:count settings saved', count($changed)))
            ->send();
    }
}
