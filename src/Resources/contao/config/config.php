<?php

declare(strict_types=1);

use Contao\System;

// Wrapper settings of the legacy flat elements
if (System::getContainer()->getParameter('contao_bootstrap.tab.enable_legacy_elements') === true) {
    $GLOBALS['TL_WRAPPERS']['start'][]     = 'bs_tab_start';
    $GLOBALS['TL_WRAPPERS']['separator'][] = 'bs_tab_separator';
    $GLOBALS['TL_WRAPPERS']['stop'][]      = 'bs_tab_end';
}
