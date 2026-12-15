<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use ContaoBootstrap\Core\Attribute\AsPreviewContainer;
use ContaoBootstrap\Core\Helper\ColorRotate;
use ContaoBootstrap\Core\Preview\PreviewMode;
use ContaoBootstrap\Grid\GridIterator;
use ContaoBootstrap\Grid\GridProvider;
use ContaoBootstrap\Tab\Preview\TabHints;
use ContaoBootstrap\Tab\Preview\TabSchemaBuilder;
use ContaoBootstrap\Tab\View\Tab\NestedNavigationBuilder;
use Netzmacht\Contao\Toolkit\View\Assets\AssetsManager;
use Override;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** @psalm-suppress PropertyNotSetInConstructor */
#[AsPreviewContainer('bs_tab_wrapper')]
#[AsContentElement('bs_tab_wrapper', 'bootstrap_tabs', nestedFragments: [
    'allowedTypes' => ['bs_tab_pane', 'bs_tab_dropdown'],
])]
final class TabWrapperElementController extends AbstractTabWildcardElementController
{
    public function __construct(
        ColorRotate $colorRotate,
        PreviewMode $previewMode,
        TabSchemaBuilder $schemaBuilder,
        TabHints $hints,
        AssetsManager $assetsManager,
        private readonly NestedNavigationBuilder $navigationBuilder,
        private readonly GridProvider|null $gridProvider,
    ) {
        parent::__construct($colorRotate, $previewMode, $schemaBuilder, $hints, $assetsManager);
    }

    #[Override]
    protected function getTitle(ContentModel $model): string
    {
        return (string) $model->bs_tab_name;
    }

    /** {@inheritDoc} */
    #[Override]
    protected function getHints(ContentModel $model): array
    {
        return $this->hints->forElement((int) $model->id);
    }

    #[Override]
    protected function configureLayout(FragmentTemplate $template, ContentModel $model): void
    {
        $template->set('navPosition', $model->bs_tab_nav_position === 'after' ? 'after' : 'before');
        $template->set('vertical', (bool) $model->bs_grid);
    }

    #[Override]
    protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        $navPosition = $model->bs_tab_nav_position === 'after' ? 'after' : 'before';

        $template->set(
            'navigation',
            $this->navigationBuilder->build(
                (int) $model->id,
                $template->get('nested_fragments') ?? [],
                (bool) $model->bs_tab_fade,
            ),
        );
        $template->set('navClass', $model->bs_tab_nav_class ?: 'nav-tabs');
        $template->set('navPosition', $navPosition);
        $template->set('contentClass', (string) $model->bs_tab_content_class);

        $columns = $this->gridColumns($model);
        $template->set('gridRow', $columns['row']);
        $template->set('gridFirst', $columns['first']);
        $template->set('gridSecond', $columns['second']);

        return $template->getResponse();
    }

    /**
     * Resolve the grid classes. The first column is the one printed first (navigation when it is placed before the
     * content, otherwise the content), the template decides what goes where.
     *
     * @return array{row: string|null, first: string|null, second: string|null}
     */
    private function gridColumns(ContentModel $model): array
    {
        $none = ['row' => null, 'first' => null, 'second' => null];
        $grid = $this->gridIterator($model);

        if ($grid === null) {
            return $none;
        }

        $grid->rewind();

        $columns = ['row' => $grid->row(), 'first' => $grid->current(), 'second' => null];

        $grid->next();
        $columns['second'] = $grid->current();

        return $columns;
    }

    private function gridIterator(ContentModel $model): GridIterator|null
    {
        if (! $this->gridProvider || ! $model->bs_grid) {
            return null;
        }

        try {
            return $this->gridProvider->getIterator('ce:' . $model->id, (int) $model->bs_grid);
        } catch (RuntimeException) {
            return null;
        }
    }
}
