<?php

declare(strict_types=1);

/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Subscriber;

use Psr\Log\LoggerInterface;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Category\Service\CategoryBreadcrumbBuilder;
use Shopware\Core\Content\Product\Events\ProductListingResultEvent;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Page\Checkout\Cart\CheckoutCartPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Finish\CheckoutFinishPageLoadedEvent;
use Shopware\Storefront\Page\Navigation\NavigationPageLoadedEvent;
use Shopware\Storefront\Page\Product\ProductPageLoadedEvent;
use Shopware\Storefront\Page\Search\SearchPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use WSC\WSCPluginSWDatalayerGA4Matomo\Extension\DataLayerPageExtension;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\DataLayerBuilder;
use WSC\WSCPluginSWDatalayerGA4Matomo\Service\EventConfigService;
use WSC\WSCPluginSWDatalayerGA4Matomo\Struct\DataLayerStruct;

class DataLayerSubscriber implements EventSubscriberInterface
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';
    private const EXTENSION_NAME = 'wscDataLayer';
    private const EXTENSION_NAME_SEARCH = 'wscDataLayerSearch';

    public function __construct(
        private readonly DataLayerBuilder $dataLayerBuilder,
        private readonly EventConfigService $eventConfigService,
        private readonly SystemConfigService $systemConfigService,
        private readonly LoggerInterface $logger,
        private readonly CategoryBreadcrumbBuilder $breadcrumbBuilder
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductPageLoadedEvent::class => 'onProductPageLoaded',
            ProductListingResultEvent::class => 'onProductListingResult',
            NavigationPageLoadedEvent::class => 'onNavigationPageLoaded',
            CheckoutCartPageLoadedEvent::class => 'onCheckoutCartPageLoaded',
            CheckoutConfirmPageLoadedEvent::class => 'onCheckoutConfirmPageLoaded',
            CheckoutFinishPageLoadedEvent::class => 'onCheckoutFinishPageLoaded',
            SearchPageLoadedEvent::class => 'onSearchPageLoaded',
        ];
    }

    public function onProductPageLoaded(ProductPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();
        if ($this->eventConfigService->isEventEnabled('view_item', $context)) {
            try {
                $product = $event->getPage()->getProduct();
                $salesChannelContext = $event->getSalesChannelContext();

                $dataLayerEvent = $this->dataLayerBuilder->buildViewItemData($product, $salesChannelContext);
                $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'view_item', $context, [
                    'product' => $product,
                    'customer' => $salesChannelContext->getCustomer(),
                    'salesChannelContext' => $salesChannelContext,
                    'breadcrumb' => $this->buildBreadcrumbContextForProduct($product, $event->getRequest(), $salesChannelContext),
                    '_wscSnapshotStage' => 'final',
                ]);

                $struct = new DataLayerStruct($dataLayerEvent, 'frontend.detail.page');
                $event->getPage()->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
                $this->addAdditionalEventsToSession($event->getRequest());
            } catch (\Throwable $e) {
                $this->logger->error('DataLayerSubscriber: Error on product page', [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    public function onProductListingResult(ProductListingResultEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $context = $event->getSalesChannelContext()->getContext();

        if (!$this->eventConfigService->isEventEnabled('view_item_list', $context)) {
            return;
        }

        try {
            $request = $event->getRequest();
            $request->attributes->set('wsc_datalayer_listing_products', $event->getResult());

            $products = $event->getResult()->getEntities();
            if (!$products instanceof ProductCollection || $products->count() === 0) {
                return;
            }

            $category = $request->attributes->get('navigationCategory');
            $categoryData = $this->resolveCategoryData($category instanceof CategoryEntity ? $category : null);

            $dataLayerEvent = $this->dataLayerBuilder->buildViewItemListData(
                $products,
                $categoryData['name'],
                $event->getSalesChannelContext(),
                $categoryData['id']
            );
            $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'view_item_list', $context, [
                'breadcrumb' => $this->buildBreadcrumbContextFromRequest($request, $event->getSalesChannelContext()),
                'salesChannelContext' => $event->getSalesChannelContext(),
                '_wscSnapshotStage' => 'prepared',
            ]);

            $request->attributes->set('wsc_datalayer_listing_event', $dataLayerEvent);

        } catch (\Throwable $e) {
            $this->logger->error('DataLayerSubscriber: Error on product listing result', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    public function onNavigationPageLoaded(NavigationPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();

        if (!$this->eventConfigService->isEventEnabled('view_item_list', $context)) {
            return;
        }

        try {
            $salesChannelContext = $event->getSalesChannelContext();
            $page = $event->getPage();

            $cmsPage = $page->getCmsPage();
            $request = $event->getRequest();

            $products = null;
            $listName = 'Listing';
            $listId = null;

            $category = $request->attributes->get('navigationCategory');
            if (!$category instanceof CategoryEntity) {
                $category = $this->resolveActiveNavigationCategory($page);
            }
            $headerTreeCategory = $this->resolveHeaderTreeCategory($page);
            $categoryData = $this->resolveCategoryData($page->getCategory() ?? $category, $headerTreeCategory);
            $listName = $categoryData['name'];
            $listId = $categoryData['id'];

            $preparedListingEvent = $request->attributes->get('wsc_datalayer_listing_event');
            if (is_array($preparedListingEvent)) {
                if ($page->getCategory() !== null) {
                    $listId = $page->getCategory()->getId();
                    $listName = $page->getCategory()->getName() ?? $page->getCategory()->getTranslation('name') ?? $listName;
                }

                if (isset($preparedListingEvent['ecommerce']) && is_array($preparedListingEvent['ecommerce'])) {
                    $preparedListingEvent['ecommerce']['item_list_id'] = $listId ?? ($preparedListingEvent['ecommerce']['item_list_id'] ?? null);
                    $preparedListingEvent['ecommerce']['item_list_name'] = $listName;
                }

                $preparedListingEvent = $this->eventConfigService->applyEventConfig($preparedListingEvent, 'view_item_list', $context, [
                    'breadcrumb' => $this->buildBreadcrumbContextFromCategory($page->getCategory() ?? $category, $salesChannelContext),
                    'salesChannelContext' => $salesChannelContext,
                    '_wscSnapshotStage' => 'final',
                ]);

                $struct = new DataLayerStruct($preparedListingEvent, 'frontend.navigation.page');
                $page->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
                $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
                return;
            }

            $listingProducts = $request->attributes->get('wsc_datalayer_listing_products');

            if ($listingProducts !== null && is_object($listingProducts) && method_exists($listingProducts, 'getEntities')) {
                $products = $listingProducts->getEntities();
            }

            if (($products === null || $products->count() === 0) && method_exists($page, 'getListing')) {
                $pageListing = $page->getListing();
                if ($pageListing !== null && method_exists($pageListing, 'getEntities')) {
                    $pageListingEntities = $pageListing->getEntities();
                    if ($pageListingEntities instanceof ProductCollection && $pageListingEntities->count() > 0) {
                        $products = $pageListingEntities;
                    }
                }
            }

            if (($products === null || $products->count() === 0) && $cmsPage !== null) {
                $products = $this->extractListingProductsFromCmsPage($cmsPage);
            }

            if ($products instanceof ProductCollection && $products->count() > 0) {
                $dataLayerEvent = $this->dataLayerBuilder->buildViewItemListData($products, $listName, $salesChannelContext, $listId);
            } else {
                $dataLayerEvent = [
                    'event' => 'view_item_list',
                    'ecommerce' => [
                        'currency' => $salesChannelContext->getCurrency()->getIsoCode(),
                        'item_list_id' => $listId,
                        'item_list_name' => $listName,
                        'items' => [],
                    ],
                ];
            }

            $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'view_item_list', $context, [
                'breadcrumb' => $this->buildBreadcrumbContextFromCategory($page->getCategory() ?? $category, $salesChannelContext),
                'salesChannelContext' => $salesChannelContext,
                '_wscSnapshotStage' => 'final_fallback',
            ]);

            $struct = new DataLayerStruct($dataLayerEvent, 'frontend.navigation.page');
            $page->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
        } catch (\Throwable $e) {
            $this->logger->error('DataLayerSubscriber: Error on navigation page', [
                'exception' => $e->getMessage(),
            ]);
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    private function extractListingProductsFromCmsPage(mixed $cmsPage): ?ProductCollection
    {
        if (!method_exists($cmsPage, 'getSections')) {
            return null;
        }

        $sections = $cmsPage->getSections();
        if ($sections === null) {
            return null;
        }

        foreach ($sections as $section) {
            if (!method_exists($section, 'getBlocks')) {
                continue;
            }

            $blocks = $section->getBlocks();
            if ($blocks === null) {
                continue;
            }

            foreach ($blocks as $block) {
                if (!method_exists($block, 'getSlots')) {
                    continue;
                }

                $slots = $block->getSlots();
                if ($slots === null) {
                    continue;
                }

                foreach ($slots as $slot) {
                    if (!method_exists($slot, 'getData')) {
                        continue;
                    }

                    $slotData = $slot->getData();
                    if (!is_object($slotData) || !method_exists($slotData, 'getListing')) {
                        continue;
                    }

                    $listing = $slotData->getListing();
                    if ($listing === null || !method_exists($listing, 'getEntities')) {
                        continue;
                    }

                    $products = $listing->getEntities();
                    if ($products instanceof ProductCollection && $products->count() > 0) {
                        return $products;
                    }
                }
            }
        }

        return null;
    }

    private function buildBreadcrumbContextForProduct(mixed $product, $request, SalesChannelContext $salesChannelContext): array
    {
        if ($product instanceof SalesChannelProductEntity) {
            $breadcrumb = $this->buildBreadcrumbContextFromCategory($product->getSeoCategory(), $salesChannelContext);

            if ($breadcrumb !== []) {
                return $breadcrumb;
            }
        }

        return $this->buildBreadcrumbContextFromRequest($request, $salesChannelContext);
    }

    private function buildBreadcrumbContextFromRequest($request, SalesChannelContext $salesChannelContext): array
    {
        $category = $request->attributes->get('navigationCategory');

        return $category instanceof CategoryEntity ? $this->buildBreadcrumbContextFromCategory($category, $salesChannelContext) : [];
    }

    private function buildBreadcrumbContextFromCategory(?CategoryEntity $category, SalesChannelContext $salesChannelContext): array
    {
        if ($category === null) {
            return [];
        }

        // Use the native Shopware breadcrumb builder so the sales-channel entry
        // point (root category) is removed exactly like in the storefront.
        // This prevents the root from occupying item_category and shifting the
        // real first category into item_category2.
        $names = $this->breadcrumbBuilder->build($category, $salesChannelContext->getSalesChannel()) ?? [];

        $breadcrumb = [];
        foreach ($names as $name) {
            if (!is_string($name)) {
                continue;
            }

            $name = trim($name);
            if ($name === '') {
                continue;
            }

            $breadcrumb[] = $name;
            if (count($breadcrumb) >= 5) {
                break;
            }
        }

        $context = [];
        foreach ($breadcrumb as $index => $name) {
            $context['category' . ($index + 1)] = $name;
        }

        return $context;
    }

    private function resolveCategoryData(?CategoryEntity $category, mixed $headerTreeCategory = null): array
    {
        if ($category === null) {
            $fromHeader = $this->resolveCategoryDataFromHeaderTree($headerTreeCategory);
            if ($fromHeader !== null) {
                return $fromHeader;
            }

            return ['id' => null, 'name' => 'Listing'];
        }

        $breadcrumb = $category->getTranslation('breadcrumb');
        if (is_array($breadcrumb) && $breadcrumb !== []) {
            $lastKey = array_key_last($breadcrumb);
            $lastName = $lastKey !== null ? $breadcrumb[$lastKey] ?? null : null;

            if (is_string($lastName) && trim($lastName) !== '') {
                return [
                    'id' => is_string($lastKey) ? $lastKey : $category->getId(),
                    'name' => trim($lastName),
                ];
            }
        }

        return [
            'id' => $category->getId(),
            'name' => $category->getTranslation('name') ?? $category->getName() ?? 'Listing',
        ];
    }

    private function resolveCategoryDataFromHeaderTree(mixed $headerTreeCategory): ?array
    {
        if (!is_object($headerTreeCategory)) {
            return null;
        }

        $id = method_exists($headerTreeCategory, 'getId') ? $headerTreeCategory->getId() : null;
        $name = method_exists($headerTreeCategory, 'getName') ? $headerTreeCategory->getName() : null;

        return [
            'id' => is_string($id) && $id !== '' ? $id : null,
            'name' => is_string($name) && trim($name) !== '' ? trim($name) : 'Listing',
        ];
    }

    private function resolveHeaderTreeCategory(mixed $page): mixed
    {
        if (!is_object($page) || !method_exists($page, 'getHeader')) {
            return null;
        }

        $header = $page->getHeader();
        if ($header === null || !method_exists($header, 'getNavigation')) {
            return null;
        }

        $navigation = $header->getNavigation();
        if ($navigation === null || !method_exists($navigation, 'getTree')) {
            return null;
        }

        $tree = $navigation->getTree();
        if ($tree === null) {
            return null;
        }

        if (is_object($tree) && method_exists($tree, 'getCategory')) {
            return $tree->getCategory();
        }

        if (is_iterable($tree)) {
            foreach ($tree as $treeItem) {
                if (is_object($treeItem) && method_exists($treeItem, 'getCategory')) {
                    $treeCategory = $treeItem->getCategory();
                    if ($treeCategory !== null) {
                        return $treeCategory;
                    }
                }
            }
        }

        return null;
    }

    private function resolveActiveNavigationCategory(mixed $page): ?CategoryEntity
    {
        if (!is_object($page) || !method_exists($page, 'getHeader')) {
            return null;
        }

        $header = $page->getHeader();
        if ($header === null || !method_exists($header, 'getNavigation')) {
            return null;
        }

        $navigation = $header->getNavigation();
        if ($navigation === null || !method_exists($navigation, 'getActive')) {
            return null;
        }

        $active = $navigation->getActive();

        return $active instanceof CategoryEntity ? $active : null;
    }

    private function addRouteTriggeredEvents($request, SalesChannelContext $salesChannelContext): void
    {
        $routeName = $request->attributes->get('_route');
        if (!is_string($routeName) || $routeName === '') {
            return;
        }

        $context = $salesChannelContext->getContext();
        $events = $request->attributes->get('wsc_datalayer_route_events', []);
        $standardEvents = [
            'view_item',
            'view_item_list',
            'view_cart',
            'begin_checkout',
            'add_shipping_info',
            'add_payment_info',
            'purchase',
            'view_search_results',
            'login',
            'sign_up',
            'user_data',
        ];

        foreach ($this->eventConfigService->getActiveConfigs($context) as $config) {
            if ($config->getTriggerType() !== 'page_load') {
                continue;
            }

            if (in_array($config->getEventName(), $standardEvents, true)) {
                continue;
            }

            $triggerRoute = $config->getTriggerRoute();
            if ($triggerRoute !== '*' && $triggerRoute !== $routeName) {
                continue;
            }

            $eventData = ['event' => $config->getEventName()];
            $eventData = $this->eventConfigService->applyEventConfig($eventData, $config->getEventName(), $context, [
                'customer' => $salesChannelContext->getCustomer(),
                'salesChannelContext' => $salesChannelContext,
                '_wscSnapshotStage' => 'final',
            ]);

            $events[] = $eventData;
        }

        if (!empty($events)) {
            $request->attributes->set('wsc_datalayer_route_events', $events);
        }
    }

    public function onCheckoutCartPageLoaded(CheckoutCartPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();
        if ($this->eventConfigService->isEventEnabled('view_cart', $context)) {
            try {
                $dataLayerEvent = $this->dataLayerBuilder->buildViewCartData(
                    $event->getPage()->getCart(),
                    $event->getSalesChannelContext()
                );
                $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'view_cart', $context, [
                    'salesChannelContext' => $event->getSalesChannelContext(),
                    '_wscSnapshotStage' => 'final',
                ]);

                $struct = new DataLayerStruct($dataLayerEvent, 'frontend.checkout.cart.page');
                $event->getPage()->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
            } catch (\Throwable $e) {
                $this->logger->error('DataLayerSubscriber: Error on cart page', [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    public function onCheckoutConfirmPageLoaded(CheckoutConfirmPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();
        if ($this->eventConfigService->isEventEnabled('begin_checkout', $context)) {
            try {
                $salesChannelContext = $event->getSalesChannelContext();
                $cart = $event->getPage()->getCart();
                $dataLayerEvent = $this->dataLayerBuilder->buildBeginCheckoutData($cart, $salesChannelContext);

                $shippingMethod = $salesChannelContext->getShippingMethod();
                if ($shippingMethod !== null && $this->eventConfigService->isEventEnabled('add_shipping_info', $context)) {
                    $shippingData = $this->dataLayerBuilder->buildAddShippingInfoData($cart, $shippingMethod, $salesChannelContext);
                    $shippingData = $this->eventConfigService->applyEventConfig($shippingData, 'add_shipping_info', $context, [
                        'salesChannelContext' => $salesChannelContext,
                        '_wscSnapshotStage' => 'final',
                    ]);
                    $dataLayerEvent['ecommerce']['shipping_tier'] = $shippingData['ecommerce']['shipping_tier'] ?? null;
                }

                $paymentMethod = $salesChannelContext->getPaymentMethod();
                if ($paymentMethod !== null && $this->eventConfigService->isEventEnabled('add_payment_info', $context)) {
                    $paymentData = $this->dataLayerBuilder->buildAddPaymentInfoData($cart, $paymentMethod, $salesChannelContext);
                    $paymentData = $this->eventConfigService->applyEventConfig($paymentData, 'add_payment_info', $context, [
                        'salesChannelContext' => $salesChannelContext,
                        '_wscSnapshotStage' => 'final',
                    ]);
                    $dataLayerEvent['ecommerce']['payment_type'] = $paymentData['ecommerce']['payment_type'] ?? null;
                }

                $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'begin_checkout', $context, [
                    'salesChannelContext' => $salesChannelContext,
                    '_wscSnapshotStage' => 'final',
                ]);

                $struct = new DataLayerStruct($dataLayerEvent, 'frontend.checkout.confirm.page');
                $event->getPage()->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
            } catch (\Throwable $e) {
                $this->logger->error('DataLayerSubscriber: Error on checkout confirm page', [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    public function onCheckoutFinishPageLoaded(CheckoutFinishPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();
        if ($this->eventConfigService->isEventEnabled('purchase', $context)) {
            try {
                $dataLayerEvent = $this->dataLayerBuilder->buildPurchaseData(
                    $event->getPage()->getOrder(),
                    $event->getSalesChannelContext()
                );
                $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'purchase', $context, [
                    'salesChannelContext' => $event->getSalesChannelContext(),
                    '_wscSnapshotStage' => 'final',
                ]);

                $struct = new DataLayerStruct($dataLayerEvent, 'frontend.checkout.finish.page');
                $event->getPage()->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));
            } catch (\Throwable $e) {
                $this->logger->error('DataLayerSubscriber: Error on checkout finish page', [
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    public function onSearchPageLoaded(SearchPageLoadedEvent $event): void
    {
        if (!$this->isEnabled($event->getSalesChannelContext()->getSalesChannelId())) {
            return;
        }

        $this->addRouteTriggeredEvents($event->getRequest(), $event->getSalesChannelContext());

        $context = $event->getSalesChannelContext()->getContext();

        if (!$this->eventConfigService->isEventEnabled('view_search_results', $context)) {
            return;
        }

        try {
            $page = $event->getPage();
            $salesChannelContext = $event->getSalesChannelContext();

            $searchTerm = $page->getSearchTerm();
            $products = $page->getListing()->getEntities();

            $dataLayerEvent = $this->dataLayerBuilder->buildSearchData($searchTerm, $products, $salesChannelContext);
            $dataLayerEvent = $this->eventConfigService->applyEventConfig($dataLayerEvent, 'view_search_results', $context, [
                'salesChannelContext' => $salesChannelContext,
                '_wscSnapshotStage' => 'final',
            ]);

            $struct = new DataLayerStruct($dataLayerEvent, 'frontend.search.page');
            $page->addExtension(self::EXTENSION_NAME, new DataLayerPageExtension($struct));

            // GA4-Empfehlungs-Event `search` parallel anbieten (gleiche Daten).
            // Eigener Extension-Name, damit beide Events nebeneinander gerendert werden.
            if ($this->eventConfigService->isEventEnabled('search', $context)) {
                $searchEvent = $this->dataLayerBuilder->buildSearchData($searchTerm, $products, $salesChannelContext, 'search');
                $searchEvent = $this->eventConfigService->applyEventConfig($searchEvent, 'search', $context, [
                    'salesChannelContext' => $salesChannelContext,
                    '_wscSnapshotStage' => 'final',
                ]);

                $searchStruct = new DataLayerStruct($searchEvent, 'frontend.search.page');
                $page->addExtension(self::EXTENSION_NAME_SEARCH, new DataLayerPageExtension($searchStruct));
            }
        } catch (\Throwable $e) {
            $this->logger->error('DataLayerSubscriber: Error on search page', [
                'exception' => $e->getMessage(),
            ]);
        }

        $this->addUserDataEvent($event->getPage(), $event->getSalesChannelContext());
    }

    /**
     * Fügt user_data Event zur Seite hinzu (gehasht, DSGVO-konform).
     * Feuert nur wenn Kunde eingeloggt und user_data Event aktiv konfiguriert ist.
     */
    private function addUserDataEvent(mixed $page, SalesChannelContext $salesChannelContext): void
    {
        $customer = $salesChannelContext->getCustomer();
        if ($customer === null) {
            return;
        }

        $context = $salesChannelContext->getContext();

        // Nur wenn explizit im Event Builder angelegt und aktiviert
        $eventConfig = $this->eventConfigService->getEventConfig('user_data', $context);
        if ($eventConfig === null || !$eventConfig->isActive()) {
            return;
        }

        try {
            $contextData = [
                'customer' => $customer,
                'salesChannelContext' => $salesChannelContext,
                '_wscSnapshotStage' => 'final',
            ];

            $userDataEvent = $this->dataLayerBuilder->buildUserDataEvent();
            $userDataEvent = $this->eventConfigService->applyEventConfig($userDataEvent, 'user_data', $context, $contextData);

            $struct = new DataLayerStruct($userDataEvent, 'user_data');
            $page->addExtension('wscDataLayerUser', new DataLayerPageExtension($struct));
        } catch (\Throwable $e) {
            $this->logger->error('DataLayerSubscriber: Fehler beim user_data Event', [
                'exception' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Die serverseitige DataLayer-Erzeugung läuft, sobald IRGENDEIN Ausgabe-Tool
     * aktiv ist – nicht nur Google. Spiegelt `dataLayerActive` aus den Twig-Templates,
     * damit auch ein Matomo-/OpenPanel-/OpenReplay-only-Betrieb Events erhält.
     */
    private function isEnabled(?string $salesChannelId): bool
    {
        return $this->isConfigEnabled('wscDataLayerGoogle', $salesChannelId)
            || $this->isConfigEnabled('enableMatomo', $salesChannelId)
            || $this->isConfigEnabled('enableOpenpanel', $salesChannelId)
            || $this->isConfigEnabled('enableOpenreplay', $salesChannelId);
    }

    private function isConfigEnabled(string $key, ?string $salesChannelId): bool
    {
        $value = $this->systemConfigService->get(self::CONFIG_PREFIX . $key, $salesChannelId);

        return $value === true || $value === 'true';
    }

    /**
     * Zusätzliche Events (onEvent-Felder) zur Session hinzufügen
     */
    private function addAdditionalEventsToSession($request): void
    {
        $additionalEvents = $this->eventConfigService->getAdditionalEvents();

        if (empty($additionalEvents)) {
            return;
        }

        $session = $request->getSession();
        $existingEvents = $session->get('wsc_datalayer_events', []);

        foreach ($additionalEvents as $event) {
            $existingEvents[] = $event;
        }

        $session->set('wsc_datalayer_events', $existingEvents);
    }
}
