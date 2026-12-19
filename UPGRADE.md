# Upgrade guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. What the parsers count does not change.

### Changed

| 1.x | 2.0.0 |
|---|---|
| `MediasList::get()` returns `MediasFile\|false` | returns `?MediasFile`: test for `null` |
| `loadFiles()`, `parseDatabaseContentValue()`, `parseLayoutFiles()`, `parseCssFiles()`, `parseJsFiles()`, `MediasFile::isPhysical()`, `MediasFolder::sets()` / `set()` have no return type | `void`, or `static` for the fluent ones: code that used a return value from the `void` ones gets `null` today already |
| the static `Medias::$mediaRootFolder` configures every instance | a constructor option of `Medias` (default `media`) |
| `MediasFile`'s state is public and writable (`occurences`, `physical`, `folder`…) | still readable; writes go through methods (jizy-framework's cleaner sets `physical` and `folder`) |

### Also in 2.0.0

- `declare(strict_types=1)` in every file, full parameter and return types: a non-string value
  given to `MediasFolder::set('path' | 'type', …)` throws a `\TypeError`.
- PHPUnit 13 for the package's own tests.

The exact method names for `MediasFile`'s writes are settled with the release.