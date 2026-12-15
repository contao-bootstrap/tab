Contao-Bootstrap Tab Component
==============================

[![Version](http://img.shields.io/packagist/v/contao-bootstrap/tab.svg?style=for-the-badge&label=Latest)](http://packagist.org/packages/contao-bootstrap/tab)
[![GitHub issues](https://img.shields.io/github/issues/contao-bootstrap/tab.svg?style=for-the-badge&logo=github)](https://github.com/contao-bootstrap/tab/issues)
[![License](http://img.shields.io/packagist/l/contao-bootstrap/tab.svg?style=for-the-badge&label=License)](http://packagist.org/packages/contao-bootstrap/tab)
[![Code Quality Diagnostics](https://img.shields.io/github/actions/workflow/status/contao-bootstrap/tab/diagnostics.yml?branch=master&style=for-the-badge&logo=githubactions&logoColor=%23fff&label=Diagnostics)](https://github.com/contao-bootstrap/tab/actions/workflows/diagnostics.yml)
[![Downloads](http://img.shields.io/packagist/dt/contao-bootstrap/tab.svg?style=for-the-badge&label=Downloads)](http://packagist.org/packages/contao-bootstrap/tab)

This extension provides Bootstrap integration into Contao.

Contao-Bootstrap is a modular integration. This extension adds the Bootstrap Tab component as content element to Contao.

Changelog
---------

See [changelog](CHANGELOG.md)


Requirements
------------

- PHP ^8.1
- Contao ^4.13 || ^5.3

Install
-------

### Managed edition

When using the managed edition it's pretty simple to install the package. Just search for the package in the
Contao Manager and install it. Alternatively you can use the CLI.

```bash
# Using the contao manager
$ php contao-manager.phar.php composer require contao-bootstrap/tab ^3.0

# Using composer directly
$ php composer.phar require contao-bootstrap/tab ^3.0

Migration
---------

Tabs are nested content elements now: a `bs_tab_wrapper` contains `bs_tab_pane` elements and `bs_tab_dropdown`
elements, which contain `bs_tab_pane` elements again. To automatically migrate your tabs from the legacy start,
separator and end elements to nested elements, you have to enable the migration in the file `config/config.yaml` of
your Contao installation:

```yaml
contao_bootstrap_tab:
    enable_wrapper_migration: true
```

Afterwards you can run the migration in the Contao Manager or via CLI (`vendor/bin/contao-console contao:migrate`).

The migration keeps the ids of the tabs, so links to a tab (`#…`) keep working. Please note:

 - A tab area is only migrated if the number of tabs (including dropdown entries) matches the number of content
   sections between the start, separator and end elements. Other areas are kept as they are. As long as the migration
   is enabled, their start element shows the notice "Not migratable: n tabs, m sections" in the backend. Fix the area
   and run the migration again.
 - Areas whose start, separator or end element is invisible, protected, shown to guests only or scheduled (show
   from/until) are not migrated either, because the migration would change what visitors see. The same applies to
   overlapping areas, separators or end elements outside of their area, elements sharing a sorting value with a tab
   element and titles or ids longer than 255 characters. Their start element shows the notice "Not migratable:
   hidden, protected or scheduled tab elements, overlapping areas, ambiguous sorting or too long values".
 - Custom templates of the legacy elements are not applied to the new elements. The migration removes the custom
   templates of the start, separator and end elements and lists each affected element. Port your template
   adjustments manually.

Tab ids
-------

The id of a tab is taken from its CSS ID. Without a CSS ID it is generated from the title. If several tabs of a tab
component share the same title, the generated ids are suffixed by their position among the visible tabs. As the
visible tabs can differ, e.g. for guests and logged in members, such an id can differ as well. Set an explicit CSS ID
for tabs you want to link to (`#…`).

Deprecated
----------

The legacy content elements `bs_tab_start`, `bs_tab_separator` and `bs_tab_end` are deprecated and will be removed in
a future major version. Use `bs_tab_wrapper`, `bs_tab_dropdown` and `bs_tab_pane` instead.

To disable the legacy elements, set the following configuration:

```yaml
contao_bootstrap_tab:
    enable_legacy_elements: false
```

Only disable the legacy elements after all tab areas are migrated. Remaining legacy elements are not rendered anymore.
