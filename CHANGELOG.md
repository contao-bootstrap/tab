Changelog
=========

Unreleased
----------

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
