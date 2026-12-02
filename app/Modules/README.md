# Modules

FunAsia.net is one Laravel app split into modules with strict boundaries (master plan, section 7).
Any module can be pulled out into its own service later without rewriting its callers.

Create one with:

```bash
php artisan make:module Listings
```

## Layout

| Folder | Holds | Visible to other modules? |
| --- | --- | --- |
| `Contracts/` | Interfaces other modules call (bound in the module's provider) | Yes |
| `Data/` | Plain DTOs passed across module lines | Yes |
| `Enums/` | Shared enums (statuses, types) | Yes |
| `Events/` | Domain events other modules listen to | Yes |
| `Support/` | Small pure helpers with no database access (e.g. `Geo\Support\Distance`) | Yes |
| `Models/` | Eloquent models; each module owns its own tables | No |
| `Actions/` | Single-purpose business logic classes | No |
| `Policies/` | Authorization | No |
| `Livewire/` | UI components | No |
| `Database/` | Migrations (auto-loaded), factories, seeders | No |
| `resources/views/` | Blade views, used as `view('listings::show')` | No |
| `routes/web.php` | Optional; auto-loaded with the `web` middleware | No |

## Rules

1. A module never uses another module's models, actions or tables. It asks through that module's `Contracts`, or reacts to its `Events`.
   `tests/Unit/Architecture/ModuleBoundariesTest.php` fails the build if this is broken.
2. Business logic lives in `Actions`; input is validated in Form Requests or Livewire forms and passed as `Data` objects; access is checked in `Policies`.
3. Foreign keys across modules are allowed at the database level (for integrity), but code reads the other side through a contract.
4. Model factories in a module are linked with Laravel's `#[UseFactory(...)]` attribute.
5. The user account (`App\Models\User`) stays in the core app because Fortify depends on it.
