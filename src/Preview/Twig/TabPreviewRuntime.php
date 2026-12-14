<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview\Twig;

use Contao\ContentModel;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Twig\Runtime\FragmentRuntime;
use ContaoBootstrap\Core\Preview\PreviewContainerRegistry;
use ContaoBootstrap\Core\View\Twig\PreviewRuntime;
use Twig\Extension\RuntimeExtensionInterface;

use function is_string;
use function strlen;
use function substr;

/**
 * Renders the content of a tab pane in the backend schema. Unlike the grid and accordion schema, which show
 * placeholders, the elements of a pane are rendered with their real backend preview. Nested preview containers
 * (grid, accordion, tabs) are still rendered as schema by the core bundle, which limits the depth.
 */
final class TabPreviewRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        private readonly FragmentRuntime $fragmentRuntime,
        private readonly PreviewRuntime $previewRuntime,
        private readonly PreviewContainerRegistry $containers,
    ) {
    }

    public function renderContent(ContentElementReference $fragment): string
    {
        if ($this->containers->isContainer($this->type($fragment))) {
            return $this->previewRuntime->renderChild($fragment);
        }

        return '<div class="bs-preview-tab-element">' . $this->fragmentRuntime->renderContent($fragment) . '</div>';
    }

    /** Type of the element; without an inlined model only the type from the fragment controller is known. */
    private function type(ContentElementReference $fragment): string
    {
        $model = $fragment->getContentModel();
        $type  = $model instanceof ContentModel ? $model->type : null;

        if (is_string($type) && $type !== '') {
            return $type;
        }

        return substr($fragment->controller, strlen(ContentElementReference::TAG_NAME) + 1);
    }
}
