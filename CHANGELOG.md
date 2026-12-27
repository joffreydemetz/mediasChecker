# Changelog

## 2.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6, with Symfony 7.4 and 8. The same references are counted. The 1.1 line
stays open for fixes on PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

### Changed

- The media root folder is an argument of `Medias` and `MediasList`. The static `Medias::$mediaRootFolder`
  applied to every instance.
- The properties of `MediasFile` are read only. `moveTo()`, `setIgnore()` and `addReference()` join
  `isPhysical()` to write them.
- `MediasList::get()` returns `?MediasFile`: `null`, not `false`, for an unknown path.
- Every method declares its return type. Symfony 8 is accepted.
- `declare(strict_types=1)` in every file.

### Fixed

- A media root folder other than `media` works: its references were not recognised, so every file under it
  looked unused.
- A file referenced before `loadFiles()` lists it is marked as on disk. It stayed "missing".

### Tests

- PHPUnit 13.

## 1.1.0

PHP 8.2 to 8.6: tested on each, no deprecation (`failOnDeprecation` on).

References the parsers missed. A missed reference leaves a used file at 0 occurrences, and
jizy-framework's media cleaner acts on that count:

- **Fix**: HTML is read as UTF-8. libxml read it as ISO-8859-1, so `<img src="media/été.jpg">`
  became `media/Ã©tÃ©.jpg` and the real file kept 0 occurrences (database content and templates).
- **Fix**: JS paths end at any quote, a back quote, a space or a parenthesis. They ended at a
  double quote only, so single-quoted and template-literal paths were never counted.
- **Fix**: CSS `url()` is read whether quoted or bare. A bare `url(../images/a.png)` ran on to the
  next `url()` of the file, so in a minified stylesheet both images went uncounted. Absolute
  `url(/assets/images/…)` and `url(/fonts/…)` are counted too.
- **Fix**: extensions match whatever their case: `PHOTO.JPG` is listed and its references counted.
- **Fix**: the registry is keyed by the plain path. Keys used to turn `.` into `_`, so
  `media/a.b/x.jpg` and `media/a_b/x.jpg` were one entry. `all()` and `Medias::loadMediafiles()`
  are keyed the same way; `has()` / `get()` take the plain path, as before.
- **Fix**: parsing HTML puts the libxml error setting back as it found it and clears its errors (they
  piled up across every row, and the setting leaked into the caller).
- **Fix**: `MediasFile::$root` defaults to `false` (reading it threw an `\Error`).
- `ext-dom` and `ext-libxml` are required in `composer.json` (they always were in practice).
- Docs: docblocks on every class and public method; the README says what is counted and what is
  not, and no longer claims `users/` is in the default folder set; the example runs on the test
  fixtures.

## Earlier

1.0.0 to 1.0.9: see the git tags.