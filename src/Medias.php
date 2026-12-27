<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Medias;

use JDZ\Medias\MediasList;
use JDZ\Medias\MediasFolder;

/**
 * The entry point: the public folder, the folders to scan and the registry.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Medias
{
    private const DEFAULT_MEDIA_FOLDER = 'media';
    /**
     * The folder HTML content is matched against. Global to every instance;
     * becomes a constructor option in 2.0.0 (see UPGRADE.md).
     */
    public static string $mediaRootFolder = self::DEFAULT_MEDIA_FOLDER;

    protected string $publicPath;
    protected MediasList $mediaList;

    /**
     * @param string $publicPath the site's public folder
     */
    public function __construct(string $publicPath)
    {
        $this->publicPath = $publicPath;
        $this->mediaList = new MediasList();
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

        $folders[self::$mediaRootFolder . '/'] = new MediasFolder(self::$mediaRootFolder . '/', 'media', [
            'width' => 1200,
            'height' => 1200,
        ]);

        foreach ($configFolders as $folder) {
            $extraData = (array) $folder;
            unset($extraData['name']);
            unset($extraData['path']);
            unset($extraData['type']);

            $folders[self::$mediaRootFolder . '/' . $folder->name . '/'] = new MediasFolder(self::$mediaRootFolder . '/' . $folder->name . '/', 'media', $extraData);
        }

        $mediaFolders = $this->mediaList->getMediaFolders($this->publicPath, self::$mediaRootFolder . '/');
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
