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

namespace HookToolbar\Tests;

use HookToolbar\Hook\Theme\ToolbarThemeHook;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Thelia\Core\HttpFoundation\Request;
use Thelia\Core\HttpFoundation\Session\Session;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Model\Admin;
use Thelia\Test\IntegrationTestCase;

final class ToolbarThemeHookTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        $databaseName = $_SERVER['DATABASE_NAME'] ?? getenv('DATABASE_NAME');
        if (!\is_string($databaseName) || !str_ends_with($databaseName, '_test')) {
            self::fail(\sprintf('Refusing to run on the database "%s": use a *_test database.', (string) $databaseName));
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        $requestStack = static::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requestStack);

        while (null !== $requestStack->pop()) {
        }

        parent::tearDown();
    }

    public function testAVisitorWithoutASessionGetsNothingAndNoSession(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $request = Request::create('/');
        $request->setSession($session);

        self::assertSame('', $this->render($request));
        self::assertFalse($session->isStarted(), 'A visitor without a session cookie leaves without a session.');
    }

    public function testAVisitorWithASessionButNoAdministratorGetsNothing(): void
    {
        self::assertSame('', $this->render($this->request('/', null)));
    }

    public function testTheSuperAdministratorGetsEveryLinkAndTheEditionOfTheProductDisplayed(): void
    {
        $fixtures = $this->createFixtureFactory();
        $product = $fixtures->product($fixtures->category(), $fixtures->taxRule(), $fixtures->currency());
        $request = $this->request('/', $fixtures->admin(['firstname' => 'Ada', 'lastname' => '<Lovelace>']));
        $request->attributes->set('_view', 'product');
        $request->query->set('product_id', (string) $product->getId());

        $html = $this->render($request);

        self::assertStringContainsString('data-testid="hook-toolbar"', $html);
        foreach (['/admin/customers', '/admin/orders', '/admin/categories', '/admin/folders', '/admin/coupon', '/admin/sales', '/admin/brand', '/admin/export', '/admin/import', '/admin/modules', '/admin/configuration', '/admin/configuration/administrators', '/admin/logout'] as $path) {
            self::assertStringContainsString('href="'.$path.'"', $html, $path);
        }
        self::assertStringContainsString('href="/admin/products/update?product_id='.$product->getId().'"', $html);
        self::assertStringContainsString('&lt;Lovelace&gt;', $html, 'The name of the administrator is escaped.');
        self::assertStringNotContainsString('<Lovelace>', $html);
    }

    public function testTheEditionOfAFolderAndOfAContentGoesByThePath(): void
    {
        $fixtures = $this->createFixtureFactory();
        $folder = $fixtures->folder();
        $content = $fixtures->content($folder);
        $administrator = $fixtures->admin();

        $request = $this->request('/', $administrator);
        $request->attributes->set('_view', 'folder');
        $request->attributes->set('folder_id', $folder->getId());
        self::assertStringContainsString('href="/admin/folders/update/'.$folder->getId().'"', $this->render($request));

        $request = $this->request('/', $administrator);
        $request->attributes->set('_view', 'content');
        $request->attributes->set('content_id', $content->getId());
        self::assertStringContainsString('href="/admin/content/update/'.$content->getId().'"', $this->render($request));
    }

    public function testARestrictedAdministratorGetsOnlyWhatItsProfileGrants(): void
    {
        $fixtures = $this->createFixtureFactory();
        $category = $fixtures->category();
        $administrator = $fixtures->restrictedAdmin([
            AdminResources::CUSTOMER => [AccessManager::VIEW],
            AdminResources::CATEGORY => [AccessManager::VIEW],
            AdminResources::COUPON => [AccessManager::VIEW],
        ]);
        $request = $this->request('/', $administrator);
        $request->attributes->set('_view', 'category');
        $request->query->set('category_id', (string) $category->getId());

        $html = $this->render($request);

        self::assertStringContainsString('href="/admin/customers"', $html);
        self::assertStringContainsString('href="/admin/categories"', $html);
        self::assertStringNotContainsString('href="/admin/categories/update', $html, 'Viewing a category does not open its edition.');
        self::assertStringNotContainsString('href="/admin/orders"', $html);
        self::assertStringNotContainsString('href="/admin/coupon"', $html, 'The tools menu needs the tools access.');
        self::assertStringNotContainsString('href="/admin/modules"', $html);
        self::assertStringNotContainsString('href="/admin/configuration"', $html);
        self::assertStringContainsString('href="/admin/logout"', $html);
    }

    /**
     * A request that carries the session cookie, with the administrator logged in to the back-office, if any.
     */
    private function request(string $uri, ?Admin $administrator): Request
    {
        $session = new Session(new MockArraySessionStorage());
        $session->start();
        if (null !== $administrator) {
            $session->setAdminUser($administrator);
        }
        $request = Request::create($uri);
        $request->setSession($session);
        $request->cookies->set($session->getName(), $session->getId());

        return $request;
    }

    private function render(Request $request): string
    {
        $requestStack = static::getContainer()->get('request_stack');
        self::assertInstanceOf(RequestStack::class, $requestStack);

        while (null !== $requestStack->pop()) {
        }
        $requestStack->push($request);

        $hook = static::getContainer()->get(ToolbarThemeHook::class);
        self::assertInstanceOf(ToolbarThemeHook::class, $hook);

        return $hook->render(ToolbarThemeHook::HOOK_NAME, []);
    }
}
