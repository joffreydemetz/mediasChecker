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
 * The entry point: the public folder, the folders to scan and the registry.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Medias
{
    protected MediasList $mediaList;

    /**
     * @param string $publicPath      the site's public folder
     * @param string $mediaRootFolder the folder of the media under it, without a slash
     */
    public function __construct(
        protected string $publicPath,
        protected string $mediaRootFolder = 'media',
    ) {
        $this->mediaList = new MediasList($mediaRootFolder);
    }

    /**
     * The registry the parsers fill.
     */
    public function getMedialist(): MediasList
    {
        return $this->mediaList;
    }

    /**
     * The default folders: the media root and its subfolders (and the
     * configured ones), fonts/, assets/images/ and its subfolders. users/ is not
     * in it: add it yourself if the site has one.
     *
     * @param object[] $configFolders each with a name (under the media root) and
     *                                free extra data
     *
     * @return array<string, MediasFolder> keyed by path
     */
    public function loadMediaFolders(array $configFolders = []): array
    {
        $folders = [];

        $folders[$this->mediaRootFolder . '/'] = new MediasFolder($this->mediaRootFolder . '/', 'media', [
            'width' => 1200,
            'height' => 1200,
        ]);

        foreach ($configFolders as $folder) {
            $extraData = (array) $folder;
            unset($extraData['name']);
            unset($extraData['path']);
            unset($extraData['type']);

            $folders[$this->mediaRootFolder . '/' . $folder->name . '/'] = new MediasFolder($this->mediaRootFolder . '/' . $folder->name . '/', 'media', $extraData);
        }

        $mediaFolders = $this->mediaList->getMediaFolders($this->publicPath, $this->mediaRootFolder . '/');
        foreach ($mediaFolders as $mediaFolder) {
            if (!isset($folders[$mediaFolder])) {
                $folders[$mediaFolder] = new MediasFolder($mediaFolder, 'media', [
                    'width' => 1200,
                    'height' => 1200,
                ]);
            }
        }

        $folders['fonts/'] = new MediasFolder('fonts/', 'fonts');

        $folders['assets/images/'] = new MediasFolder('assets/images/', 'assets', [
            'width' => 1200,
            'height' => 1200,
        ]);

        $assetsFolders = $this->mediaList->getMediaFolders($this->publicPath, 'assets/images/');
        foreach ($assetsFolders as $assetFolder) {
            if (!isset($folders[$assetFolder])) {
                $folders[$assetFolder] = new MediasFolder($assetFolder, 'assets', [
                    'width' => 1200,
                    'height' => 1200,
                ]);
            }
        }

        return $folders;
    }

    /**
     * The files of each folder (not recursive), for MediasList::loadFiles().
     *
     * @param MediasFolder[] $folders
     *
     * @return array<string, object> keyed by path, each with folder, name and type
     */
    public function loadMediafiles(array $folders): array
    {
        $files = [];
        foreach ($folders as $folder) {
            foreach ($this->mediaList->files($this->publicPath . '/' . $folder->path) as $file) {
                $path = $folder->path . $file;
                $files[$path] = (object) [
                    'folder' => $folder->path,
                    'name' => $file,
                    'type' => $folder->type,
                ];
            }
        }

        return $files;
    }
}
