<?php

declare(strict_types=1);

namespace Akawaka\SuluMultiCKEditorBundle\Tests\Unit\DependencyInjection;

use Akawaka\SuluMultiCKEditorBundle\Command\AuditContentCommand;
use Akawaka\SuluMultiCKEditorBundle\DependencyInjection\MultiEditorExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class MultiEditorExtensionTest extends TestCase
{
    public function testRegistersTheAuditCommandOnSulu3(): void
    {
        $container = new ContainerBuilder();

        (new MultiEditorExtension())->load([], $container);

        self::assertTrue($container->hasDefinition(AuditContentCommand::class));
        self::assertTrue($container->getDefinition(AuditContentCommand::class)->hasTag('console.command'));
    }
}
