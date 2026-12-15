<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\DependencyInjection;

use Override;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class ContaoBootstrapTabExtension extends Extension
{
    /** {@inheritDoc} */
    #[Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter(
            'contao_bootstrap.tab.enable_wrapper_migration',
            $config['enable_wrapper_migration'],
        );
        $container->setParameter(
            'contao_bootstrap.tab.enable_legacy_elements',
            $config['enable_legacy_elements'],
        );

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));

        $loader->load('config.yaml');
        $loader->load('services.yaml');
        $loader->load('listener.yaml');

        if (! $config['enable_legacy_elements']) {
            return;
        }

        $loader->load('legacy.yaml');
    }
}
