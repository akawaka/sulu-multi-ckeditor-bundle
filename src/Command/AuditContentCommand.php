<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Command;

use Akawaka\SuluMultiCKEditorBundle\Migration\ContentAuditor;
use Akawaka\SuluMultiCKEditorBundle\Migration\HtmlFeatureDetector;
use Akawaka\SuluMultiCKEditorBundle\Migration\TargetConfigComparator;
use Akawaka\SuluMultiCKEditorBundle\Migration\TextEditorValueCollector;
use Doctrine\ORM\EntityManagerInterface;
use Sulu\Bundle\AdminBundle\Exception\MetadataNotFoundException;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\TypedFormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\MetadataProviderInterface;
use Sulu\Content\Domain\Model\DimensionContentInterface;
use Sulu\Content\Domain\Model\TemplateInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Run on Sulu 3.0, before moving to Sulu 3.1: lists the markup stored in the text editor fields and
 * checks that the planned Sulu 3.1 text editor configs keep it.
 */
#[AsCommand(
    name: 'akawaka:multi-text-editor:audit',
    description: 'Lists the markup stored in text editor fields and checks it against a planned Sulu 3.1 text editor configuration.',
)]
final class AuditContentCommand extends Command
{
    private const BATCH_SIZE = 100;

    private const EXAMPLES = 3;

    private const GLOBAL_BLOCKS_KEY = 'block';

    private const METADATA_LOCALE = 'en';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MetadataProviderInterface $formMetadataProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'target',
            null,
            InputOption::VALUE_REQUIRED,
            'YAML file with the planned "sulu_admin.text_editor" configuration; the command fails if it would drop used markup'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $target = $input->getOption('target');
        $targetFile = null;
        if (\is_string($target)) {
            $targetFile = $this->readTarget($target);
            if (null === $targetFile) {
                $io->error(\sprintf('Cannot read "%s" as a YAML file.', $target));

                return Command::INVALID;
            }
        }

        $auditor = new ContentAuditor(new HtmlFeatureDetector(), new TextEditorValueCollector(), self::EXAMPLES);
        $globalBlocks = $this->globalBlocks();
        $missingTemplates = [];

        foreach ($this->templateEntityClasses() as $class) {
            $templateType = $class::getTemplateType();
            $forms = $this->forms($templateType);

            foreach ($this->entityManager->createQueryBuilder()->select('c')->from($class, 'c')->getQuery()->toIterable() as $index => $content) {
                \assert($content instanceof DimensionContentInterface && $content instanceof TemplateInterface);
                $templateKey = $content->getTemplateKey();
                $location = \sprintf('%s %s %s %s', $templateType, (string) $content->getResource()->getId(), $content->getLocale() ?? '-', $content->getStage());
                if (DimensionContentInterface::CURRENT_VERSION !== $content->getVersion()) {
                    // Older versions can be restored from the admin, then edited.
                    $location .= ' version '.$content->getVersion();
                }

                if (null !== $templateKey && [] !== $content->getTemplateData()) {
                    $form = $forms[$templateKey] ?? null;
                    if (null === $form) {
                        $missingTemplates[] = $location.' (template "'.$templateKey.'")';
                    } else {
                        $auditor->addContent($location, $form, $content->getTemplateData(), $globalBlocks);
                    }
                }

                if (0 === ($index + 1) % self::BATCH_SIZE) {
                    $this->entityManager->clear();
                }
            }

            $this->entityManager->clear();
        }

        $this->printReport($io, $auditor);

        $failed = false;
        if ([] !== $missingTemplates) {
            $io->warning(\array_merge(['These contents use a template that no longer exists, they were not checked:'], $missingTemplates));
            $failed = true;
        }

        if (null !== $targetFile) {
            $failed = $this->printComparison($io, $auditor, $targetFile, $target) || $failed;
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    private function printReport(SymfonyStyle $io, ContentAuditor $auditor): void
    {
        $report = $auditor->getReport();
        if ([] === $report) {
            $io->success('No text editor value found.');

            return;
        }

        foreach ($report as $name => $config) {
            $io->section(\sprintf('Config "%s" (%d values)', $name, $config['values']));

            $rows = [];
            foreach ($config['tags'] as $key => $where) {
                $rows[] = ['tags.'.$key, \in_array($key, TargetConfigComparator::CORE_TAGS, true) ? 'core' : 'needs a JS plugin', \implode("\n", $where)];
            }
            foreach ($config['attributes'] as $key => $where) {
                $rows[] = ['attributes.'.$key, 'core', \implode("\n", $where)];
            }
            foreach ($config['unknown'] as $markup => $where) {
                $rows[] = [$markup, 'no Sulu 3.1 key: lost when edited', \implode("\n", $where)];
            }

            if ([] === $rows) {
                $io->text('Only paragraphs and line breaks.');
            } else {
                $io->table(['Needs', 'Provided by', 'Used in (first '.self::EXAMPLES.')'], $rows);
            }
        }

        $io->section('Minimal Sulu 3.1 configuration for this content');
        $io->text('Keys outside the Sulu core need a CKEditor plugin registered under the same key, see UPGRADE-SULU-3.1.md.');
        $io->writeln(Yaml::dump(['sulu_admin' => ['text_editor' => ['configs' => $this->suggestedConfigs($auditor)]]], 5, 4));
    }

    /**
     * @param array<mixed> $targetFile
     */
    private function printComparison(SymfonyStyle $io, ContentAuditor $auditor, array $targetFile, string $target): bool
    {
        $io->section(\sprintf('Comparison with "%s"', $target));
        $gaps = (new TargetConfigComparator())->compare($auditor->getRequiredKeys(), $targetFile);
        $unknown = \array_filter($auditor->getReport(), static fn (array $config): bool => [] !== $config['unknown']);

        if ([] === $gaps && [] === $unknown) {
            $io->success('The planned configuration keeps all the stored markup.');

            return false;
        }

        foreach ($gaps as $name => $gap) {
            $lines = [];
            if ($gap['missing_config']) {
                $lines[] = 'The config does not exist: Sulu 3.1 rejects templates that use it.';
            }
            if ([] !== $gap['tags']) {
                $lines[] = 'Tags used but not enabled: '.\implode(', ', $gap['tags']);
            }
            if ([] !== $gap['attributes']) {
                $lines[] = 'Attributes used but not enabled: '.\implode(', ', $gap['attributes']);
            }
            $io->error(\array_merge([\sprintf('Config "%s"', $name)], $lines));
        }

        foreach ($unknown as $name => $config) {
            $io->error(\sprintf('Config "%s": markup without a Sulu 3.1 key, lost when edited: %s', $name, \implode(', ', \array_keys($config['unknown']))));
        }

        return true;
    }

    /**
     * @return array<string, array{tags: array<string, true>, attributes?: array<string, true>}>
     */
    private function suggestedConfigs(ContentAuditor $auditor): array
    {
        $configs = [];
        foreach ($auditor->getRequiredKeys() as $name => $keys) {
            $config = ['tags' => \array_fill_keys($keys['tags'], true)];
            if ([] !== $keys['attributes']) {
                $config['attributes'] = \array_fill_keys($keys['attributes'], true);
            }
            $configs[$name] = $config;
        }

        return $configs;
    }

    /**
     * @return list<class-string<DimensionContentInterface&TemplateInterface>>
     */
    private function templateEntityClasses(): array
    {
        $classes = [];
        foreach ($this->entityManager->getMetadataFactory()->getAllMetadata() as $metadata) {
            $reflection = $metadata->getReflectionClass();
            if (!$metadata->isMappedSuperclass
                && !$reflection->isAbstract()
                && $reflection->implementsInterface(TemplateInterface::class)
                && $reflection->implementsInterface(DimensionContentInterface::class)
            ) {
                /** @var class-string<DimensionContentInterface&TemplateInterface> $class */
                $class = $metadata->getName();
                $classes[] = $class;
            }
        }

        return $classes;
    }

    /**
     * @return array<string, FormMetadata>
     */
    private function forms(string $templateType): array
    {
        $metadata = $this->formMetadataProvider->getMetadata($templateType, self::METADATA_LOCALE, []);

        return $metadata instanceof TypedFormMetadata ? $metadata->getForms() : [];
    }

    /**
     * @return array<string, FormMetadata>
     */
    private function globalBlocks(): array
    {
        try {
            $metadata = $this->formMetadataProvider->getMetadata(self::GLOBAL_BLOCKS_KEY, self::METADATA_LOCALE, ['ignore_global_blocks' => true]);
        } catch (MetadataNotFoundException) {
            // The project defines no global block.
            return [];
        }

        return $metadata instanceof TypedFormMetadata ? $metadata->getForms() : [];
    }

    /**
     * @return array<mixed>|null
     */
    private function readTarget(string $path): ?array
    {
        if (!\is_file($path)) {
            return null;
        }

        try {
            $parsed = Yaml::parseFile($path);
        } catch (ParseException) {
            return null;
        }

        return \is_array($parsed) ? $parsed : null;
    }
}
