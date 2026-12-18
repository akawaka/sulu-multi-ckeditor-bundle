<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Tests\Unit\Migration;

use Akawaka\SuluMultiCKEditorBundle\Migration\TextEditorValueCollector;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\TagMetadata;

final class TextEditorValueCollectorTest extends TestCase
{
    private TextEditorValueCollector $collector;

    protected function setUp(): void
    {
        $this->collector = new TextEditorValueCollector();
    }

    public function testCollectsBundleFieldWithItsConfig(): void
    {
        $form = $this->form('default', [
            $this->field('title', 'text_line'),
            $this->field('body', 'configurable_text_editor', 'rich'),
        ]);

        $values = $this->collector->collect($form, ['title' => 'Hello', 'body' => '<p>a</p>']);

        self::assertSame([
            ['path' => 'body', 'type' => 'configurable_text_editor', 'config' => 'rich', 'html' => '<p>a</p>'],
        ], $values);
    }

    public function testFieldWithoutConfigUsesDefault(): void
    {
        $form = $this->form('default', [
            $this->field('body', 'configurable_text_editor'),
            $this->field('intro', 'text_editor'),
        ]);

        $values = $this->collector->collect($form, ['body' => '<p>a</p>', 'intro' => '<p>b</p>']);

        self::assertSame([
            ['path' => 'body', 'type' => 'configurable_text_editor', 'config' => 'default', 'html' => '<p>a</p>'],
            ['path' => 'intro', 'type' => 'text_editor', 'config' => 'default', 'html' => '<p>b</p>'],
        ], $values);
    }

    public function testSkipsMissingAndNonStringValues(): void
    {
        $form = $this->form('default', [
            $this->field('a', 'configurable_text_editor'),
            $this->field('b', 'configurable_text_editor'),
            $this->field('c', 'configurable_text_editor'),
        ]);

        self::assertSame([], $this->collector->collect($form, ['b' => null, 'c' => ['x']]));
    }

    public function testCollectsFieldsInsideSections(): void
    {
        $section = new SectionMetadata('main');
        $section->addItem($this->field('body', 'configurable_text_editor', 'minimal'));
        $form = $this->form('default', [$section]);

        $values = $this->collector->collect($form, ['body' => '<p>a</p>']);

        self::assertSame('minimal', $values[0]['config']);
    }

    public function testCollectsFieldsInsideNestedBlocks(): void
    {
        $inner = $this->field('inner', 'block');
        $inner->addType($this->form('quote', [$this->field('text', 'configurable_text_editor', 'rich')]));
        $outer = $this->field('blocks', 'block');
        $outer->addType($this->form('text', [$this->field('text', 'configurable_text_editor', 'minimal')]));
        $outer->addType($this->form('group', [$inner]));
        $form = $this->form('default', [$outer]);

        $values = $this->collector->collect($form, [
            'blocks' => [
                ['type' => 'text', 'text' => '<p>a</p>'],
                ['type' => 'group', 'inner' => [['type' => 'quote', 'text' => '<p>b</p>']]],
                ['type' => 'removed_type', 'text' => '<p>c</p>'],
            ],
        ]);

        self::assertSame([
            ['path' => 'blocks[0].text', 'type' => 'configurable_text_editor', 'config' => 'minimal', 'html' => '<p>a</p>'],
            ['path' => 'blocks[1].inner[0].text', 'type' => 'configurable_text_editor', 'config' => 'rich', 'html' => '<p>b</p>'],
        ], $values);
    }

    public function testCollectsFieldsOfGlobalBlocks(): void
    {
        $reference = new FormMetadata();
        $reference->setKey('shared_text');
        $tag = new TagMetadata();
        $tag->setName('sulu.global_block');
        $tag->setAttributes(['global_block' => 'shared_text']);
        $reference->addTag($tag);
        $blocks = $this->field('blocks', 'block');
        $blocks->addType($reference);
        $form = $this->form('default', [$blocks]);
        $globalBlocks = ['shared_text' => $this->form('shared_text', [$this->field('text', 'configurable_text_editor', 'rich')])];

        $values = $this->collector->collect($form, ['blocks' => [['type' => 'shared_text', 'text' => '<p>a</p>']]], $globalBlocks);

        self::assertSame([
            ['path' => 'blocks[0].text', 'type' => 'configurable_text_editor', 'config' => 'rich', 'html' => '<p>a</p>'],
        ], $values);
    }

    /**
     * @param list<FieldMetadata|SectionMetadata> $items
     */
    private function form(string $key, array $items): FormMetadata
    {
        $form = new FormMetadata();
        $form->setKey($key);
        foreach ($items as $item) {
            $form->addItem($item);
        }

        return $form;
    }

    private function field(string $name, string $type, ?string $config = null): FieldMetadata
    {
        $field = new FieldMetadata($name);
        $field->setType($type);
        if (null !== $config) {
            $option = new OptionMetadata();
            $option->setName('config');
            $option->setType(OptionMetadata::TYPE_STRING);
            $option->setValue($config);
            $field->addOption($option);
        }

        return $field;
    }
}
