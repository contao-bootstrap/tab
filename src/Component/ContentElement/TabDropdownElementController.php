<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use ContaoBootstrap\Core\Attribute\AsPreviewContainer;
use Override;
use Symfony\Component\HttpFoundation\Response;

/** @psalm-suppress PropertyNotSetInConstructor */
#[AsPreviewContainer('bs_tab_dropdown')]
#[AsContentElement('bs_tab_dropdown', 'bootstrap_tabs', nestedFragments: ['allowedTypes' => ['bs_tab_pane']])]
final class TabDropdownElementController extends AbstractTabWildcardElementController
{
    #[Override]
    protected function getTitle(ContentModel $model): string
    {
        return (string) $model->bs_tab_title;
    }

    /** {@inheritDoc} */
    #[Override]
    protected function getHints(ContentModel $model): array
    {
        return $this->hints->forDropdown((int) $model->id, $this->getTitle($model));
    }

    /**
     * The child view of the tab wrapper shows a single pane of the dropdown preview, so every pane is rendered.
     */
    #[Override]
    protected function rendersAllPanes(): bool
    {
        return true;
    }

    #[Override]
    protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        return $template->getResponse();
    }
}
