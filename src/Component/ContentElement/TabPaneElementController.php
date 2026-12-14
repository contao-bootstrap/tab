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
#[AsPreviewContainer('bs_tab_pane')]
#[AsContentElement('bs_tab_pane', 'bootstrap_tabs', nestedFragments: true)]
final class TabPaneElementController extends AbstractTabWildcardElementController
{
    #[Override]
    protected function getTitle(ContentModel $model): string
    {
        return (string) $model->bs_tab_title;
    }

    #[Override]
    protected function getSchemaResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        $template->setName('backend/tab_pane_schema');
        $template->set('start', (bool) $model->bs_tab_active);
        $template->set('children', $this->nestedFragments($template));

        return $template->getResponse();
    }

    #[Override]
    protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        return $template->getResponse();
    }
}
