<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Medias;

use JDZ\Medias\MediasFile;
use Symfony\Component\Finder\Finder;

/**
 * The registry: every file found on disk or referenced somewhere, keyed by its
 * path from the public folder ("media/gallery/a.jpg"), with where it is used.
 *
 * A file the parsers miss shows 0 occurrences and looks unused: see the README
 * (What is not counted) before acting on that.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MediasList
{
    public const IMAGES_REGEX = 'jpe?g|gif|png|bmp|svg|webp';
    public const DOCUMENTS_REGEX = 'pdf|docx?|xlsx?|pptx?|odt|ods|odp';
    public const FONTS_REGEX = 'eot|svg|ttf|woff2?';

    private array $files = [];

    /**
     * Registers files found on disk (physical), as Medias::loadMediafiles() lists them.
     *
     * @param object[] $files each with folder, name and type
     */
    public function loadFiles(array $files)
    {
        foreach ($files as $file) {
            $this->add(new MediasFile($file->folder, $file->name, $file->type), true);
        }
    }

    /**
     * Counts a database value that holds one file path, relative to $basePath
     * ("gallery/a.jpg" with "media/").
     */
    public function parseDatabaseFieldValue(string $value, string $tableName, string $columnName, string $basePath): void
    {
        if (false === ($data = $this->splitFilenameParts($basePath . $value))) {
            return;
        }

        if (false === $this->has($data->folder . $data->file)) {
            $this->add(new MediasFile($data->folder, $data->file, $data->type), false);
        }

        $this->addPresenceInDatabase($data->folder . $data->file, $tableName, $columnName, $data->type . '.mediafile', $data->asset);
    }

    /**
     * Counts the <img src> and <a href> under the media root folder in a database
     * HTML value (read as UTF-8).
     */
    public function parseDatabaseContentValue(string $value, string $tableName, string $columnName)
    {
        $root = $this->loadHtml($value);

        $images = $root->getElementsByTagName('img');
        if ($images->length) {
            foreach ($images as $img) {
                if (false === strpos($img->getAttribute('src'), Medias::$mediaRootFolder . '/')) {
                    continue;
                }

                if (false === ($data = $this->parseDomAsset($img->getAttribute('src')))) {
                    continue;
                }

                $this->addPresenceInDatabase($data->folder . $data->file, $tableName, $columnName, $data->type . '.content-image');
            }
        }

        $as = $root->getElementsByTagName('a');
        if ($as->length) {
            foreach ($as as $a) {
                if (false === strpos($a->getAttribute('href'), Medias::$mediaRootFolder . '/')) {
                    continue;
                }

                if (false === ($data = $this->parseDomAsset($a->getAttribute('href')))) {
                    continue;
                }

                $this->addPresenceInDatabase($data->folder . $data->file, $tableName, $columnName, $data->type . '.content-link');
            }
        }
    }

    /**
     * Counts the <img src> and <a href> of the template files under $filesPath
     * (read as UTF-8).
     *
     * @param string[]      $fileExts extensions, matched whatever their case
     * @param callable|null $cb       receives each reference (with its source
     *                               "filename") and returns it, to rewrite paths
     */
    public function parseLayoutFiles(string $filesPath, array $fileExts = ['tmpl'], ?callable $cb = null)
    {
        $files = $this->files($filesPath, $fileExts, null, true);

        foreach ($files as $file) {
            $file = $this->normalizePath($file);

            if (!@file_exists($file) || false === ($content = \file_get_contents($file))) {
                continue;
            }

            if ('' === $content) {
                continue;
            }

            if (false === strpos($content, '<img ') && false === strpos($content, '<a ')) {
                continue;
            }

            $file = str_replace($filesPath, "", $file);

            $root = $this->loadHtml($content);

            $images = $root->getElementsByTagName('img');
            if ($images->length) {
                foreach ($images as $img) {
                    if (false === ($data = $this->parseDomAsset($img->getAttribute('src'), $cb, $file))) {
                        continue;
                    }
                    $this->addPresenceInTemplate($data->folder . $data->file, $file, $data->type . '.template-asset', $data->asset);
                }
            }

            $as = $root->getElementsByTagName('a');
            if ($as->length) {
                foreach ($as as $a) {
                    if (false === ($data = $this->parseDomAsset($a->getAttribute('href'), $cb, $file))) {
                        continue;
                    }
                    $this->addPresenceInTemplate($data->folder . $data->file, $file, $data->type . '.template-link', $data->asset);
                }
            }
        }
    }

    /**
     * Counts the url() of the stylesheets under $filesPath: quoted or bare, "../"
     * from the stylesheet (../images/ → assets/images/, ../../fonts/ → fonts/) or
     * absolute from the public folder (/assets/images/, /fonts/).
     *
     * @param string[]      $fileExts extensions, matched whatever their case
     * @param callable|null $cb       as for parseLayoutFiles()
     */
    public function parseCssFiles(string $filesPath, array $fileExts = ['css'], ?callable $cb = null)
    {
        $files = $this->files($filesPath, $fileExts, null, true);

        $fonts = [];
        $images = [];
        foreach ($files as $file) {
            $file = $this->normalizePath($file);

            if (!@file_exists($file) || false === ($content = \file_get_contents($file))) {
                continue;
            }

            if ('' === $content) {
                continue;
            }

            $file = str_replace($filesPath, "", $file);

            // Every url(): quoted (the path may hold spaces and parentheses) or bare
            // (it ends at the first ")" or space; a bare one used to run on to the
            // next url() of the file, so both images went uncounted).
            preg_match_all("/url\(\s*(?:\"([^\"]*)\"|'([^']*)'|([^'\"\)\s]*))\s*\)/", $content, $m);

            foreach (array_keys($m[0]) as $i) {
                $url = $m[1][$i] . $m[2][$i] . $m[3][$i];

                // ../ from the stylesheet, or absolute from the public folder
                if (!preg_match("/^((?:\.\.\/)+|\/)(?:assets\/)?(images|fonts)\//", $url, $t)) {
                    continue;
                }

                if ('fonts' === $t[2]) {
                    $value = str_replace('../../fonts/', 'fonts/', $url);

                    if (false !== ($data = $this->parseDomAsset($value, $cb, $file))) {
                        $this->addPresenceInCss($data->folder . $data->file, $file, $data->type . '.css-font', $data->asset);
                    }

                    continue;
                }

                $value = str_replace('../images/', 'assets/images/', $url);

                if (false !== ($data = $this->parseDomAsset($value, $cb, $file))) {
                    $this->addPresenceInCss($data->folder . $data->file, $file, $data->type . '.css-image', $data->asset);
                }
            }
        }
    }

    /**
     * Counts the "assets/images/…" paths of the scripts under $filesPath, in any
     * kind of quotes.
     *
     * @param string[]      $fileExts extensions, matched whatever their case
     * @param callable|null $cb       as for parseLayoutFiles()
     */
    public function parseJsFiles(string $filesPath, array $fileExts = ['js'], ?callable $cb = null)
    {
        $files = $this->files($filesPath, $fileExts, null, true);

        foreach ($files as $file) {
            $file = $this->normalizePath($file);

            if (!@file_exists($file) || false === ($content = \file_get_contents($file))) {
                continue;
            }

            if ('' === $content) {
                continue;
            }

            $file = str_replace($filesPath, "", $file);

            // the path ends at a quote of any kind, a space or a parenthesis (it used
            // to end at a double quote only: single-quoted paths were never counted)
            preg_match_all("/(assets\/images\/[^\"'`\s\)]+)/", $content, $m);

            if (count($m[0]) > 0) {
                for ($i = 0, $n = count($m[0]); $i < $n; $i++) {
                    $value = $m[1][$i];

                    if (false !== ($data = $this->parseDomAsset($value, $cb, $file))) {
                        $this->addPresenceInJs($data->folder . $data->file, $file, $data->type . '.js-image', $data->asset);
                    }
                }
            }
        }
    }

    /**
     * Registers a file unless its path is already there; $exists marks it physical.
     */
    public function add(MediasFile $item, bool $exists = false): void
    {
        $path = $item->folder . $item->name;

        if (!isset($this->files[$path])) {
            $this->files[$path] = $item;
        }

        if (true === $exists) {
            $item->isPhysical();
        }
    }

    /**
     * @param string $path from the public folder, as the file's folder . name
     */
    public function has(string $path): bool
    {
        return isset($this->files[$path]);
    }

    /**
     * @param string $path from the public folder, as the file's folder . name
     *
     * @return MediasFile|false
     */
    public function get(string $path): object|false
    {
        if (true === $this->has($path)) {
            return $this->files[$path];
        }

        return false;
    }

    /**
     * @return array<string, MediasFile> keyed by path
     */
    public function all(): array
    {
        return $this->files;
    }

    /**
     * Every folder under $basePath . $path, recursively, as paths relative to
     * $basePath (give $basePath its trailing slash). Folders starting with "_" are
     * skipped.
     *
     * @return string[]
     */
    public function getMediaFolders(string $basePath, string $path, array $arbo = []): array
    {
        foreach ($this->folders($basePath . $path) as $folder) {
            $arbo[] = $path . $folder . '/';
            $arbo = $this->getMediaFolders($basePath, $path . $folder . '/', $arbo);
        }
        return $arbo;
    }

    /**
     * The files of a folder: names, or absolute paths. Names starting with "_",
     * .DS_Store, Thumbs.db and __MACOSX are skipped.
     *
     * @param string[]    $extensions keep only these, whatever their case (all if empty)
     * @param string|null $depth      a Finder depth ("==0": this folder only; null: all)
     *
     * @return string[]
     */
    public function files(string $dir, array $extensions = [], ?string $depth = '==0', bool $absolutePath = false): array
    {
        $finder = Finder::create()
          ->files()
          ->ignoreUnreadableDirs()
          ->notName(['.DS_Store', 'Thumbs.db'])
          ->notPath(['__MACOSX']);

        if ($depth) {
            $finder->depth($depth);
        }

        $finder->filter(function (\SplFileInfo $file) {
            if ('_' === substr($file->getFilename(), 0, 1)) {
                return false;
            }
        });

        if ($extensions) {
            $finder->name('/\.(' . implode('|', $extensions) . ')$/i');
        }

        $files = [];

        if (\is_dir($dir)) {
            $finder->in($dir);

            if ($finder->hasResults()) {
                foreach ($finder as $file) {
                    if (true === $absolutePath) {
                        $files[] = $file->getPathname();
                    } else {
                        $files[] = $file->getFilename();
                    }
                }
            }
        }

        return $files;
    }

    private function addPresenceInDatabase(string $path, string $table, string $column, string $type, bool $asset = false): void
    {
        if (false === ($item = $this->get($path))) {
            throw new \Exception('MediasFile ' . $path . ' is not set');
        }

        $item->db[] = (object) [
            'path' => $table . '.' . $column,
            'type' => $type,
            'asset' => $asset,
        ];
        $item->occurences++;
    }

    private function addPresenceInTemplate(string $path, string $filepath, string $type, bool $asset = true): void
    {
        if (false === ($item = $this->get($path))) {
            throw new \Exception('MediasFile ' . $path . ' is not set');
        }

        $item->tmpl[] = (object) [
            'path' => $filepath,
            'type' => $type,
            'asset' => $asset,
        ];
        $item->occurences++;
    }

    private function addPresenceInCss(string $path, string $filepath, string $type, bool $asset = true): void
    {
        if (false === ($item = $this->get($path))) {
            throw new \Exception('MediasFile ' . $path . ' is not set');
        }

        $item->css[] = (object) [
            'path' => $filepath,
            'type' => $type,
            'asset' => $asset,
        ];
        $item->occurences++;
    }

    private function addPresenceInJs(string $path, string $filepath, string $type, bool $asset = true): void
    {
        if (false === ($item = $this->get($path))) {
            throw new \Exception('MediasFile ' . $path . ' is not set');
        }

        $item->js[] = (object) [
            'path' => $filepath,
            'type' => $type,
            'asset' => $asset,
        ];
        $item->occurences++;
    }

    private function loadHtml(string $html): \DOMDocument
    {
        $internalErrors = \libxml_use_internal_errors(true);
        $root = new \DOMDocument('1.0', 'utf-8');
        $root->preserveWhiteSpace = false;
        // Without the declaration libxml reads the HTML as ISO-8859-1: "été.jpg"
        // came out as "Ã©tÃ©.jpg", never matched the file, and the file looked unused.
        $root->loadHtml('<?xml encoding="utf-8"?><html>' . $html . '</html>', \LIBXML_HTML_NOIMPLIED | \LIBXML_HTML_NODEFDTD);
        \libxml_clear_errors();
        \libxml_use_internal_errors($internalErrors);
        return $root;
    }

    private function parseDomAsset(string $value, ?callable $cb = null, string $tmpl = ''): \stdClass|false
    {
        if (false === ($data = $this->splitFilenameParts($value))) {
            return false;
        }

        if (null !== $cb) {
            $data = $cb((object) array_merge((array) $data, ['filename' => $tmpl]));
            $value = $data->folder . $data->file;
        }

        if (false === $this->has($value)) {
            $this->add(new MediasFile($data->folder, $data->file, $data->type), false);
        }

        return $data;
    }

    private function splitFilenameParts(string $file, bool $onlyImages = false): \stdClass|false
    {
        $type = 'media';
        $folder = '';
        $root = false;
        $asset = false;
        $up = false;

        // that's for a jizy asset
        // my homemade js platform
        if (preg_match("/\{\{ jizyAsset\(\'([^\']+)\'\) \}\}/", $file, $m)) {
            $asset = true;
            $file = $m[1];
        }
        if (preg_match("/\{\{ jizyImg\(\'([^\']+)\'\) \}\}/", $file, $m)) {
            $asset = true;
            $file = $m[1];
        }

        // ignore external paths
        if (preg_match("/^https?:\\//", $file)) {
            return false;
        }

        // for css files
        // access to global assets from folder domain
        if (preg_match("/^\.\.\/(.+)$/", $file, $m)) {
            $up = true;
            $file = $m[1];
        }

        $file = ltrim($file, '/');
        // now starts with :
        //   - media/
        //   - fonts/
        //   - assets/
        //   - users/
        //   - vendor/

        // ignore the vendor folder
        if (preg_match("/^vendor\/.+/", $file)) {
            return false;
        }

        // not an image
        if (true === $onlyImages && !preg_match("/^.+\.(" . self::IMAGES_REGEX . ")$/i", $file)) {
            return false;
        }

        // not a file
        if (!preg_match("/^.+\.((" . self::IMAGES_REGEX . ")|(" . self::DOCUMENTS_REGEX . ")|(" . self::FONTS_REGEX . "))$/i", $file)) {
            return false;
        }

        if (preg_match("/^fonts\/(.+)$/", $file, $m)) {
            $type = 'fonts';
            $folder = '';
            $file = $m[1];
        } elseif (preg_match("/^assets\/(.+)\/([^\/]+)$/", $file, $m)) {
            $type = 'assets';
            $folder = $m[1] . '/';
            $file = $m[2];
        } elseif (preg_match("/^assets\/(.+)$/", $file, $m)) {
            $type = 'assets';
            $folder = '';
            $file = $m[1];
        } elseif (preg_match("/^users\/(.+)\/([^\/]+)$/", $file, $m)) {
            $type = 'users';
            $folder = $m[1] . '/';
            $file = $m[2];
        } elseif (preg_match("/^users\/(.+)$/", $file, $m)) {
            $type = 'users';
            $folder = '';
            $file = $m[1];
        } elseif (preg_match("/^media\/(.+)\/([^\/]+)$/", $file, $m)) {
            $folder = $m[1] . '/';
            $file = $m[2];
        } elseif (preg_match("/^media\/(.+)$/", $file, $m)) {
            $root = true;
            $folder = '';
            $file = $m[1];
        } else {
            return false;
        }

        return (object) [
            'folder' => $type . '/' . $folder,
            'file' => $file,
            'type' => $type,
            'asset' => $asset,
            'up' => $up,
            'root' => $root,
        ];
    }

    private function folders(string $dir): array
    {
        $finder = Finder::create()
          ->directories()
          ->ignoreUnreadableDirs()
          ->depth('== 0');

        $finder->filter(function (\SplFileInfo $file) {
            if ('_' === substr($file->getFilename(), 0, 1)) {
                return false;
            }
        });

        $folders = [];

        if (\is_dir($dir)) {
            $finder->in($dir);

            if ($finder->hasResults()) {
                foreach ($finder as $folder) {
                    $folders[] = $folder->getFilename();
                }
            }
        }

        return $folders;
    }

    private function normalizePath(string $path): string
    {
        return str_replace('\\', '/', $path);
    }
}
