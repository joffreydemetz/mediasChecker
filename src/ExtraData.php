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
 * A key / value bag (MediasFolder's extra data).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ExtraData
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(protected array $data = []) {}

    /**
     * Adds or replaces each key.
     *
     * @param array<string, mixed> $data
     */
    public function sets(array $data): static
    {
        foreach ($data as $key => $value) {
            $this->data[$key] = $value;
        }
        return $this;
    }

    /**
     * Adds or replaces one key.
     */
    public function set(string $name, mixed $value): static
    {
        $this->data[$name] = $value;
        return $this;
    }

    /**
     * The value of a key, or $default.
     */
    public function get(string $name, mixed $default = null): mixed
    {
        return $this->data[$name] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }
}
