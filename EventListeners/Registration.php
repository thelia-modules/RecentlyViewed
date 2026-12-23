<?php

namespace RecentlyViewed\EventListeners;

use RecentlyViewed\Service\RecentlyViewedManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Class Registration
 *
 * @package RecentlyViewed\EventListeners
 * @author  Baixas Alban <abaixas@openstudio.fr>
 */
class Registration implements EventSubscriberInterface
{

    /** @var RecentlyViewedManager */
    protected $recentlyViewedManager;

    /**
     * Returns an array of event names this subscriber wants to listen to.
     *
     * @return array The event names to listen to
     */
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER => ['register', 35]];
    }

    /**
     * @param $recentlyViewedManager
     */
    public function __construct(RecentlyViewedManager $recentlyViewedManager)
    {
        $this->recentlyViewedManager = $recentlyViewedManager;
    }

    public function register(ControllerEvent $event)
    {
        $request = $event->getRequest();
        $query = $request->query->all();
        $view = $request->attributes->get('view') ?? $query['view'] ?? null;
        // Not query->get(), which refuses an array: PHP reads the `product.id[]` filter of the API as `product_id`.
        $productId = $request->attributes->get('product_id') ?? $query['product_id'] ?? null;

        if (('product' === $view || 'product' === $request->attributes->get('_view'))
            && \is_scalar($productId)
        ) {
            $this->recentlyViewedManager->add($productId, $request);
        }
    }
}
