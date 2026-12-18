<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Tests\Unit\Migration;

use Akawaka\SuluMultiCKEditorBundle\Migration\TargetConfigComparator;
use PHPUnit\Framework\TestCase;

final class TargetConfigComparatorTest extends TestCase
{
    private TargetConfigComparator $comparator;

    protected function setUp(): void
    {
        $this->comparator = new TargetConfigComparator();
    }

    public function testNothingMissingWhenEveryUsedKeyIsEnabled(): void
    {
        $target = $this->target(['rich' => ['tags' => ['h1' => true, 'blockquote' => true], 'attributes' => ['style' => true]]]);

        $gaps = $this->comparator->compare(['rich' => ['tags' => ['blockquote', 'h1'], 'attributes' => ['style']]], $target);

        self::assertSame([], $gaps);
    }

    public function testReportsConfigMissingFromTarget(): void
    {
        $gaps = $this->comparator->compare(['rich' => ['tags' => ['h1'], 'attributes' => ['style']]], $this->target([]));

        self::assertSame(['rich' => ['missing_config' => true, 'tags' => ['h1'], 'attributes' => ['style']]], $gaps);
    }

    public function testProjectDefaultIsMergedWithShippedDefault(): void
    {
        $target = $this->target(['default' => ['tags' => ['u' => false, 'blockquote' => true], 'attributes' => ['lang' => false]]]);

        $gaps = $this->comparator->compare(
            ['default' => ['tags' => ['blockquote', 'h2', 'strong', 'u'], 'attributes' => ['lang', 'style']]],
            $target
        );

        self::assertSame(['default' => ['missing_config' => false, 'tags' => ['u'], 'attributes' => ['lang']]], $gaps);
    }

    public function testShippedConfigsCountWithoutProjectBlock(): void
    {
        $gaps = $this->comparator->compare(
            ['default' => ['tags' => ['table'], 'attributes' => []], 'mini' => ['tags' => ['a', 'strong', 'ul'], 'attributes' => []]],
            $this->target([])
        );

        self::assertSame(['mini' => ['missing_config' => false, 'tags' => ['ul'], 'attributes' => []]], $gaps);
    }

    public function testFileWithoutTextEditorConfigsOnlyHasShippedConfigs(): void
    {
        $gaps = $this->comparator->compare(['rich' => ['tags' => [], 'attributes' => []]], ['framework' => []]);

        self::assertSame(['rich' => ['missing_config' => true, 'tags' => [], 'attributes' => []]], $gaps);
    }

    /**
     * @param array<string, mixed> $configs
     *
     * @return array<string, mixed>
     */
    private function target(array $configs): array
    {
        return ['sulu_admin' => ['text_editor' => ['configs' => $configs]]];
    }
}
