<?php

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
    public string $folder;
    public string $name;
    public string $type;

    public bool $root = false;
    public bool $ignore = false;
    public bool $physical = false;
    public int $occurences = 0;
    public array $db = [];
    public array $tmpl = [];
    public array $css = [];
    public array $js = [];

    /**
     * @param string $folder from the public folder, with its trailing slash
     * @param string $type   media, assets, fonts or users
     */
    public function __construct(string $folder, string $name, string $type = 'media')
    {
        $this->folder = $folder;
        $this->name = $name;
        $this->type = $type;
    }

    /**
     * Marks the file as present on disk (or not).
     *
     * @return $this
     */
    public function isPhysical(bool $physical = true)
    {
        $this->physical = $physical;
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

        foreach ($this->tmpl as $el) {
            $occurences[] = str_replace($rootPath, '', $el->path) . ' (' . $el->type . ')';
        }

        foreach ($this->css as $el) {
            $occurences[] = str_replace($rootPath, '', $el->path) . ' (' . $el->type . ')';
        }

        foreach ($this->js as $el) {
            $occurences[] = str_replace($rootPath, '', $el->path) . ' (' . $el->type . ')';
        }

        return array_unique($occurences);
    }
}
