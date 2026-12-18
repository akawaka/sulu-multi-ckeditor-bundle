<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Migration;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;

/**
 * Gathers, for each text editor config, the keys its stored values need and where they are used.
 */
final class ContentAuditor
{
    private const DEFAULT_EXAMPLES = 3;

    /**
     * @var array<string, array{values: int, tags: array<string, list<string>>, attributes: array<string, list<string>>, unknown: array<string, list<string>>}>
     */
    private array $report = [];

    /**
     * @param int<1, max> $examples locations kept for each key
     */
    public function __construct(
        private readonly HtmlFeatureDetector $detector,
        private readonly TextEditorValueCollector $collector,
        private readonly int $examples = self::DEFAULT_EXAMPLES,
    ) {
    }

    /**
     * @param string                      $location     how a reader finds the content, e.g. "page <id> en draft"
     * @param array<mixed>                $data         the stored template data
     * @param array<string, FormMetadata> $globalBlocks
     */
    public function addContent(string $location, FormMetadata $form, array $data, array $globalBlocks = []): void
    {
        foreach ($this->collector->collect($form, $data, $globalBlocks) as $value) {
            $config = $value['config'];
            $this->report[$config] ??= ['values' => 0, 'tags' => [], 'attributes' => [], 'unknown' => []];
            ++$this->report[$config]['values'];

            $where = $location.' '.$value['path'];
            foreach ($this->detector->detect($value['html']) as $kind => $keys) {
                foreach ($keys as $key) {
                    $this->addExample($this->report[$config][$kind], $key, $where);
                }
            }
        }
    }

    /**
     * @return array<string, array{values: int, tags: array<string, list<string>>, attributes: array<string, list<string>>, unknown: array<string, list<string>>}>
     */
    public function getReport(): array
    {
        $report = $this->report;
        \ksort($report);
        foreach ($report as &$config) {
            \ksort($config['tags']);
            \ksort($config['attributes']);
            \ksort($config['unknown']);
        }

        return $report;
    }

    /**
     * @return array<string, array{tags: list<string>, attributes: list<string>}>
     */
    public function getRequiredKeys(): array
    {
        $required = [];
        foreach ($this->getReport() as $name => $config) {
            $required[$name] = [
                'tags' => \array_map(\strval(...), \array_keys($config['tags'])),
                'attributes' => \array_map(\strval(...), \array_keys($config['attributes'])),
            ];
        }

        return $required;
    }

    /**
     * @param array<string, list<string>> $examples
     */
    private function addExample(array &$examples, string $key, string $where): void
    {
        $examples[$key] ??= [];
        if (\count($examples[$key]) < $this->examples) {
            $examples[$key][] = $where;
        }
    }
}
