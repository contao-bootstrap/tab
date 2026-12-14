<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Twig\FragmentTemplate;
use ContaoBootstrap\Core\Helper\ColorRotate;
use ContaoBootstrap\Core\Preview\PreviewMode;
use ContaoBootstrap\Tab\Preview\PlainText;
use ContaoBootstrap\Tab\Preview\TabHints;
use ContaoBootstrap\Tab\Preview\TabSchemaBuilder;
use Netzmacht\Contao\Toolkit\View\Assets\AssetsManager;
use Override;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function is_iterable;

/**
 * Base of the tab elements. The backend view renders the schema preview, or the wildcard if the schema is disabled.
 *
 * @psalm-import-type Hint from TabHints
 * @psalm-suppress PropertyNotSetInConstructor
 */
abstract class AbstractTabWildcardElementController extends AbstractContentElementController
{
    public function __construct(
        private readonly ColorRotate $colorRotate,
        private readonly PreviewMode $previewMode,
        protected readonly TabSchemaBuilder $schemaBuilder,
        protected readonly TabHints $hints,
        private readonly AssetsManager $assetsManager,
    ) {
    }

    abstract protected function getTitle(ContentModel $model): string;

    abstract protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response;

    /**
     * @return list<Hint>
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function getHints(ContentModel $model): array
    {
        return [];
    }

    /**
     * Whether the schema renders the content of every pane, not only the shown one. Without the interactive preview
     * the other panes are rendered hidden.
     */
    protected function rendersAllPanes(): bool
    {
        return false;
    }

    /** Renders the schema of the nested panes and dropdowns. */
    protected function getSchemaResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        $template->setName('backend/tab_schema');

        foreach ($this->schemaBuilder->build($this->nestedFragments($template)) as $key => $value) {
            $template->set($key, $value);
        }

        $this->configureLayout($template, $model);

        return $template->getResponse();
    }

    /**
     * Sets the navigation position and orientation of the schema.
     *
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function configureLayout(FragmentTemplate $template, ContentModel $model): void
    {
        $template->set('navPosition', 'before');
        $template->set('vertical', false);
    }

    #[Override]
    final protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        if (! $this->isBackendScope($request)) {
            return $this->getFrontendResponse($template, $model);
        }

        $hints = $this->getHints($model);

        // Titles are stored input encoded. Decode them, the templates escape the output.
        $template->set('title', PlainText::fromInputEncoded($this->getTitle($model)));
        $template->set('color', $this->colorRotate->getColor('ce:' . $model->id));
        $template->set('hints', $hints);

        if (! $this->previewMode->isSchemaEnabled()) {
            $template->setName('backend/tab_wildcard');

            if ($hints !== []) {
                $this->addStylesheets();
            }

            return $template->getResponse();
        }

        $this->addStylesheets();

        $template->set('preview_interactive', $this->previewMode->isInteractive());
        $template->set('render_all_panes', $this->rendersAllPanes());

        return $this->getSchemaResponse($template, $model);
    }

    private function addStylesheets(): void
    {
        $this->assetsManager->addStylesheets(
            ['contao_bootstrap_core::css/preview.css', 'contao_bootstrap_tab::css/preview.css'],
        );
    }

    /** @return list<ContentElementReference> */
    protected function nestedFragments(FragmentTemplate $template): array
    {
        $fragments = $template->get('nested_fragments');
        $result    = [];

        foreach (is_iterable($fragments) ? $fragments : [] as $fragment) {
            if (! $fragment instanceof ContentElementReference) {
                continue;
            }

            $result[] = $fragment;
        }

        return $result;
    }
}
