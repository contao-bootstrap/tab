<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\View\Tab;

use Contao\CoreBundle\String\HtmlAttributes;
use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Item\NavItem;
use ContaoBootstrap\Tab\View\Tab\Navigation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Extension\EscaperExtension;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\TwigFilter;
use Twig\TwigFunction;

use function assert;
use function class_exists;
use function is_string;
use function ob_get_clean;
use function ob_start;
use function preg_replace;
use function trim;

/**
 * Compares the markup of the nested navigation and pane templates with the legacy templates.
 */
final class NavigationMarkupRegressionTest extends TestCase
{
    private const TEMPLATES = __DIR__ . '/../../../src/Resources/contao/templates';

    public function testNavigationMarkupEqualsLegacyTemplate(): void
    {
        $navigation = $this->navigation();

        self::assertSame(
            $this->normalize($this->renderLegacy($navigation, 'nav-pills')),
            $this->normalize($this->renderTwig($navigation, 'nav-pills')),
        );
    }

    public function testNavigationMarkupEqualsLegacyTemplateWithDefaultClass(): void
    {
        $navigation = $this->navigation();

        self::assertSame(
            $this->normalize($this->renderLegacy($navigation, '')),
            $this->normalize($this->renderTwig($navigation, '')),
        );
    }

    public function testInputEncodedTitleIsNotEncodedTwice(): void
    {
        $html = $this->renderTwig($this->navigation(), '');

        self::assertStringContainsString('Preise &#40;netto&#41;', $html);
        self::assertStringNotContainsString('&amp;#40;', $html);
    }

    /** @return iterable<string, array{0: bool, 1: bool}> */
    public static function paneStates(): iterable
    {
        yield 'active with fade' => [true, true];
        yield 'active without fade' => [true, false];
        yield 'inactive with fade' => [false, true];
        yield 'inactive without fade' => [false, false];
    }

    #[DataProvider('paneStates')]
    public function testPaneMarkupEqualsLegacySeparator(bool $active, bool $fade): void
    {
        $item = new NavItem('Tab', $active, 'tab-1', 'tab-1-tab');

        // The legacy separator closes the previous pane, the new pane closes itself.
        $legacy = (string) preg_replace('#^\s*</div>#', '', $this->renderLegacySeparator($item, $fade));
        $new    = (string) preg_replace('#</div>\s*$#', '', $this->renderPane($item, $fade));

        self::assertSame($this->normalize($legacy), $this->normalize($new));
    }

    private function navigation(): Navigation
    {
        $dropdown = new Dropdown('More', false, 'more-1', 'more-1-tab');
        $dropdown->addItem(new NavItem('Child A', false, 'child-a-1', 'child-a-1-tab'));
        $dropdown->addItem(new NavItem('Child B', true, 'child-b-1', 'child-b-1-tab'));

        $navigation = new Navigation();
        $navigation->addItem(new NavItem('Preise &#40;netto&#41;', false, 'preise-netto-1', 'preise-netto-1-tab'));
        $navigation->addItem($dropdown);
        $navigation->addItem(new NavItem('Last', false, 'last-1', 'last-1-tab'));

        return $navigation;
    }

    private function renderTwig(Navigation $navigation, string $navClass): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(self::TEMPLATES . '/twig', 'Contao');

        $twig = new Environment($loader);
        // Contao's filter replaces insert tags and keeps the input encoded value as it is.
        $twig->addFilter(
            new TwigFilter('insert_tag_raw', static fn (string $value): string => $value, ['is_safe' => ['html']]),
        );

        return $twig->render(
            '@Contao/component/_bs_tab_nav.html.twig',
            ['navigation' => $navigation, 'navClass' => $navClass],
        );
    }

    private function renderPane(NavItem $item, bool $fade): string
    {
        $loader = new FilesystemLoader();
        $loader->addPath(self::TEMPLATES . '/twig', 'Contao');

        $twig = new Environment($loader);
        // The escaper runtime exists since Twig 3.10, Contao 5.3 allows Twig 3.8.
        if (class_exists(EscaperRuntime::class)) {
            $twig->getRuntime(EscaperRuntime::class)->addSafeClass(HtmlAttributes::class, ['html']);
        } else {
            $twig->getExtension(EscaperExtension::class)->addSafeClass(HtmlAttributes::class, ['html']);
        }
        $twig->addFunction(
            new TwigFunction(
                'attrs',
                static fn (HtmlAttributes|iterable|string|null $attributes = null): HtmlAttributes => new HtmlAttributes(
                    $attributes,
                ),
            ),
        );
        $twig->addFunction(new TwigFunction('content_element', static fn (): string => ''));

        return $twig->render(
            '@Contao/content_element/bs_tab_pane.html.twig',
            [
                'properties'       => [
                    'tab_fade'       => $fade,
                    'tab_active'     => $item->active(),
                    'tab_css_id'     => $item->cssId(),
                    'tab_nav_css_id' => $item->navCssId(),
                ],
                'nested_fragments' => [],
            ],
        );
    }

    private function renderLegacySeparator(NavItem $item, bool $fade): string
    {
        // Mirrors TabSeparatorElementController: " fade", extended by " show" for the active item.
        $fadeClass = $fade ? ($item->active() ? ' fade show' : ' fade') : '';

        $template = new class ($item, $fadeClass) {
            public function __construct(public readonly NavItem $currentItem, public readonly string $fade)
            {
            }

            public function render(string $file): string
            {
                ob_start();
                include $file;
                $output = ob_get_clean();
                assert(is_string($output));

                return $output;
            }
        };

        return $template->render(self::TEMPLATES . '/elements/ce_bs_tab_separator.html5');
    }

    private function renderLegacy(Navigation $navigation, string $navClass): string
    {
        $template = new class ($navigation, $navClass) {
            public function __construct(public readonly Navigation $navigation, public readonly string $navClass)
            {
            }

            public function render(string $file): string
            {
                ob_start();
                include $file;
                $output = ob_get_clean();
                assert(is_string($output));

                return $output;
            }
        };

        return $template->render(self::TEMPLATES . '/navigation/bs_tab_nav.html5');
    }

    private function normalize(string $html): string
    {
        $html = (string) preg_replace('/\s+/', ' ', $html);
        $html = (string) preg_replace('/\s*(<|>)\s*/', '$1', $html);

        return trim($html);
    }
}
