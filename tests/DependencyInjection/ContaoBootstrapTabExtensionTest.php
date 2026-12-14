<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\DependencyInjection;

use ContaoBootstrap\Tab\Component\ContentElement\TabStartElementController;
use ContaoBootstrap\Tab\DependencyInjection\ContaoBootstrapTabExtension;
use ContaoBootstrap\Tab\EventListener\Dca\ContentFixParentRelationListener;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ContaoBootstrapTabExtensionTest extends TestCase
{
    public function testLoadsLegacyElementsByDefault(): void
    {
        $container = $this->load([]);

        self::assertTrue($container->hasDefinition(TabStartElementController::class));
        self::assertTrue($container->getParameter('contao_bootstrap.tab.enable_legacy_elements'));
        self::assertFalse($container->getParameter('contao_bootstrap.tab.enable_wrapper_migration'));
    }

    public function testSkipsLegacyElementsWhenDisabled(): void
    {
        $container = $this->load([['enable_legacy_elements' => false]]);

        self::assertFalse($container->hasDefinition(TabStartElementController::class));
        self::assertFalse($container->hasDefinition(ContentFixParentRelationListener::class));
        self::assertFalse($container->getParameter('contao_bootstrap.tab.enable_legacy_elements'));
    }

    /** @param list<array<string,mixed>> $configs */
    private function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();

        (new ContaoBootstrapTabExtension())->load($configs, $container);

        return $container;
    }
}
