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

use function substr_count;

final class TabSchemaTemplateTest extends TestCase
{
    public function testStartBadgeIsTranslatedInsideMacro(): void
    {
        $pane = ['id' => 1, 'kind' => 'pane', 'title' => 'A', 'start' => true, 'children' => [], 'fragments' => []];

        $html = $this->render([$pane], 1, ['A']);

        self::assertStringContainsString('<span class="bs-preview-badge">Begin</span>', $html);
        self::assertStringNotContainsString('MSC.bs_tab_start', $html);
    }

    public function testStartButtonsCarryStartMarker(): void
    {
        $first    = ['id' => 1, 'kind' => 'pane', 'title' => 'A', 'start' => false, 'children' => [], 'fragments' => []];
        $start    = ['id' => 3, 'kind' => 'pane', 'title' => 'C', 'start' => true, 'children' => [], 'fragments' => []];
        $dropdown = [
            'id'        => 2,
            'kind'      => 'dropdown',
            'title'     => 'D',
            'start'     => true,
            'children'  => [$start],
            'fragments' => [],
        ];

        $html = $this->render([$first, $dropdown], 3, ['D', 'C'], true);

        self::assertMatchesRegularExpression('/<button[^>]*data-bs-preview-dropdown="2"[^>]*data-bs-preview-start/', $html);
        self::assertMatchesRegularExpression(
            '/<button[^>]*role="tab"[^>]*data-bs-preview-pane="3"[^>]*data-bs-preview-start/',
            $html,
        );
        self::assertDoesNotMatchRegularExpression('/data-bs-preview-pane="1"[^>]*data-bs-preview-start/', $html);
        self::assertSame(2, substr_count($html, 'data-bs-preview-start'));
    }

    public function testStaticDropdownShowsTheSelectedPaneWithoutMenu(): void
    {
        $html = $this->render($this->dropdownWithShownPane(), 3, ['D', 'C & E']);

        self::assertMatchesRegularExpression(
            '/data-bs-preview-dropdown="2"[^>]*>D<span class="bs-preview-tab-selection"> › C &amp; E<\/span> ▾/',
            $html,
        );
        self::assertStringNotContainsString('data-bs-preview-subnav', $html);
        self::assertStringNotContainsString('bs-preview-tabs-path', $html);
    }

    public function testInteractiveDropdownRendersItsMenuHidden(): void
    {
        $html = $this->render($this->dropdownWithShownPane(), 3, ['D', 'C & E'], true);

        self::assertMatchesRegularExpression('/<div[^>]*data-bs-preview-subnav="2" hidden>/', $html);
        self::assertStringContainsString('<span class="bs-preview-tab-selection"> › C &amp; E</span>', $html);
    }

    public function testDropdownWithoutShownPaneHasAnEmptySelection(): void
    {
        $html = $this->render($this->dropdownWithShownPane(), 1, ['A']);

        self::assertStringContainsString('<span class="bs-preview-tab-selection"></span> ▾', $html);
    }

    public function testStaticSchemaRendersOnlyTheShownPane(): void
    {
        $html = $this->render($this->twoPanes(), 1, ['A']);

        self::assertSame(1, substr_count($html, 'class="bs-preview-tabs-pane"'));
        self::assertStringNotContainsString('<div class="bs-preview-tabs-pane" data-bs-preview-pane="2"', $html);
    }

    public function testRenderAllPanesRendersTheOtherPanesHidden(): void
    {
        $html = $this->render($this->twoPanes(), 1, ['A'], renderAllPanes: true);

        self::assertMatchesRegularExpression('/<div class="bs-preview-tabs-pane" data-bs-preview-pane="1">/', $html);
        self::assertMatchesRegularExpression('/<div class="bs-preview-tabs-pane" data-bs-preview-pane="2" hidden>/', $html);
    }

    public function testDecodedTitlesAreEscapedOnce(): void
    {
        $pane = ['id' => 1, 'kind' => 'pane', 'title' => 'A & B', 'start' => false, 'children' => [], 'fragments' => []];

        $html = $this->render([$pane], 1, ['A & B'], false, 'Tabs & more');

        self::assertStringContainsString('A &amp; B</button>', $html);
        self::assertStringContainsString('Tabs &amp; more', $html);
        self::assertStringNotContainsString('&amp;amp;', $html);
    }

    /** @return list<array<string, mixed>> */
    private function dropdownWithShownPane(): array
    {
        $pane = ['id' => 3, 'kind' => 'pane', 'title' => 'C & E', 'start' => false, 'children' => [], 'fragments' => []];

        return [
            ['id' => 1, 'kind' => 'pane', 'title' => 'A', 'start' => false, 'children' => [], 'fragments' => []],
            ['id' => 2, 'kind' => 'dropdown', 'title' => 'D', 'start' => false, 'children' => [$pane], 'fragments' => []],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function twoPanes(): array
    {
        return [
            ['id' => 1, 'kind' => 'pane', 'title' => 'A', 'start' => false, 'children' => [], 'fragments' => []],
            ['id' => 2, 'kind' => 'pane', 'title' => 'B', 'start' => false, 'children' => [], 'fragments' => []],
        ];
    }

    /**
     * @param list<array<string, mixed>> $entries
     * @param list<string>               $path
     */
    private function render(
        array $entries,
        int $shownId,
        array $path,
        bool $interactive = false,
        string $title = 'T',
        bool $renderAllPanes = false,
    ): string {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['MSC.bs_tab_start' => 'Begin'], 'en', 'contao_default');

        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../src/Resources/contao/templates/twig', 'Contao');

        $twig = new Environment($loader);
        $twig->addExtension(new TranslationExtension($translator));
        $twig->addFunction(new TwigFunction('bs_tab_preview_content', static fn (): string => ''));

        return $twig->render(
            '@Contao/backend/tab_schema.html.twig',
            [
                'title'               => $title,
                'color'               => 'red',
                'hints'               => [],
                'entries'             => $entries,
                'shownId'             => $shownId,
                'path'                => $path,
                'preview_interactive' => $interactive,
                'render_all_panes'    => $renderAllPanes,
                'navPosition'         => 'before',
                'vertical'            => false,
            ],
        );
    }
}
