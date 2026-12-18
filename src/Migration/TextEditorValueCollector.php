<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Migration;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;

/**
 * Finds the text editor values of a template, with the config each one will use in Sulu 3.1.
 *
 * Core "text_editor" fields are included: in Sulu 3.1 they use the "default" config, which a
 * project may restrict while moving its bundle configs.
 */
final class TextEditorValueCollector
{
    public const BUNDLE_TYPE = 'configurable_text_editor';

    public const CORE_TYPE = 'text_editor';

    public const DEFAULT_CONFIG = 'default';

    private const CONFIG_OPTION = 'config';

    private const BLOCK_TYPE = 'block';

    private const GLOBAL_BLOCK_TAG = 'sulu.global_block';

    /**
     * @param array<mixed>                $data
     * @param array<string, FormMetadata> $globalBlocks forms of the global blocks, by name
     *
     * @return list<array{path: string, type: string, config: string, html: string}>
     */
    public function collect(FormMetadata $form, array $data, array $globalBlocks = []): array
    {
        $values = [];
        $this->collectForm($form, $data, '', $globalBlocks, $values);

        return $values;
    }

    /**
     * @param array<mixed>                                                          $data
     * @param array<string, FormMetadata>                                           $globalBlocks
     * @param list<array{path: string, type: string, config: string, html: string}> $values
     */
    private function collectForm(FormMetadata $form, array $data, string $prefix, array $globalBlocks, array &$values): void
    {
        foreach ($form->getFlatFieldMetadata() as $name => $field) {
            $value = $data[$name] ?? null;
            $path = $prefix.$name;
            $type = $field->getType();

            if (self::BUNDLE_TYPE === $type || self::CORE_TYPE === $type) {
                if (\is_string($value)) {
                    $values[] = ['path' => $path, 'type' => $type, 'config' => $this->configName($field), 'html' => $value];
                }
            } elseif (self::BLOCK_TYPE === $type && \is_array($value)) {
                $this->collectBlocks($field, $value, $path, $globalBlocks, $values);
            }
        }
    }

    /**
     * @param array<mixed>                                                          $items
     * @param array<string, FormMetadata>                                           $globalBlocks
     * @param list<array{path: string, type: string, config: string, html: string}> $values
     */
    private function collectBlocks(FieldMetadata $field, array $items, string $path, array $globalBlocks, array &$values): void
    {
        $types = $field->getTypes();

        foreach ($items as $index => $item) {
            if (!\is_array($item) || !\is_string($item['type'] ?? null)) {
                continue;
            }

            $type = $types[$item['type']] ?? null;
            if (null === $type) {
                // A block type removed from the template: Sulu ignores its data, so does the audit.
                continue;
            }

            $form = $this->globalBlockForm($type, $globalBlocks) ?? $type;
            $this->collectForm($form, $item, $path.'['.$index.'].', $globalBlocks, $values);
        }
    }

    /**
     * @param array<string, FormMetadata> $globalBlocks
     */
    private function globalBlockForm(FormMetadata $type, array $globalBlocks): ?FormMetadata
    {
        $tag = $type->findTag(self::GLOBAL_BLOCK_TAG);
        if (null === $tag) {
            return null;
        }

        $name = $tag->getAttribute('global_block');

        return \is_string($name) ? ($globalBlocks[$name] ?? null) : null;
    }

    private function configName(FieldMetadata $field): string
    {
        $config = $field->findOption(self::CONFIG_OPTION)?->getValue();

        return \is_string($config) && '' !== $config ? $config : self::DEFAULT_CONFIG;
    }
}
