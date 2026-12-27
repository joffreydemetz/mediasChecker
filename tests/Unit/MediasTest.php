<?php

declare(strict_types=1);

namespace JDZ\Medias\Tests\Unit;

use JDZ\Medias\Medias;
use PHPUnit\Framework\TestCase;

class MediasTest extends TestCase
{
    public function testGetMedialistReturnsSameInstance(): void
    {
        $medias = new Medias('/some/path');
        $this->assertSame($medias->getMedialist(), $medias->getMedialist());
    }
}
