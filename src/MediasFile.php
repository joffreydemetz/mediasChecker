<?php

declare(strict_types=1);

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Medias;

/**
 * One file: where it is (folder, name, type), whether it exists on disk
 * (physical) and every place it is referenced (db, tmpl, css, js, counted in
 * occurences).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MediasFile
{
    public protected(set) bool $root = false;
    public protected(set) bool $ignore = false;
    public protected(set) bool $physical = false;

    /** How many references the four lists hold. */
    public protected(set) int $occurences = 0;

    /** @var list<\stdClass> `path` ("table.column"), `type`, `asset` */
    public protected(set) array $db = [];

    /** @var list<\stdClass> `path` (the file), `type`, `asset` */
    public protected(set) array $tmpl = [];

    /** @var list<\stdClass> as $tmpl */
    public protected(set) array $css = [];

    /** @var list<\stdClass> as $tmpl */
    public protected(set) array $js = [];

    /**
     * @param string $folder from the public folder, with its trailing slash
     * @param string $type   media, assets, fonts or users
     */
    public function __construct(
        public protected(set) string $folder,
        public protected(set) string $name,
        public protected(set) string $type = 'media',
    ) {}

    /**
     * Marks the file as present on disk (or not).
     */
    public function isPhysical(bool $physical = true): static
    {
        $this->physical = $physical;
        return $this;
    }

    /**
     * Marks the file as one to leave alone (or not): the checker does not read it.
     */
    public function setIgnore(bool $ignore = true): static
    {
        $this->ignore = $ignore;
        return $this;
    }

    /**
     * Follows a file that was moved on disk, renamed when $name is given. MediasList keeps it
     * under the path it was registered with.
     *
     * @param string $folder from the public folder, with its trailing slash
     */
    public function moveTo(string $folder, ?string $name = null): static
    {
        $this->folder = $folder;
        $this->name = $name ?? $this->name;
        return $this;
    }

    /**
     * Counts one more place the file is referenced.
     *
     * @param string $source db, tmpl, css or js: the list it goes to
     * @param string $path   "table.column", or the file
     * @param string $type   what kind of reference ("media.content-image"…)
     *
     * @throws \InvalidArgumentException for another source
     */
    public function addReference(string $source, string $path, string $type, bool $asset = false): static
    {
        $reference = (object) ['path' => $path, 'type' => $type, 'asset' => $asset];

        match ($source) {
            'db' => $this->db[] = $reference,
            'tmpl' => $this->tmpl[] = $reference,
            'css' => $this->css[] = $reference,
            'js' => $this->js[] = $reference,
            default => throw new \InvalidArgumentException('Unknown source "' . $source . '", expected db, tmpl, css or js'),
        };

        $this->occurences++;
        return $this;
    }

    /**
     * One line per place the file is referenced, "path (type)", with $rootPath
     * taken out of the file paths.
     *
     * @return string[]
     */
    public function getOccurences(string $rootPath): array
    {
        $occurences = [];

        foreach ($this->db as $el) {
            $occurences[] = $el->path . ' (' . $el->type . ')';
        }

        foreach ([...$this->tmpl, ...$this->css, ...$this->js] as $el) {
            $occurences[] = str_replace($rootPath, '', $el->path) . ' (' . $el->type . ')';
        }

        return array_unique($occurences);
    }
}
