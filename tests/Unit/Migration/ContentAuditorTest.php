<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Tests\Unit\Migration;

use Akawaka\SuluMultiCKEditorBundle\Migration\ContentAuditor;
use Akawaka\SuluMultiCKEditorBundle\Migration\HtmlFeatureDetector;
use Akawaka\SuluMultiCKEditorBundle\Migration\TextEditorValueCollector;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;

final class ContentAuditorTest extends TestCase
{
    public function testGroupsUsedKeysByConfigWithTheirLocations(): void
    {
        $auditor = new ContentAuditor(new HtmlFeatureDetector(), new TextEditorValueCollector());
        $form = $this->form(['body' => 'rich', 'intro' => 'minimal']);

        $auditor->addContent('page 1 en draft', $form, ['body' => '<h1>a</h1><blockquote><p>b</p></blockquote>', 'intro' => '<p><strong>c</strong></p>']);
        $auditor->addContent('page 2 en live', $form, ['body' => '<p style="text-align:center;">d</p><div>e</div>']);

        self::assertSame([
            'minimal' => [
                'values' => 1,
                'tags' => ['strong' => ['page 1 en draft intro']],
                'attributes' => [],
                'unknown' => [],
            ],
            'rich' => [
                'values' => 2,
                'tags' => ['blockquote' => ['page 1 en draft body'], 'h1' => ['page 1 en draft body']],
                'attributes' => ['style' => ['page 2 en live body']],
                'unknown' => ['<div>' => ['page 2 en live body']],
            ],
        ], $auditor->getReport());
    }

    public function testRequiredKeysListEveryConfigEvenWithoutMarkup(): void
    {
        $auditor = new ContentAuditor(new HtmlFeatureDetector(), new TextEditorValueCollector());
        $form = $this->form(['body' => 'rich', 'intro' => 'minimal']);

        $auditor->addContent('page 1 en draft', $form, ['body' => '<p><u>a</u></p>', 'intro' => '<p>b</p>']);

        self::assertSame([
            'minimal' => ['tags' => [], 'attributes' => []],
            'rich' => ['tags' => ['u'], 'attributes' => []],
        ], $auditor->getRequiredKeys());
    }

    public function testKeepsAtMostTheGivenNumberOfLocationsPerKey(): void
    {
        $auditor = new ContentAuditor(new HtmlFeatureDetector(), new TextEditorValueCollector(), 2);
        $form = $this->form(['body' => 'rich']);

        foreach ([1, 2, 3] as $id) {
            $auditor->addContent('page '.$id, $form, ['body' => '<hr>']);
        }

        $report = $auditor->getReport();
        self::assertSame(3, $report['rich']['values']);
        self::assertSame(['page 1 body', 'page 2 body'], $report['rich']['tags']['hr']);
    }

    /**
     * @param array<string, string> $fields field name => config
     */
    private function form(array $fields): FormMetadata
    {
        $form = new FormMetadata();
        $form->setKey('default');
        foreach ($fields as $name => $config) {
            $field = new FieldMetadata($name);
            $field->setType('configurable_text_editor');
            $option = new OptionMetadata();
            $option->setName('config');
            $option->setType(OptionMetadata::TYPE_STRING);
            $option->setValue($config);
            $field->addOption($option);
            $form->addItem($field);
        }

        return $form;
    }
}
