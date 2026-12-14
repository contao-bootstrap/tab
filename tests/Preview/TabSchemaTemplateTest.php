<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Preview;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class TabSchemaTemplateTest extends TestCase
{
    public function testStartBadgeIsTranslatedInsideMacro(): void
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['MSC.bs_tab_start' => 'Begin'], 'en', 'contao_default');

        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../src/Resources/contao/templates/twig', 'Contao');

        $twig = new Environment($loader);
        $twig->addExtension(new TranslationExtension($translator));
        $twig->addFunction(new TwigFunction('bs_preview_child', static fn (): string => ''));

        $pane = ['id' => 1, 'kind' => 'pane', 'title' => 'A', 'start' => true, 'children' => [], 'fragments' => []];

        $html = $twig->render(
            '@Contao/backend/tab_schema.html.twig',
            [
                'title'               => 'T',
                'color'               => 'red',
                'hints'               => [],
                'entries'             => [$pane],
                'shownId'             => 1,
                'path'                => ['A'],
                'preview_interactive' => false,
                'navPosition'         => 'before',
                'vertical'            => false,
            ],
        );

        self::assertStringContainsString('<span class="bs-preview-badge">Begin</span>', $html);
        self::assertStringNotContainsString('MSC.bs_tab_start', $html);
    }
}
