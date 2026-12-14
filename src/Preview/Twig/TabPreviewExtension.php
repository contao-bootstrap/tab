<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview\Twig;

use Override;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Twig function rendering the content of a tab pane in the backend schema. */
final class TabPreviewExtension extends AbstractExtension
{
    /** {@inheritDoc} */
    #[Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'bs_tab_preview_content',
                [TabPreviewRuntime::class, 'renderContent'],
                ['is_safe' => ['html']],
            ),
        ];
    }
}
