# Settings

Plugin settings are stored through `SettingsManager`. Use logical, plugin-owned group and key names; the storage implementation and prefix are internal details.

## Core Defaults and Scope

All core default settings are defined in `src/Includes/Core/Defaults.php` and processed by `Defaults::install_default_settings()`. `SettingsManager::install()` delegates core default processing there and separately installs registered extension defaults. There is no separate `CoreSettings` class.

Default processing fills missing values without overwriting configured values, setup state or extension-owned values. Core key writes resolve their owning group from Defaults without requiring the settings administration page to run first. Explicit extension key registrations retain their registered group.

The core settings pages configure global ProjectPress behaviour and global project policy/defaults. Individual project settings and personal preferences belong to their separate project/user settings, not these global groups.

The existing `root_slug` and `permalink` defaults remain because post-type and permalink consumers still use them. The canonical root is `projectpress`; configured roots are preserved. Unused wiki-layout defaults are no longer installed, but previously stored values are not destructively removed.

Use `Settings::get_group()` when a key is shared between groups, such as Notifications and Activity `enabled`; flat key lookup does not identify an owning group unambiguously.

## Reading and Writing Values

Use the `Settings` facade rather than querying the database directly:

```php
use ProjectPress\Includes\Settings\Settings;

$name = Settings::get_string('name', 'ProjectPress');
$mode = Settings::get_key('mode', 'default');
$enabled = Settings::get_bool('enabled', true);

Settings::set('enabled', false);
Settings::delete('enabled');
```

Typed readers include `get()`, `get_string()`, `get_key()`, `get_slug()`, `get_int()`, and `get_bool()`. Group methods include `get_group()`, `set_group()`, and `get_all()`. `has()` checks whether a key exists.

## Registering Settings

Use `Settings::register_group()` or `Settings::register_key()` for settings and defaults:

```php
final class SettingsProvider {
    public function register(): void {
        Settings::register_group('my_extension', [
            'enabled' => true,
            'mode' => 'safe',
            'api_url' => '',
        ]);
    }
}
```

Register groups before installation or before values are read. The plugin system calls `SettingsProviderInterface::register_settings()` before `init()` for active extensions.

## Settings Pages

An extension can implement `SettingsPageProviderInterface` to provide generated field metadata. Supported field types and layouts must match the current renderer. Dynamic options, conditional rules, validation, and persistence belong to the provider.

```php
public function get_settings_page(): array {
    return [
        'slug' => 'my-extension',
        'label' => __( 'My Extension', 'my-extension' ),
        'title' => __( 'My Extension settings', 'my-extension' ),
        'fields' => [
            [
                'key' => 'enabled',
                'label' => __( 'Enabled', 'my-extension' ),
                'type' => 'checkbox',
                'default' => true,
            ],
        ],
    ];
}
```

Normalize and validate every submitted value with `SanitizationHelper` or a provider-specific sanitizer. Escape values when rendering HTML.

## Persistence and Migration

`SettingsManager::install()` installs or updates the settings store and merges registered defaults with stored values. `set_group()` persists a logical group through the manager. Preserve released keys or provide an explicit migration when changing them.

Do not store secrets unless the feature has an explicit encryption strategy. Sensitive credentials should use the project encryption conventions rather than plain serialized values.

## Checklist

1. Register the group and defaults.
2. Register the provider through the host plugin lifecycle.
3. Read values through typed `Settings` methods.
4. Sanitize and validate submitted values.
5. Persist through `set()` or `set_group()` as appropriate.
6. Escape values at output time.




