<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\Twig\FragmentTemplate;
use ContaoBootstrap\Core\Helper\ColorRotate;
use Override;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** @psalm-suppress PropertyNotSetInConstructor */
abstract class AbstractTabWildcardElementController extends AbstractContentElementController
{
    public function __construct(private readonly ColorRotate $colorRotate)
    {
    }

    abstract protected function getTitle(ContentModel $model): string;

    abstract protected function getFrontendResponse(FragmentTemplate $template, ContentModel $model): Response;

    #[Override]
    final protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        if (! $this->isBackendScope($request)) {
            return $this->getFrontendResponse($template, $model);
        }

        // Replaced by the schema preview in a later step.
        $template->setName('backend/tab_wildcard');
        $template->set('title', $this->getTitle($model));
        $template->set('color', $this->colorRotate->getColor('ce:' . $model->id));

        return $template->getResponse();
    }
}
