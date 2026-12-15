<?php

declare(strict_types=1);

/*
 * This file is part of the Thelia package.
 * http://www.thelia.net
 *
 * (c) OpenStudio <info@thelia.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace HookToolbar\Hook\Theme;

use HookToolbar\Service\ToolbarLinks;
use Thelia\Core\Hook\Theme\ThemeHookInterface;
use Twig\Environment;

/**
 * The toolbar at the top of the front-office pages, for the administrator logged in to the back-office only, as the 2.x
 * line did on the `main.body-top` hook: nothing is rendered, and nothing is read, for anybody else.
 */
final readonly class ToolbarThemeHook implements ThemeHookInterface
{
    public const string HOOK_NAME = 'layout.body.top';

    public function __construct(
        private Environment $twig,
        private ToolbarLinks $links,
    ) {
    }

    public function supports(string $hookName): bool
    {
        return self::HOOK_NAME === $hookName;
    }

    public function render(string $hookName, array $parameters): string
    {
        $toolbar = $this->links->forCurrentPage();

        if (null === $toolbar) {
            return '';
        }

        return $this->twig->render('@HookToolbarModule/theme-hook/toolbar.html.twig', $toolbar);
    }
}
