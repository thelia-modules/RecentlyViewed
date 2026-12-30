<?php

declare(strict_types=1);

namespace RecentlyViewed\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecentlyViewed\RecentlyViewed;
use RecentlyViewed\Service\RecentlyViewedManager;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Thelia\Core\HttpFoundation\Request;

/**
 * The list keeps the product being viewed and the RecentlyViewed::MAX viewed before it, the oldest first.
 */
final class RecentlyViewedManagerTest extends TestCase
{
    private Session $session;
    private RecentlyViewedManager $manager;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($this->session);
        $requestStack = new RequestStack();
        $requestStack->push($request);
        $this->manager = new RecentlyViewedManager($requestStack);
    }

    public function testTheListStopsAtTheLimitAndKeepsTheLatest(): void
    {
        foreach (range(1, RecentlyViewed::MAX + 4) as $productId) {
            self::assertTrue($this->manager->add((string) $productId));
        }

        self::assertSame(['4', '5', '6', '7', '8', '9', '10', '11', '12'], $this->manager->getRecentlyViewed());
    }

    public function testAShortListIsUnchanged(): void
    {
        $this->manager->add('3');
        $this->manager->add('1');
        $this->manager->add('2');

        self::assertFalse($this->manager->add('3'), 'a product already in the list keeps its place');
        self::assertSame(['3', '1', '2'], $this->manager->getRecentlyViewed());
    }

    public function testAFullListIsUnchangedByAProductItHolds(): void
    {
        $list = array_map(strval(...), range(1, RecentlyViewed::MAX + 1));
        $this->session->set(RecentlyViewedManager::RECENTLY_VIEWED_SESSION_NAME, $list);

        self::assertFalse($this->manager->add('1'));
        self::assertSame($list, $this->manager->getRecentlyViewed());
    }

    public function testALongListOfASessionIsCutOnTheNextProduct(): void
    {
        $this->session->set(RecentlyViewedManager::RECENTLY_VIEWED_SESSION_NAME, array_map(strval(...), range(1, 50)));

        self::assertTrue($this->manager->add('60'));
        self::assertSame(['43', '44', '45', '46', '47', '48', '49', '50', '60'], $this->manager->getRecentlyViewed());
    }

    public function testALongListIsCutWhenTheProductIsStillInIt(): void
    {
        $this->session->set(RecentlyViewedManager::RECENTLY_VIEWED_SESSION_NAME, array_map(strval(...), range(1, 50)));

        self::assertFalse($this->manager->add('45'));
        self::assertSame(['42', '43', '44', '45', '46', '47', '48', '49', '50'], $this->manager->getRecentlyViewed());
    }

    public function testAProductThatLeftTheListComesBackAsTheLatest(): void
    {
        $this->session->set(RecentlyViewedManager::RECENTLY_VIEWED_SESSION_NAME, array_map(strval(...), range(1, 50)));

        self::assertTrue($this->manager->add('2'));
        self::assertSame(['43', '44', '45', '46', '47', '48', '49', '50', '2'], $this->manager->getRecentlyViewed());
    }
}
