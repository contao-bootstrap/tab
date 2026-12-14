<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Component\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\Model;
use ContaoBootstrap\Core\Helper\ColorRotate;
use ContaoBootstrap\Grid\GridProvider;
use ContaoBootstrap\Tab\Migration\LegacyTabAreaCollector;
use ContaoBootstrap\Tab\View\Tab\TabRegistry;
use Netzmacht\Contao\Toolkit\Data\Model\RepositoryManager;
use Netzmacht\Contao\Toolkit\Response\ResponseTagger;
use Netzmacht\Contao\Toolkit\Routing\RequestScopeMatcher;
use Netzmacht\Contao\Toolkit\View\Template\TemplateRenderer;
use Override;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface as Translator;

use function count;
use function rtrim;

#[AsContentElement('bs_tab_start', 'bootstrap_tabs', 'ce_bs_tab_start')]
final class TabStartElementController extends AbstractTabElementController
{
    /** @SuppressWarnings(PHPMD.ExcessiveParameterList) */
    public function __construct(
        TemplateRenderer $templateRenderer,
        RequestScopeMatcher $scopeMatcher,
        ResponseTagger $responseTagger,
        TokenChecker $tokenChecker,
        Translator $translator,
        ColorRotate $colorRotate,
        TabRegistry $tabRegistry,
        RepositoryManager $repositories,
        GridProvider|null $gridProvider,
        private readonly LegacyTabAreaCollector $areaCollector,
        private readonly bool $migrationEnabled = false,
    ) {
        parent::__construct(
            $templateRenderer,
            $scopeMatcher,
            $responseTagger,
            $tokenChecker,
            $translator,
            $colorRotate,
            $tabRegistry,
            $repositories,
            $gridProvider,
        );
    }

    /** {@inheritDoc} */
    #[Override]
    protected function preGenerate(
        Request $request,
        Model $model,
        string $section,
        array|null $classes = null,
    ): Response|null {
        if (! $this->isBackendRequest($request)) {
            return null;
        }

        return $this->renderContentBackendView(
            $model,
            $this->getIterator($model),
            $this->migrationNotice($model),
        );
    }

    /** {@inheritDoc} */
    #[Override]
    protected function prepareTemplateData(array $data, Request $request, Model $model): array
    {
        $data = parent::prepareTemplateData($data, $request, $model);

        $data['fade']     = $model->bs_tab_fade ? ' fade' : '';
        $data['grid']     = $this->getGridIterator($model);
        $data['navClass'] = $model->bs_tab_nav_class;

        $iterator = $this->getIterator($model);
        if ($iterator) {
            $iterator->rewind();

            $currentItem = $iterator->current();

            $data['navigation']  = $iterator->navigation();
            $data['currentItem'] = $currentItem;

            if ($model->bs_tab_fade && $currentItem && $currentItem->active()) {
                $data['fade'] = rtrim($data['fade'] .= ' show');
            }
        }

        return $data;
    }

    /**
     * Explain why the area won't be migrated to nested elements, if the migration is enabled.
     */
    private function migrationNotice(Model $model): string|null
    {
        if (! $this->migrationEnabled) {
            return null;
        }

        /** @psalm-suppress RedundantCastGivenDocblockType - the id is not guaranteed to be an integer */
        $area = $this->areaCollector->forStart((int) $model->id);
        if ($area === null || $area->isMigratable()) {
            return null;
        }

        if (! $area->wellFormed) {
            return $this->translate('MSC.bs_tab_not_migratable_structure');
        }

        return $this->translate('MSC.bs_tab_not_migratable', [$area->leafCount(), count($area->sections)]);
    }

    #[Override]
    protected function getParent(ContentModel $model): ContentModel|null
    {
        return $model;
    }
}
