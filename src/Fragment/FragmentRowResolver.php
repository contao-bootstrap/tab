<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Fragment;

use Contao\ContentModel;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\ContaoFramework;

/** Resolves the content model (row) of a content element fragment. */
final class FragmentRowResolver
{
    public function __construct(private readonly ContaoFramework $framework)
    {
    }

    /** Returns the model of the fragment, either inline or loaded by its id. */
    public function model(ContentElementReference $fragment): ContentModel|null
    {
        $model = $fragment->getContentModel();

        if (! $model instanceof ContentModel) {
            $model = $this->framework->getAdapter(ContentModel::class)->findById($model);
        }

        return $model instanceof ContentModel ? $model : null;
    }

    /** @return array<string, mixed> */
    public function row(ContentElementReference $fragment): array
    {
        return $this->model($fragment)?->row() ?? [];
    }
}
