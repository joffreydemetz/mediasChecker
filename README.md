# jdz/mediaschecker

Check media usage on a website: inventory the files under the public folder (`media/`, `fonts/`, `assets/images/`, and `users/` or any other folder you add), then record every place they are referenced — database values and HTML content, templates, CSS and JS files. The result tells you which files are used, which ones are unused, and which references point to a missing file.

## Installation

```bash
composer require jdz/mediaschecker
```

## Requirements

- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use the 1.1 line (`^1.1`)
- ext-dom, ext-libxml
- symfony/finder 7.4 or 8

## Usage

Adapted from `examples/example_external_folders.php`:

```php
use JDZ\Medias\Medias;
use JDZ\Medias\MediasFolder;

$publicPath = '/var/www/site/public';

$medias = new Medias($publicPath);
$list = $medias->getMedialist();

// 1. Folders to scan (path relative to the public folder, type, extra data)
$folders = [];
$folders['media/'] = new MediasFolder('media/', 'media', ['width' => 1200, 'height' => 1200]);
foreach ($list->getMediaFolders($publicPath . '/', 'media/') as $path) {
    $folders[$path] ??= new MediasFolder($path, 'media');
}
$folders['fonts/'] = new MediasFolder('fonts/', 'fonts');
$folders['assets/images/'] = new MediasFolder('assets/images/', 'assets');

// 2. Files on disk — registered as physical
$list->loadFiles($medias->loadMediafiles($folders));

// 3. References
$list->parseLayoutFiles('/var/www/site/templates', ['tmpl']);
$list->parseCssFiles($publicPath . '/css');
$list->parseJsFiles($publicPath . '/js');
$list->parseDatabaseFieldValue('gallery/img1.jpg', 'article', 'image', 'media/');
$list->parseDatabaseContentValue($articleHtml, 'article', 'content');

// 4. Report
foreach ($list->all() as $file) {
    if ($file->physical && 0 === $file->occurences) {
        // unused file
    }
    if (!$file->physical) {
        // referenced, but not on disk
    }
}
```

## What is counted, and what is not

A file with 0 occurrences is only *probably* unused. Before you delete one, move it aside (jizy-framework's media cleaner moves them to `media/a-trier/`).

Counted:

- **HTML** (database content and templates, read as UTF-8): `<img src>` and `<a href>`; in database content, only those under the media root folder.
- **CSS**: `url()`, quoted or bare, either `../` from the stylesheet (`../images/` → `assets/images/`, `../../fonts/` → `fonts/`) or absolute from the public folder (`/assets/images/`, `/fonts/`).
- **JS**: `assets/images/…` strings, in double, single or back quotes.
- **Database values** holding one path, through `parseDatabaseFieldValue()`.
- File extensions match whatever their case (`PHOTO.JPG`), and non-ASCII names (`été.jpg`) match their file.

Not counted: `srcset`, inline `style="background: url(…)"`, CSS `url()` outside the paths above, JS paths that do not start with `assets/images/` or are built at run time, and anything that is not one of the parsed sources (PHP code, JSON, e-mails).

## API

Namespace `JDZ\Medias\`.

| Class | Description |
|-------|-------------|
| `Medias` | Entry point: `new Medias(string $publicPath, string $mediaRootFolder = 'media')`, `getMedialist()`, `loadMediaFolders(array $configFolders = [])` (default folder set: `media/` and its subfolders, `fonts/`, `assets/images/` and its subfolders), `loadMediafiles(array $folders)`. `$mediaRootFolder` is the folder of the media under the public folder: the parsers look for the references under it. |
| `MediasList` | The registry (`new MediasList(string $mediaRootFolder = 'media')`), keyed by the file's path from the public folder (`media/gallery/a.jpg`): `loadFiles()`, `parseLayoutFiles()`, `parseCssFiles()`, `parseJsFiles()`, `parseDatabaseFieldValue()`, `parseDatabaseContentValue()`, `add()`, `has()`, `get()`, `all()`, `getMediaFolders()`, `files()`. Files and folders whose name starts with `_` are skipped. |
| `MediasFile` | One file: `folder`, `name`, `type`, `physical`, `occurences`, and the `db` / `tmpl` / `css` / `js` reference lists, all read only; `getOccurences(string $rootPath)`. Written by `isPhysical(bool)`, `moveTo(string $folder, ?string $name = null)`, `setIgnore(bool)` and `addReference()`. |
| `MediasFolder` | One folder to scan: `path`, `type` and free-form extra data (`all()`, `set()`, `sets()`). |
| `ExtraData` | Key/value bag behind `MediasFolder`. |

`getMediaFolders(string $basePath, string $path)` concatenates both as-is: give the base path a trailing slash (the same goes for the `Medias` public path when you use `loadMediaFolders()`).

The parsers take an optional callback (`?callable $cb`) that receives each parsed reference (with the source `filename`) and returns it, so a site can rewrite paths before they are registered.

## Changelog

[CHANGELOG.md](CHANGELOG.md). How to move from 1.x to 2.0.0: [UPGRADE.md](UPGRADE.md).

## Testing

```bash
vendor/bin/phpunit
```

## License

MIT — see the LICENSE file.
