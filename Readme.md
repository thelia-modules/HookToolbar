# HookToolbar

HookToolbar adds a toolbar at the top of the front-office pages for the administrator logged in to the back-office:
shortcuts to the back-office lists (customers, orders, catalog, folders, tools, modules, configuration), the edition of
the page displayed (category, product, folder or content), the profile and the logout.

![HookToolbar preview](preview.png)

## Requirements

- Thelia 3.2 or later, PHP 8.3 or later
- A front-office theme that renders the `layout.body.top` theme hook (Flexy does)

The 2.x line (Smarty, `main.body-top` hook) supports Thelia 2.5.

## Installation

```
composer require thelia/hook-toolbar-module:^3.0
```

Then activate the module in the back-office, or with `php bin/console module:activate HookToolbar`.

## Usage

Log in to the back-office, then browse the shop: the toolbar shows at the top of every page, above 768 px wide. Each
link follows the profile of the administrator: a list needs the view access to its resource, the edition of the page
displayed needs the update access. A link whose route the back-office does not declare is left out.

Visitors get nothing: the toolbar reads the session only when the request carries a session cookie, so an anonymous
page stays the same for everybody and can be cached.

## Changes from 2.x

- Rendered by the `layout.body.top` theme hook, in Twig; the style is part of the template (no asset to build).
- Links built from the routes of the back-office instead of paths (the `back_office_path` setting is no longer read).
- The modules link needs the `admin.module` access (2.x checked `admin.modules`, a resource that does not exist).
- The "Clear caches" menu, shown in debug mode only, is removed with its `/admin-toolbar/clear-cache/*` routes.
