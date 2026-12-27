<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace JDZ\Medias;

use JDZ\Medias\ExtraData;

/**
 * One folder to scan: its path from the public folder, its type and free
 * extra data (image sizes…).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MediasFolder
{
    public string $path;
    public string $type;
    public ExtraData $extraData;

    /**
     * @param string               $path  from the public folder, with its trailing slash
     * @param string               $type  media, assets, fonts or users
     * @param array<string, mixed> $extraData
     */
    public function __construct(string $path, string $type, array $extraData = [])
    {
        $this->path = $path;
        $this->type = $type;
        $this->extraData = new ExtraData();

        if ($extraData) {
            $this->extraData->sets($extraData);
        }
    }

    /**
     * path, type and the extra data, in one array.
     */
    public function all(): array
    {
        return array_merge([
            'path' => $this->path,
            'type' => $this->type,
        ], $this->extraData->all());
    }

    /**
     * @param array<string, mixed> $properties
     *
     * @return $this
     */
    public function sets(array $properties)
    {
        foreach ($properties as $key => $value) {
            $this->set($key, $value);
        }
        return $this;
    }

    /**
     * Sets path or type, or else an extra data value.
     *
     * @return $this
     */
    public function set(string $name, mixed $value)
    {
        if (property_exists($this, $name)) {
            $this->{$name} = $value;
        } else {
            $this->extraData->set($name, $value);
        }
        return $this;
    }
}
