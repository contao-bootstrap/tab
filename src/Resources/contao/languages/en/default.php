<?php

declare(strict_types=1);

// Labels
$GLOBALS['TL_LANG']['CTE']['bootstrap_tabs'] = 'Tab elements';

// content elements
$GLOBALS['TL_LANG']['CTE']['bs_tab_start'][0]     = 'Tab Start';
$GLOBALS['TL_LANG']['CTE']['bs_tab_start'][1]     = 'Starts a Tab element.';
$GLOBALS['TL_LANG']['CTE']['bs_tab_separator'][0] = 'Tab separator';
$GLOBALS['TL_LANG']['CTE']['bs_tab_separator'][1] = 'Part element to separate parts of a Bootstrap Carousel';
$GLOBALS['TL_LANG']['CTE']['bs_tab_end'][0]       = 'Tab end';
$GLOBALS['TL_LANG']['CTE']['bs_tab_end'][1]       = 'End-element of the Bootstrap Tab';

$GLOBALS['TL_LANG']['ERR']['bsTabParentMissing'] = 'Parent tab is not configured.';
$GLOBALS['TL_LANG']['CTE']['bs_tab_wrapper'][0]  = 'Tabs';
$GLOBALS['TL_LANG']['CTE']['bs_tab_wrapper'][1]  = 'Tab component with nested tabs.';
$GLOBALS['TL_LANG']['CTE']['bs_tab_dropdown'][0] = 'Tab dropdown';
$GLOBALS['TL_LANG']['CTE']['bs_tab_dropdown'][1] = 'Dropdown menu inside the tab navigation.';
$GLOBALS['TL_LANG']['CTE']['bs_tab_pane'][0]     = 'Tab';
$GLOBALS['TL_LANG']['CTE']['bs_tab_pane'][1]     = 'A single tab with its own content.';

$GLOBALS['TL_LANG']['MSC']['bs_tab_not_migratable']           = 'Not migratable: %d tabs, %d sections';
$GLOBALS['TL_LANG']['MSC']['bs_tab_not_migratable_structure'] = 'Not migratable: hidden, protected or scheduled tab elements, overlapping areas, ambiguous sorting or too long values';

$GLOBALS['TL_LANG']['MSC']['bs_tab_start']                         = 'Start';
$GLOBALS['TL_LANG']['MSC']['bs_tab_hint_empty_dropdown']           = 'Dropdown "%s" contains no visible tabs';
$GLOBALS['TL_LANG']['MSC']['bs_tab_hint_multiple_start']           = 'Multiple start tabs - only the first one is used';
$GLOBALS['TL_LANG']['MSC']['bs_tab_hint_start_in_hidden_dropdown'] = 'The start tab is inside an invisible dropdown';
