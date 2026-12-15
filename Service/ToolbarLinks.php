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

namespace HookToolbar\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Security\SecurityContext;
use Thelia\Model\ConfigQuery;

/**
 * What the toolbar shows to the administrator logged in to the back-office: each link only with the access to its
 * resource (view for a list, update for the edition of the page displayed), each URL from the route of the back-office,
 * a route the back-office does not declare leaving its link out.
 *
 * @phpstan-type Link array{label: string, url: string}
 */
final readonly class ToolbarLinks
{
    /**
     * The pages of the shop whose edition the toolbar opens: resource, route, label. The identifier goes by its name
     * (`product_id`…), in the path or the query string as the route declares it.
     */
    private const array EDITABLE_PAGES = [
        'category' => [AdminResources::CATEGORY, 'admin.categories.update', 'Update category'],
        'product' => [AdminResources::PRODUCT, 'admin.products.update', 'Update product'],
        'folder' => [AdminResources::FOLDER, 'admin.folders.update', 'Update folder'],
        'content' => [AdminResources::CONTENT, 'admin.content.update', 'Update content'],
    ];

    public function __construct(
        private SecurityContext $securityContext,
        private UrlGeneratorInterface $urlGenerator,
        private RequestStack $requestStack,
    ) {
    }

    /**
     * Null without an administrator logged in to the back-office.
     *
     * @return array{store_name: string, firstname: string, lastname: string, catalog: list<Link>, tools: list<Link>, shortcuts: list<Link>, edition: list<Link>, account: list<Link>}|null
     */
    public function forCurrentPage(): ?array
    {
        // Reading the session starts it: a visitor without a session cookie cannot be an administrator, and must leave
        // without one, or the page would no longer be the same for every anonymous visitor.
        if (true !== $this->requestStack->getMainRequest()?->hasPreviousSession()) {
            return null;
        }

        $administrator = $this->securityContext->getAdminUser();

        if (null === $administrator) {
            return null;
        }

        return [
            'store_name' => (string) ConfigQuery::read('store_name', ''),
            'firstname' => method_exists($administrator, 'getFirstname') ? (string) $administrator->getFirstname() : '',
            'lastname' => method_exists($administrator, 'getLastname') ? (string) $administrator->getLastname() : '',
            'catalog' => $this->links([
                ['Customers', AdminResources::CUSTOMER, 'admin.customers'],
                ['Orders', AdminResources::ORDER, 'admin.order.list'],
                ['Catalog', AdminResources::CATEGORY, 'admin.categories.default'],
                ['Folders', AdminResources::FOLDER, 'admin.folders.default'],
            ]),
            'tools' => $this->viewable(AdminResources::TOOLS) ? $this->links([
                ['Coupons', AdminResources::COUPON, 'admin.coupon.default'],
                ['Sales management', AdminResources::SALES, 'admin.sale.default'],
                ['Brands', AdminResources::BRAND, 'admin.brand.default'],
                ['Export', AdminResources::EXPORT, 'export.list'],
                ['Import', AdminResources::IMPORT, 'import.list'],
            ]) : [],
            'shortcuts' => $this->links([
                ['Modules', AdminResources::MODULE, 'admin.module'],
                ['Configuration', AdminResources::CONFIG, 'admin.configuration.index'],
            ]),
            'edition' => $this->edition(),
            'account' => $this->links([
                ['Profile', null, 'admin.configuration.administrators.view'],
                ['Logout', null, 'admin.logout'],
            ]),
        ];
    }

    /**
     * @param list<array{string, string|null, string}> $candidates label, resource viewed (none: every administrator), route
     *
     * @return list<Link>
     */
    private function links(array $candidates): array
    {
        $links = [];

        foreach ($candidates as [$label, $resource, $route]) {
            if (null !== $resource && !$this->viewable($resource)) {
                continue;
            }

            $url = $this->url($route, []);

            if (null !== $url) {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        return $links;
    }

    /**
     * The edition of the category, product, folder or content displayed, with the update access to it.
     *
     * @return list<Link>
     */
    private function edition(): array
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request) {
            return [];
        }

        $view = (string) $request->attributes->get('_view', '');

        if (!\array_key_exists($view, self::EDITABLE_PAGES)) {
            return [];
        }

        [$resource, $route, $label] = self::EDITABLE_PAGES[$view];
        $parameter = $view.'_id';
        $identifier = $request->attributes->get($parameter) ?? $request->query->all()[$parameter] ?? null;

        if (!\is_scalar($identifier) || !ctype_digit((string) $identifier) || 0 === (int) $identifier) {
            return [];
        }

        if (!$this->securityContext->isGranted(['ADMIN'], [$resource], [], [AccessManager::UPDATE])) {
            return [];
        }

        $url = $this->url($route, [$parameter => (int) $identifier]);

        return null === $url ? [] : [['label' => $label, 'url' => $url]];
    }

    private function viewable(string $resource): bool
    {
        return $this->securityContext->isGranted(['ADMIN'], [$resource], [], [AccessManager::VIEW]);
    }

    /**
     * @param array<string, int> $parameters
     */
    private function url(string $route, array $parameters): ?string
    {
        try {
            return $this->urlGenerator->generate($route, $parameters);
        } catch (RoutingException) {
            return null;
        }
    }
}
