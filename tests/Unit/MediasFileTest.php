<?php

declare(strict_types=1);

namespace JDZ\Medias\Tests\Unit;

use JDZ\Medias\MediasFile;
use PHPUnit\Framework\TestCase;

class MediasFileTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $file = new MediasFile('media/', 'photo.jpg', 'media');
        $this->assertSame('media/', $file->folder);
        $this->assertSame('photo.jpg', $file->name);
        $this->assertSame('media', $file->type);
    }

    public function testConstructorDefaultType(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $this->assertSame('media', $file->type);
    }

    public function testConstructorCustomType(): void
    {
        $file = new MediasFile('fonts/', 'roboto.woff', 'fonts');
        $this->assertSame('fonts', $file->type);
    }

    public function testDefaultPropertyValues(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $this->assertFalse($file->ignore);
        $this->assertFalse($file->physical);
        $this->assertSame(0, $file->occurences);
        $this->assertSame([], $file->db);
        $this->assertSame([], $file->tmpl);
        $this->assertSame([], $file->css);
        $this->assertSame([], $file->js);
    }

    public function testIsPhysicalSetsTrue(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $file->isPhysical();
        $this->assertTrue($file->physical);
    }

    public function testIsPhysicalHonoursItsArgument(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');

        $file->isPhysical();
        $this->assertTrue($file->physical);

        $file->isPhysical(false);
        $this->assertFalse($file->physical);
    }

    public function testGetOccurencesEmpty(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $this->assertSame([], $file->getOccurences('/root/'));
    }

    public function testGetOccurencesWithDbEntries(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $file->addReference('db', 'articles.image', 'media.mediafile', false);

        $result = $file->getOccurences('/root/');
        $this->assertSame(['articles.image (media.mediafile)'], $result);
    }

    public function testGetOccurencesWithTmplEntries(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $file->addReference('tmpl', '/root/templates/page.tmpl', 'media.template-asset', true);

        $result = $file->getOccurences('/root/');
        $this->assertSame(['templates/page.tmpl (media.template-asset)'], $result);
    }

    public function testGetOccurencesWithCssEntries(): void
    {
        $file = new MediasFile('assets/images/', 'banner.svg', 'assets');
        $file->addReference('css', '/root/css/main.css', 'assets.css-image', false);

        $result = $file->getOccurences('/root/');
        $this->assertSame(['css/main.css (assets.css-image)'], $result);
    }

    public function testGetOccurencesWithMixedEntries(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $file->addReference('db', 'articles.image', 'media.mediafile', false);
        $file->addReference('tmpl', '/root/templates/page.tmpl', 'media.template-asset', true);
        $file->addReference('css', '/root/css/main.css', 'media.css-image', false);

        $result = $file->getOccurences('/root/');
        $this->assertCount(3, $result);
    }

    public function testGetOccurencesDeduplicates(): void
    {
        $file = new MediasFile('media/', 'photo.jpg');
        $file->addReference('db', 'articles.image', 'media.mediafile', false);
        $file->addReference('db', 'articles.image', 'media.mediafile', false);

        $result = $file->getOccurences('/root/');
        $this->assertCount(1, $result);
    }

    public function testGetOccurencesIncludesJs(): void
    {
        $file = new MediasFile('assets/images/', 'banner.svg', 'assets');
        $file->addReference('js', '/root/js/app.js', 'assets.js-image', false);

        $result = $file->getOccurences('/root/');
        $this->assertSame(['js/app.js (assets.js-image)'], $result);
    }

    public function testRootPropertyDefaultsToFalse(): void
    {
        // it had no default until 1.1.0: reading it threw an \Error
        $this->assertFalse((new MediasFile('media/', 'photo.jpg'))->root);
    }

    /** 2.0.0: a reference is counted as it is added */
    public function testAddReferenceCountsIt(): void
    {
        $file = (new MediasFile('media/', 'photo.jpg'))->addReference('db', 'a.b', 'media.mediafile')->addReference('js', '/x.js', 'assets.js-image', true);

        $this->assertSame(2, $file->occurences);
        $this->assertEquals([(object) ['path' => 'a.b', 'type' => 'media.mediafile', 'asset' => false]], $file->db);
        $this->assertEquals([(object) ['path' => '/x.js', 'type' => 'assets.js-image', 'asset' => true]], $file->js);

        $this->expectException(\InvalidArgumentException::class);
        $file->addReference('php', '/x.php', 'media');
    }

    /** 2.0.0: the state is written through methods */
    public function testTheStateIsWrittenThroughMethods(): void
    {
        $file = (new MediasFile('media/', 'photo.jpg'))->moveTo('media/a-trier/', 'photo-1.jpg')->setIgnore();
        $this->assertSame(['media/a-trier/', 'photo-1.jpg', true], [$file->folder, $file->name, $file->ignore]);

        $file->moveTo('media/x/')->setIgnore(false);
        $this->assertSame(['media/x/', 'photo-1.jpg', false], [$file->folder, $file->name, $file->ignore]);

        $this->expectException(\Error::class);
        $file->occurences = 0;
    }
}
