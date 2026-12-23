<?php

declare(strict_types=1);

namespace RecentlyViewed\Tests\Unit;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RecentlyViewed\EventListeners\Registration;
use RecentlyViewed\Service\RecentlyViewedManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class RegistrationTest extends TestCase
{
    #[TestWith(['/?view=product&product_id=12', ['12']])]
    #[TestWith(['/?view=category&product_id=12', []])]
    #[TestWith(['/api/front/product_associations?product.id[]=12', []])]
    #[TestWith(['/?view[]=product&product_id=12', []])]
    #[TestWith(['/?view=product&product_id[]=12', []])]
    public function testOnlyTheProductOfAProductPageIsRegistered(string $uri, array $expected): void
    {
        $manager = new class(new RequestStack()) extends RecentlyViewedManager {
            public array $added = [];

            public function add($productId): bool
            {
                $this->added[] = $productId;

                return true;
            }
        };

        (new Registration($manager))->register(new ControllerEvent(
            $this->createStub(HttpKernelInterface::class),
            static fn (): null => null,
            Request::create($uri),
            HttpKernelInterface::MAIN_REQUEST,
        ));

        self::assertSame($expected, $manager->added);
    }
}
