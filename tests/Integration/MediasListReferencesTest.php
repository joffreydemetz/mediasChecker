<?php

namespace JDZ\Medias\Tests\Integration;

use JDZ\Medias\Medias;
use JDZ\Medias\MediasFile;
use JDZ\Medias\MediasList;
use PHPUnit\Framework\TestCase;

/**
 * References the parsers used to miss (1.1.0). A file the count misses looks
 * unused, and jizy-framework's media cleaner acts on that count.
 */
class MediasListReferencesTest extends TestCase
{
    private string $dir;
    private MediasList $list;

    protected function setUp(): void
    {
        $this->dir = str_replace('\\', '/', sys_get_temp_dir()) . '/mc-refs-' . bin2hex(random_bytes(4)) . '/';
        mkdir($this->dir);
        $this->list = new MediasList();
        Medias::$mediaRootFolder = 'media';
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
        Medias::$mediaRootFolder = 'media';
    }

    private function write(string $name, string $content): void
    {
        file_put_contents($this->dir . $name, $content);
    }

    private function occurences(string $path): int
    {
        $item = $this->list->get($path);

        return false === $item ? -1 : $item->occurences;
    }

    // ── UTF-8 in HTML ────────────────────────────────────────────

    public function testAUtf8FileNameInDatabaseHtmlIsCounted(): void
    {
        $this->list->add(new MediasFile('media/', 'été.jpg'), true);

        $this->list->parseDatabaseContentValue('<p><img src="media/été.jpg"></p>', 'article', 'content');

        $this->assertSame(1, $this->occurences('media/été.jpg'));
        $this->assertFalse($this->list->has('media/Ã©tÃ©.jpg'));
    }

    public function testAUtf8FileNameInATemplateIsCounted(): void
    {
        $this->write('page.tmpl', '<div><a href="media/docs/réglement.pdf">PDF</a></div>');
        $this->list->add(new MediasFile('media/docs/', 'réglement.pdf'), true);

        $this->list->parseLayoutFiles($this->dir, ['tmpl']);

        $this->assertSame(1, $this->occurences('media/docs/réglement.pdf'));
    }

    public function testParsingHtmlLeavesTheLibxmlErrorSettingAsItFoundIt(): void
    {
        $before = libxml_use_internal_errors(false);

        $this->list->parseDatabaseContentValue('<p><img src="media/a.jpg"><broken', 'article', 'content');

        $this->assertFalse(libxml_use_internal_errors($before));
        $this->assertSame([], libxml_get_errors());
    }

    // ── JS ───────────────────────────────────────────────────────

    public function testSingleQuotedAndTemplateLiteralPathsInJsAreCounted(): void
    {
        $this->write('app.js', "x='assets/images/a.png';y=\"assets/images/b.png\";z=`assets/images/c.png`;");

        $this->list->parseJsFiles($this->dir, ['js']);

        $this->assertSame(1, $this->occurences('assets/images/a.png'));
        $this->assertSame(1, $this->occurences('assets/images/b.png'));
        $this->assertSame(1, $this->occurences('assets/images/c.png'));
        $this->assertCount(3, $this->list->all());
    }

    // ── CSS ──────────────────────────────────────────────────────

    public function testTwoUnquotedUrlsInOneStylesheetAreBothCounted(): void
    {
        $this->write('min.css', 'a{background:url(../images/a.png) no-repeat}b{background:url(../images/b.png)}');

        $this->list->parseCssFiles($this->dir, ['css']);

        $this->assertSame(1, $this->occurences('assets/images/a.png'));
        $this->assertSame(1, $this->occurences('assets/images/b.png'));
        $this->assertCount(2, $this->list->all());
    }

    public function testAnAbsoluteCssUrlIsCounted(): void
    {
        $this->write('abs.css', '.a{background:url("/assets/images/hero.jpg")}@font-face{src:url(/fonts/x.woff2)}');

        $this->list->parseCssFiles($this->dir, ['css']);

        $this->assertSame(1, $this->occurences('assets/images/hero.jpg'));
        $this->assertSame(1, $this->occurences('fonts/x.woff2'));
    }

    public function testAQuotedCssUrlMayHoldSpacesAndParentheses(): void
    {
        $this->write('q.css', ".a{background:url('../images/photo (1).png')}");

        $this->list->parseCssFiles($this->dir, ['css']);

        $this->assertSame(1, $this->occurences('assets/images/photo (1).png'));
    }

    // ── extensions, keys ─────────────────────────────────────────

    public function testUpperCaseExtensionsAreRecognised(): void
    {
        $this->list->parseDatabaseFieldValue('PHOTO.JPG', 'article', 'image', 'media/');
        $this->list->parseDatabaseContentValue('<a href="media/Rapport.PDF">x</a>', 'article', 'content');

        $this->assertSame(1, $this->occurences('media/PHOTO.JPG'));
        $this->assertSame(1, $this->occurences('media/Rapport.PDF'));
    }

    public function testTheFileFinderMatchesExtensionsWhateverTheirCase(): void
    {
        $this->write('MAIN.CSS', '');
        $this->write('other.css', '');

        $this->assertCount(2, $this->list->files($this->dir, ['css']));
    }

    public function testADotAndAnUnderscoreInAPathNoLongerCollide(): void
    {
        $dot = new MediasFile('media/a.b/', 'x.jpg');
        $underscore = new MediasFile('media/a_b/', 'x.jpg');
        $this->list->add($dot, true);
        $this->list->add($underscore, true);

        $this->assertCount(2, $this->list->all());
        $this->assertSame($dot, $this->list->get('media/a.b/x.jpg'));
        $this->assertSame($underscore, $this->list->get('media/a_b/x.jpg'));
    }
}
