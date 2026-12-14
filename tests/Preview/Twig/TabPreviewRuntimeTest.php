<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Preview\Twig;

use Contao\ContentModel;
use Contao\Controller;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Twig\Runtime\FragmentRuntime;
use ContaoBootstrap\Core\Preview\PreviewContainerRegistry;
use ContaoBootstrap\Core\Preview\SchemaDepth;
use ContaoBootstrap\Core\View\Twig\PreviewRuntime;
use ContaoBootstrap\Tab\Preview\Twig\TabPreviewRuntime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(TabPreviewRuntime::class)]
final class TabPreviewRuntimeTest extends TestCase
{
    public function testElementsAreRenderedWithTheirBackendPreview(): void
    {
        $runtime = $this->createRuntime(1);

        self::assertSame(
            '<div class="bs-preview-tab-element"><p>Rendered text</p></div>',
            $runtime->renderContent($this->fragment('text')),
        );
    }

    public function testContainersAreRenderedAsSchemaByTheCoreBundle(): void
    {
        $runtime = $this->createRuntime(2);

        self::assertSame('<p>Rendered bs_grid_wrapper</p>', $runtime->renderContent($this->fragment('bs_grid_wrapper')));
    }

    public function testContainersBeyondTheDepthAreSummarized(): void
    {
        $runtime = $this->createRuntime(1);

        self::assertSame('leaf bs_grid_wrapper', $runtime->renderContent($this->fragment('bs_grid_wrapper')));
    }

    private function createRuntime(int $maxDepth): TabPreviewRuntime
    {
        $controller = $this->createStub(Adapter::class);
        $controller
            ->method('__call')
            ->willReturnCallback(
                static function (string $method, array $arguments): string {
                    self::assertSame('getContentElement', $method);
                    self::assertInstanceOf(ContentElementReference::class, $arguments[0]);
                    $model = $arguments[0]->getContentModel();
                    self::assertInstanceOf(ContentModel::class, $model);

                    return $model->type === 'text' ? '<p>Rendered text</p>' : '<p>Rendered ' . $model->type . '</p>';
                },
            );

        $framework = $this->createStub(ContaoFramework::class);
        $framework->method('getAdapter')->willReturnMap([[Controller::class, $controller]]);

        $fragmentRuntime = new FragmentRuntime($framework);
        $containers      = new PreviewContainerRegistry(['bs_grid_wrapper']);
        $twig            = new Environment(
            new ArrayLoader(['@Contao/backend/bs_preview_leaf.html.twig' => 'leaf {{ type }}']),
        );

        return new TabPreviewRuntime(
            $fragmentRuntime,
            new PreviewRuntime(
                $fragmentRuntime,
                $containers,
                new SchemaDepth($maxDepth),
                $this->createStub(TranslatorInterface::class),
                $twig,
            ),
            $containers,
        );
    }

    private function fragment(string $type): ContentElementReference
    {
        $model = $this->createStub(ContentModel::class);
        $model->method('__get')->willReturnMap([['type', $type], ['id', 5]]);
        $model->method('row')->willReturn(['type' => $type, 'id' => 5]);

        return new ContentElementReference($model, 'main', [], true);
    }
}
