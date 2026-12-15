Changelog
=========

Unreleased
----------

### Added

 - New content elements `bs_tab_wrapper`, `bs_tab_dropdown` and `bs_tab_pane`. Tabs are created as nested elements
   instead of start, separator and end elements.
 - Bundle configuration option `enable_legacy_elements` (default: `true`) to disable the legacy content elements.
 - The children of the panes in the backend schema (`backend/tab_schema`, `backend/tab_pane_schema`) are rendered in
   the `pane_child` block, so it can be overridden.
 - Bundle configuration option `enable_wrapper_migration` (default: `false`) to migrate the legacy tab areas to nested
   elements. Areas where the number of tabs doesn't match the number of content sections are not migrated. Their
   start element shows a notice in the backend.

### Changed

 - Require PHP 8.3, as the core bundle does.
 - The outer element of `bs_tab_wrapper` uses the CSS class `content-bs-tab-wrapper` (Contao 5 content element
   markup). Navigation, dropdowns, `tab-content` and `tab-pane` markup and the ids of migrated tabs are unchanged.

### Deprecated

 - Legacy content elements `bs_tab_start`, `bs_tab_separator` and `bs_tab_end` are deprecated.
   Use `bs_tab_wrapper`, `bs_tab_dropdown` and `bs_tab_pane` instead.

### Upgrade notes

 - **Custom templates get lost when migrating.** The new elements use new templates. The migration removes the
   custom template (`customTpl`) of each migrated start element and lists the affected elements in its result.
   Global template overrides of `ce_bs_tab_start`, `ce_bs_tab_separator`, `ce_bs_tab_end` and `bs_tab_nav` don't
   apply to migrated tabs anymore. Port your adjustments to the new templates manually.
 - Only disable `enable_legacy_elements` after all legacy tab areas are migrated. Legacy elements are not rendered
   anymore otherwise.

3.0.7 (2026-12-08)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.6...3.0.7)

### Changed

 - Support doctrine/dbal 4. The minimum version of doctrine/dbal 3 is 3.10.
 - Require netzmacht/contao-toolkit ^4.0.

### Fixed

 - Conflict with terminal42/escargot 1.6.0, which requires the Composer plugin terminal42/contao-build-tools
   and aborts the installation.

3.0.6 (2026-07-03)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.5...3.0.6)

### Fixed

 - Make the parent relations listener public, so it can be used as callback
   ([#25](https://github.com/contao-bootstrap/tab/issues/25))

3.0.5 (2026-06-05)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.4...3.0.5)

### Changed

 - Require PHP 8.2 and Contao ^5.3, support Symfony 7.4.
 - Register services and listeners with YAML configuration and PHP attributes.

3.0.4 (2025-12-09)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.3...3.0.4)

### Changed

 - Use the `DcaManager` interface instead of the concrete implementation.

3.0.3 (2025-12-09)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.2...3.0.3)

### Changed

 - Support Symfony 7.

3.0.2 (2025-04-25)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/3.0.1...3.0.2)

### Changed

 - Require Contao ^4.13 or ^5.3.

3.0.1 (2024-01-26)
------------------

### Added

 - Add compatibility with Contao 5.3

3.0.0 (2023-06-12)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.1.1...3.0.0)

### Changed

 - Use mvo/contao-group-widget insteadof multi column wizard
 - Support Contao 5 and Bootstrap 5

2.1.1 (2023-04-17)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.1.0...2.1.1)

### Fixed

 - Fix type error ([#14](https://github.com/contao-bootstrap/tab/issues/14))


2.1.0 (2022-10-17)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.0.4...2.1.0)

### Changed

- Bump minimum PHP version to 7.4
- Bump Symfony requirements to ^4.4 or ^5.4
- Bump Contao requirements to ^4.9 or ^4.13
- Changed coding standard
- Rewrite content elements to fragment controller

### Added

 - Fix relations when duplicating content elements ([#9](https://github.com/contao-bootstrap/tab/issues/9))

2.0.5 (2020-01-20)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.0.4...2.0.5)

### Changed

 - Allow symfony/templating ^5.0

### Fixed

 - Fix indents in backend view ([#7](https://github.com/contao-bootstrap/tab/issues/7))

2.0.4 (2018-12-18)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.0.3...2.0.4)

### Changed

 - Allow to install beberlei/assert in version 3.0

2.0.3 (2018-08-24)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.0.1...2.0.3)


### Fixed

 - Fix missing composer requirements
 - Rework content element to be compatible with Symfony 4

### Changed

 - Updated readme


2.0.1 (2018-08-24)
------------------

[Full Changelog](https://github.com/contao-bootstrap/tab/compare/2.0.0...2.0.1)


### Changed

 - Require netzmacht/contao-toolkit and rewrite content elements to achieve Symfony v4 support.
