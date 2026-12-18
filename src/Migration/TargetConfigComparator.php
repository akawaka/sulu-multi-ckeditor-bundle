<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Migration;

/**
 * Compares the keys a content needs with a planned Sulu 3.1 "sulu_admin.text_editor" configuration.
 */
final class TargetConfigComparator
{
    /**
     * Configs shipped by Sulu 3.1.0 (AdminBundle/Resources/config/text_editor.yaml). A project block
     * with the same name is merged into them, so their keys stay enabled unless set to false.
     */
    public const SHIPPED_CONFIGS = [
        'default' => [
            'tags' => [
                'h2' => true, 'h3' => true, 'h4' => true, 'h5' => true, 'h6' => true,
                'strong' => true, 'i' => true, 'u' => true, 's' => true, 'sub' => true, 'sup' => true,
                'ul' => true, 'ol' => true, 'a' => true, 'table' => true, 'code' => true,
            ],
            'attributes' => ['style' => true, 'lang' => true],
        ],
        'mini' => [
            'tags' => ['a' => true, 'strong' => true, 'i' => true],
            'attributes' => [],
        ],
    ];

    /**
     * Tag keys registered by the Sulu 3.1.0 core; any other key needs a plugin registered by the project.
     */
    public const CORE_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'i', 'u', 's', 'sub', 'sup', 'ul', 'ol', 'a', 'table', 'code',
    ];

    /**
     * @param array<string, array{tags: list<string>, attributes: list<string>}> $required   keys used by the content, by config name
     * @param array<mixed>                                                       $targetFile the parsed YAML file holding the planned "sulu_admin.text_editor" configuration
     *
     * @return array<string, array{missing_config: bool, tags: list<string>, attributes: list<string>}> only the configs with gaps
     */
    public function compare(array $required, array $targetFile): array
    {
        $projectConfigs = $this->projectConfigs($targetFile);
        $gaps = [];

        foreach ($required as $name => $keys) {
            $shipped = self::SHIPPED_CONFIGS[$name] ?? null;
            $project = $projectConfigs[$name] ?? null;
            $missingConfig = null === $shipped && null === $project;

            $tags = $this->disabledKeys($keys['tags'], $shipped['tags'] ?? [], $this->booleans($project, 'tags'));
            $attributes = $this->disabledKeys($keys['attributes'], $shipped['attributes'] ?? [], $this->booleans($project, 'attributes'));

            if ($missingConfig || [] !== $tags || [] !== $attributes) {
                $gaps[$name] = ['missing_config' => $missingConfig, 'tags' => $tags, 'attributes' => $attributes];
            }
        }

        return $gaps;
    }

    /**
     * @param list<string>        $used
     * @param array<string, bool> $shipped
     * @param array<string, bool> $project
     *
     * @return list<string>
     */
    private function disabledKeys(array $used, array $shipped, array $project): array
    {
        $enabled = \array_merge($shipped, $project);

        return \array_values(\array_filter($used, static fn (string $key): bool => true !== ($enabled[$key] ?? false)));
    }

    /**
     * @param array<mixed> $targetFile
     *
     * @return array<string, mixed>
     */
    private function projectConfigs(array $targetFile): array
    {
        $configs = $targetFile;
        foreach (['sulu_admin', 'text_editor', 'configs'] as $level) {
            $configs = \is_array($configs) ? ($configs[$level] ?? null) : null;
        }
        if (!\is_array($configs)) {
            return [];
        }

        $result = [];
        foreach ($configs as $name => $config) {
            $result[(string) $name] = $config;
        }

        return $result;
    }

    /**
     * @return array<string, bool>
     */
    private function booleans(mixed $config, string $section): array
    {
        $values = \is_array($config) && \is_array($config[$section] ?? null) ? $config[$section] : [];
        $result = [];
        foreach ($values as $key => $value) {
            $result[(string) $key] = true === $value;
        }

        return $result;
    }
}
