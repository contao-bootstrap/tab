<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\CoreBundle\Twig\FragmentTemplate;
use ContaoBootstrap\Core\Helper\ColorRotate;
use ContaoBootstrap\Core\Preview\PreviewMode;
use ContaoBootstrap\Tab\Component\ContentElement\TabDropdownElementController;
use ContaoBootstrap\Tab\Preview\TabHints;
use ContaoBootstrap\Tab\Preview\TabSchemaBuilder;
use ContaoBootstrap\Tab\Preview\TabTreeSource;
use Netzmacht\Contao\Toolkit\View\Assets\AssetsManager;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\AttributesRequestMatcher;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

final class TabDropdownElementControllerTest extends TestCase
{
    public function testWildcardWithHintsAddsPreviewStylesheets(): void
    {
        $assetsManager = $this->createMock(AssetsManager::class);
        $assetsManager
            ->expects(self::once())
            ->method('addStylesheets')
            ->with(['contao_bootstrap_core::css/preview.css', 'contao_bootstrap_tab::css/preview.css']);

        $template = $this->renderWildcard($assetsManager, 'Preise &#40;netto&#41;');

        self::assertSame('backend/tab_wildcard', $template->getName());
        self::assertSame('Preise (netto)', $template->get('title'));
        self::assertSame(
            [['key' => TabHints::EMPTY_DROPDOWN, 'args' => ['Preise (netto)']]],
            $template->get('hints'),
        );
    }

    public function testWildcardWithoutHintsAddsNoStylesheets(): void
    {
        $assetsManager = $this->createMock(AssetsManager::class);
        $assetsManager->expects(self::never())->method('addStylesheets');

        $pane     = ['id' => 2, 'type' => 'bs_tab_pane', 'title' => 'A', 'published' => true, 'start' => false];
        $template = $this->renderWildcard($assetsManager, 'More', [[...$pane, 'children' => []]]);

        self::assertSame([], $template->get('hints'));
    }

    public function testSchemaRendersAllPanes(): void
    {
        $template = $this->renderWildcard(self::createStub(AssetsManager::class), 'More', schemaEnabled: true);

        self::assertSame('backend/tab_schema', $template->getName());
        self::assertTrue($template->get('render_all_panes'));
    }

    /** @param list<array<string, mixed>> $children */
    private function renderWildcard(
        AssetsManager $assetsManager,
        string $title,
        array $children = [],
        bool $schemaEnabled = false,
    ): FragmentTemplate {
        $treeSource = self::createStub(TabTreeSource::class);
        $treeSource->method('children')->willReturn($children);

        $previewMode = self::createStub(PreviewMode::class);
        $previewMode->method('isSchemaEnabled')->willReturn($schemaEnabled);

        $controller = new TabDropdownElementController(
            new ColorRotate(),
            $previewMode,
            new TabSchemaBuilder(self::createStub(ContaoFramework::class)),
            new TabHints($treeSource),
            $assetsManager,
        );

        $requestStack = new RequestStack();
        $container    = new Container();
        $container->set('request_stack', $requestStack);
        $container->set(
            'contao.routing.scope_matcher',
            new ScopeMatcher(
                new AttributesRequestMatcher(['_scope' => 'backend']),
                new AttributesRequestMatcher(['_scope' => 'frontend']),
                $requestStack,
            ),
        );
        $controller->setContainer($container);

        $model = self::createStub(ContentModel::class);
        $model->method('__get')->willReturnMap([['id', '42'], ['bs_tab_title', $title]]);

        $template = new FragmentTemplate(
            'content_element/bs_tab_dropdown',
            static fn (FragmentTemplate $template, Response|null $response): Response => $response ?? new Response(),
        );

        $template->set('nested_fragments', []);

        $request = new Request(attributes: ['_scope' => 'backend']);

        (new ReflectionMethod($controller, 'getResponse'))->invoke($controller, $template, $model, $request);

        return $template;
    }
}
