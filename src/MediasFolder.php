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
     *
     * @return array<string, mixed>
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
     */
    public function sets(array $properties): static
    {
        foreach ($properties as $key => $value) {
            $this->set($key, $value);
        }
        return $this;
    }

    /**
     * Sets path or type, or else an extra data value.
     */
    public function set(string $name, mixed $value): static
    {
        if (property_exists($this, $name)) {
            $this->{$name} = $value;
        } else {
            $this->extraData->set($name, $value);
        }
        return $this;
    }
}
