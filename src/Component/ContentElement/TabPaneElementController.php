<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Override;
use Symfony\Component\HttpFoundation\Response;

/** @psalm-suppress PropertyNotSetInConstructor */
#[AsContentElement('bs_tab_pane', 'bootstrap_tabs', nestedFragments: true)]
final class TabPaneElementController extends AbstractTabWildcardElementController
{
    #[Override]
    protected function getTitle(ContentModel $model): string
    {
        return (string) $model->bs_tab_title;
    }

    #[Override]
    protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response
    {
        return $template->getResponse();
    }
}
