<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Tests\Unit\Migration;

use Akawaka\SuluMultiCKEditorBundle\Migration\HtmlFeatureDetector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HtmlFeatureDetectorTest extends TestCase
{
    private HtmlFeatureDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new HtmlFeatureDetector();
    }

    public function testPlainParagraphsNeedNoKey(): void
    {
        $result = $this->detector->detect('<p>Hello<br>world</p><p>Again</p>');

        self::assertSame(['tags' => [], 'attributes' => [], 'unknown' => []], $result);
    }

    public function testEmptyValueNeedsNoKey(): void
    {
        self::assertSame(['tags' => [], 'attributes' => [], 'unknown' => []], $this->detector->detect(''));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function provideTags(): iterable
    {
        yield 'headings' => ['<h1>a</h1><h2>b</h2><h6>c</h6>', ['h1', 'h2', 'h6']];
        yield 'bold' => ['<p><strong>a</strong><b>b</b></p>', ['strong']];
        yield 'italic' => ['<p><i>a</i><em>b</em></p>', ['i']];
        yield 'basic styles' => ['<p><u>a</u><s>b</s><del>c</del><sub>d</sub><sup>e</sup></p>', ['s', 'sub', 'sup', 'u']];
        yield 'lists' => ['<ul><li data-list-item-id="e1">a<ol><li>b</li></ol></li></ul>', ['ol', 'ul']];
        yield 'external link' => ['<p><a href="https://sulu.io" target="_blank" rel="noopener">a</a></p>', ['a']];
        yield 'internal link' => ['<p><sulu-link href="123" provider="page" target="_self" title="T">a</sulu-link></p>', ['a']];
        yield 'table' => ['<figure class="table"><table><thead><tr><th>a</th></tr></thead><tbody><tr><td colspan="2" rowspan="1">b</td></tr></tbody></table></figure>', ['table']];
        yield 'inline code' => ['<p><code>a()</code></p>', ['code']];
        yield 'code block' => ['<pre><code class="language-php">echo 1;</code></pre>', ['pre']];
        yield 'blockquote' => ['<blockquote><p>a</p></blockquote>', ['blockquote']];
        yield 'horizontal line' => ['<p>a</p><hr><p>b</p>', ['hr']];
        yield 'font size class' => ['<p><span class="text-big">a</span><span class="text-tiny">b</span></p>', ['font-size']];
        yield 'font size style' => ['<p><span style="font-size:18px;">a</span></p>', ['font-size']];
        yield 'font color' => ['<p><span style="color:hsl(0, 75%, 60%);">a</span></p>', ['font-color']];
        yield 'font background color' => ['<p><span style="background-color:#fff;">a</span></p>', ['font-background-color']];
        yield 'font family' => ['<p><span style="font-family:Georgia, serif;">a</span></p>', ['font-family']];
    }

    /**
     * @param list<string> $expectedTags
     */
    #[DataProvider('provideTags')]
    public function testDetectsTagKeys(string $html, array $expectedTags): void
    {
        $result = $this->detector->detect($html);

        self::assertSame($expectedTags, $result['tags']);
        self::assertSame([], $result['attributes']);
        self::assertSame([], $result['unknown']);
    }

    public function testDetectsAlignmentAsStyleAttribute(): void
    {
        $result = $this->detector->detect('<p style="text-align:center;">a</p><h2 style="text-align:right;">b</h2>');

        self::assertSame(['h2'], $result['tags']);
        self::assertSame(['style'], $result['attributes']);
    }

    public function testDetectsLangAttribute(): void
    {
        $result = $this->detector->detect('<p>a <span lang="de" dir="ltr">b</span></p>');

        self::assertSame(['lang'], $result['attributes']);
        self::assertSame([], $result['unknown']);
    }

    public function testSpanCombiningSeveralFontStylesNeedsEachKey(): void
    {
        $result = $this->detector->detect('<p><span class="text-small" style="color:red;font-family:Arial;">a</span></p>');

        self::assertSame(['font-color', 'font-family', 'font-size'], $result['tags']);
    }

    public function testReportsUnknownElementsAndAttributes(): void
    {
        $result = $this->detector->detect(
            '<p class="lead">a<img src="x.png"></p><div>b</div><ol start="3"><li>c</li></ol><p style="margin:0;">d</p>'
        );

        self::assertSame(['ol'], $result['tags']);
        self::assertSame(['<div>', '<img>', '<ol start>', '<p class>', '<p style="margin">'], $result['unknown']);
    }

    public function testKeepsUtf8Text(): void
    {
        $result = $this->detector->detect('<p>Résumé <strong>très</strong> court</p>');

        self::assertSame(['strong'], $result['tags']);
    }
}
