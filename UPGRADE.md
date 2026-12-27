# Upgrade guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6, with Symfony 7.4 or 8. What the parsers count does not change. On
PHP 8.2 to 8.4, stay on the 1.1 line (`^1.1`): it still gets fixes.

### `MediasFile` is read only

Writing a property from outside is an `Error`. If you move or delete files, look for these before you update: the
error would come after the file was moved.

| 1.x | 2.0.0 |
|---|---|
| `$file->physical = false;` | `$file->isPhysical(false);` |
| `$file->folder = 'media/a/'; $file->name = 'b.jpg';` | `$file->moveTo('media/a/', 'b.jpg');` |
| `$file->folder = 'media/a/';` | `$file->moveTo('media/a/');` |
| `$file->ignore = true;` | `$file->setIgnore();` |
| `$file->db[] = (object) [...]; $file->occurences++;` | `$file->addReference('db', 'page.content', 'media.content-image');` |

### The media root folder

```php
// 1.x: for every instance
Medias::$mediaRootFolder = 'files';
$medias = new Medias($publicPath);
// 2.0.0
$medias = new Medias($publicPath, 'files');
```

### Return types

- `MediasList::get()` gives `null` for an unknown path. It gave `false`: a `false === $list->get(...)` test is
  never true any more.
- `loadFiles()`, `parseDatabaseContentValue()`, `parseLayoutFiles()`, `parseCssFiles()` and `parseJsFiles()`
  declare `: void`; `MediasFile::isPhysical()`, `MediasFolder::set()` and `sets()` `: static`. An override must
  declare the same.

### Also in 2.0.0

- `declare(strict_types=1)` in every file: a value that is not a string given to `MediasFolder::set('path', …)`
  or `set('type', …)` is a `TypeError`. How your code calls the rest does not change.
- PHPUnit 13 for the package's own tests.
