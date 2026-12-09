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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Service;

use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;

class DataLayerBuilder
{
    private const CONFIG_PREFIX = 'WSCPluginSWDatalayerGA4Matomo.config.';

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function buildViewItemData(ProductEntity|SalesChannelProductEntity $product, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $productItem = $this->buildProductItem($product, 0);

        return [
            'event' => 'view_item',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $productItem['price'] ?? 0,
                'items' => [$productItem],
            ],
        ];
    }

    public function buildViewItemListData(
        ProductCollection $products,
        string $listName,
        SalesChannelContext $context,
        ?string $listId = null
    ): array {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($products as $product) {
            $items[] = $this->buildProductItem($product, $index, $listName);
            $index++;
        }

        return [
            'event' => 'view_item_list',
            'ecommerce' => [
                'currency' => $currency,
                'item_list_id' => $listId ?? $this->slugify($listName),
                'item_list_name' => $listName,
                'items' => $items,
            ],
        ];
    }

    /**
     * Marketing-Zuordnung: affiliation + campaign (gilt fuer alle folgenden Cart-/Order-Events)
     *
     * ACHTUNG – haeufiges GA4-Missverstaendnis: `affiliation` ist hier NICHT die
     * GA4-Standardbedeutung "Verkaeufer/Shop/Filiale", sondern Shopwares
     * Affiliate-Tracking. Quelle ist der URL-Parameter `affiliate-code`
     * (bzw. `campaign-code`), den Shopware automatisch in Cart und Order ablegt.
     * Damit wird ausgewertet, ueber welchen Affiliate-/Kampagnen-Link der Kunde kam.
     *
     * Werte kommen direkt aus dem Cart-/Order-Objekt (getAffiliateCode()/getCampaignCode()),
     * daher KEIN RequestStack/Session noetig. Nur dort befuellbar, wo ein Cart oder eine
     * Order existiert: view_cart, begin_checkout, add_shipping_info, add_payment_info, purchase.
     * Auf view_item/view_item_list/search gibt es keinen Cart -> bleibt leer (korrekt so).
     *
     * Manueller Test:
     *   1. Shop mit `?affiliate-code=PARTNER1&campaign-code=SOMMER` aufrufen.
     *   2. Produkt in den Warenkorb legen und Bestellung abschliessen.
     *   3. Im purchase-Push muessen `ecommerce.affiliation = "PARTNER1"` und
     *      `ecommerce.campaign = "SOMMER"` stehen (ebenso in begin_checkout,
     *      add_shipping_info, add_payment_info und view_cart).
     * Voraussetzung: Shopwares Affiliate-Tracking ist aktiv (Standard).
     */
    public function buildViewCartData(Cart $cart, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($cart->getLineItems() as $lineItem) {
            if ($lineItem->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                continue;
            }
            $items[] = $this->buildLineItemData($lineItem, $index);
            $index++;
        }

        return [
            'event' => 'view_cart',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->sumItemsValue($items),
                // affiliation/campaign = Shopware affiliate-code, not GA4 store affiliation (see buildViewCartData() doc)
                'affiliation' => $cart->getAffiliateCode(),
                'campaign' => $cart->getCampaignCode(),
                'items' => $items,
            ],
        ];
    }

    public function buildAddToCartData(LineItem $lineItem, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $item = $this->buildLineItemData($lineItem, 0);

        return [
            'event' => 'add_to_cart',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->roundMoney(($item['price'] ?? 0) * ($item['quantity'] ?? 1)),
                'items' => [$item],
            ],
        ];
    }

    public function buildRemoveFromCartData(LineItem $lineItem, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $item = $this->buildLineItemData($lineItem, 0);

        return [
            'event' => 'remove_from_cart',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->roundMoney(($item['price'] ?? 0) * ($item['quantity'] ?? 1)),
                'items' => [$item],
            ],
        ];
    }

    public function buildBeginCheckoutData(Cart $cart, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($cart->getLineItems() as $lineItem) {
            if ($lineItem->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                continue;
            }
            $items[] = $this->buildLineItemData($lineItem, $index);
            $index++;
        }

        // Mirror event coupon onto every item (GA4 item.coupon) – see applyCouponToItems()
        $coupon = $this->extractCartCoupon($cart);
        $items = $this->applyCouponToItems($items, $coupon);

        return [
            'event' => 'begin_checkout',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->sumItemsValue($items),
                'coupon' => $coupon,
                // affiliation/campaign = Shopware affiliate-code, not GA4 store affiliation (see buildViewCartData() doc)
                'affiliation' => $cart->getAffiliateCode(),
                'campaign' => $cart->getCampaignCode(),
                'items' => $items,
            ],
        ];
    }

    public function buildAddShippingInfoData(Cart $cart, ShippingMethodEntity $shipping, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($cart->getLineItems() as $lineItem) {
            if ($lineItem->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                continue;
            }
            $items[] = $this->buildLineItemData($lineItem, $index);
            $index++;
        }

        // Mirror event coupon onto every item (GA4 item.coupon) – see applyCouponToItems()
        $coupon = $this->extractCartCoupon($cart);
        $items = $this->applyCouponToItems($items, $coupon);

        return [
            'event' => 'add_shipping_info',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->sumItemsValue($items),
                'shipping_tier' => $shipping->getTranslation('name') ?? $shipping->getName(),
                'coupon' => $coupon,
                // affiliation/campaign = Shopware affiliate-code, not GA4 store affiliation (see buildViewCartData() doc)
                'affiliation' => $cart->getAffiliateCode(),
                'campaign' => $cart->getCampaignCode(),
                'items' => $items,
            ],
        ];
    }

    public function buildAddPaymentInfoData(Cart $cart, PaymentMethodEntity $payment, SalesChannelContext $context): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($cart->getLineItems() as $lineItem) {
            if ($lineItem->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                continue;
            }
            $items[] = $this->buildLineItemData($lineItem, $index);
            $index++;
        }

        // Mirror event coupon onto every item (GA4 item.coupon) – see applyCouponToItems()
        $coupon = $this->extractCartCoupon($cart);
        $items = $this->applyCouponToItems($items, $coupon);

        return [
            'event' => 'add_payment_info',
            'ecommerce' => [
                'currency' => $currency,
                'value' => $this->sumItemsValue($items),
                'payment_type' => $payment->getTranslation('name') ?? $payment->getName(),
                'coupon' => $coupon,
                // affiliation/campaign = Shopware affiliate-code, not GA4 store affiliation (see buildViewCartData() doc)
                'affiliation' => $cart->getAffiliateCode(),
                'campaign' => $cart->getCampaignCode(),
                'items' => $items,
            ],
        ];
    }

    public function buildPurchaseData(OrderEntity $order, SalesChannelContext $context): array
    {
        $currency = $order->getCurrency()?->getIsoCode() ?? $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        $lineItems = $order->getLineItems();
        if ($lineItems !== null) {
            foreach ($lineItems as $lineItem) {
                if ($lineItem->getType() !== LineItem::PRODUCT_LINE_ITEM_TYPE) {
                    continue;
                }

                // item_id muss ueber alle Events hinweg die Produktnummer (SKU) sein,
                // damit GA4 view_item -> add_to_cart -> purchase korrekt zuordnet.
                $payload = $lineItem->getPayload() ?? [];

                $item = [
                    'item_id' => $payload['productNumber'] ?? $lineItem->getProductId() ?? $lineItem->getIdentifier(),
                    'item_name' => $lineItem->getLabel(),
                    'price' => $this->roundMoney($lineItem->getUnitPrice()),
                    'quantity' => $lineItem->getQuantity(),
                    'index' => $index,
                ];

                $variant = $this->buildVariantLabelFromPayload($payload);
                if ($variant !== null) {
                    $item['item_variant'] = $variant;
                }

                $discount = $this->extractItemDiscount($lineItem->getPrice());
                if ($discount !== null) {
                    $item['discount'] = $discount;
                }

                $items[] = $item;
                $index++;
            }
        }

        $shippingCosts = 0;
        $deliveries = $order->getDeliveries();
        if ($deliveries !== null) {
            foreach ($deliveries as $delivery) {
                $shippingCosts += $delivery->getShippingCosts()->getTotalPrice();
            }
        }

        $tax = $order->getPrice()->getCalculatedTaxes()->getAmount();

        // Mirror event coupon onto every item (GA4 item.coupon) – see applyCouponToItems()
        $coupon = $this->extractOrderCoupon($order);
        $items = $this->applyCouponToItems($items, $coupon);

        return [
            'event' => 'purchase',
            'ecommerce' => [
                'transaction_id' => $order->getOrderNumber(),
                'currency' => $currency,
                'value' => $this->roundMoney($order->getAmountTotal()),
                'tax' => $this->roundMoney($tax),
                'shipping' => $this->roundMoney($shippingCosts),
                'coupon' => $coupon,
                // affiliation/campaign = Shopware affiliate-code, not GA4 store affiliation (see buildViewCartData() doc)
                'affiliation' => $order->getAffiliateCode(),
                'campaign' => $order->getCampaignCode(),
                'items' => $items,
            ],
        ];
    }

    /**
     * Baut die Suchergebnis-Daten. Der Event-Name ist parametrierbar, damit
     * dieselben Daten sowohl als view_search_results (GA4-Standard Such-Ergebnis)
     * als auch als search (GA4-Empfehlungs-Event) ausgegeben werden können.
     */
    public function buildSearchData(string $searchTerm, ProductCollection $results, SalesChannelContext $context, string $eventName = 'view_search_results'): array
    {
        $currency = $context->getCurrency()->getIsoCode();
        $items = [];
        $index = 0;

        foreach ($results as $product) {
            $items[] = $this->buildProductItem($product, $index, 'Search Results');
            $index++;
            if ($index >= 20) {
                break;
            }
        }

        return [
            'event' => $eventName,
            'ecommerce' => [
                'currency' => $currency,
                'search_term' => $searchTerm,
                'items' => $items,
            ],
        ];
    }

    public function buildLoginData(CustomerEntity $customer): array
    {
        $data = [
            'event' => 'login',
            'method' => 'Website',
        ];

        $userData = $this->buildUserData($customer);
        if (!empty($userData)) {
            $data['user_data'] = $userData;
        }

        return $data;
    }

    public function buildSignUpData(CustomerEntity $customer): array
    {
        $data = [
            'event' => 'sign_up',
            'method' => 'Website',
        ];

        $userData = $this->buildUserData($customer);
        if (!empty($userData)) {
            $data['user_data'] = $userData;
        }

        return $data;
    }

    /**
     * Build user data for login/signup events
     * Note: Hashing should now be configured per-field using the |hash Twig filter in field configuration
     */
    public function buildUserData(CustomerEntity $customer): array
    {
        $data = [];

        $email = $customer->getEmail();
        if ($email) {
            $data['email'] = $email;
        }

        $firstName = $customer->getFirstName();
        if ($firstName) {
            $data['first_name'] = $firstName;
        }

        $lastName = $customer->getLastName();
        if ($lastName) {
            $data['last_name'] = $lastName;
        }

        $defaultBillingAddress = $customer->getDefaultBillingAddress();
        if ($defaultBillingAddress !== null) {
            $phone = $defaultBillingAddress->getPhoneNumber();
            if ($phone) {
                $normalizedPhone = preg_replace('/[^0-9+]/', '', $phone);
                $data['phone_number'] = $normalizedPhone;
            }

            $city = $defaultBillingAddress->getCity();
            if ($city) {
                $data['city'] = $city;
            }

            $zipCode = $defaultBillingAddress->getZipcode();
            if ($zipCode) {
                $data['postal_code'] = $zipCode;
            }

            $country = $defaultBillingAddress->getCountry();
            if ($country !== null) {
                $countryIso = $country->getIso();
                if ($countryIso) {
                    $data['country'] = $countryIso;
                }
            }
        }

        return $data;
    }

    public function buildUserDataEvent(): array
    {
        return [
            'event' => 'user_data',
            'user_data' => [],
        ];
    }

    public function buildProductItem(ProductEntity|SalesChannelProductEntity $product, int $index = 0, string $listName = ''): array
    {
        $item = [
            'item_id' => $product->getProductNumber(),
            'item_name' => $product->getTranslation('name') ?? $product->getName(),
            'index' => $index,
        ];

        if ($product instanceof SalesChannelProductEntity) {
            $calculatedPrice = $this->resolveDisplayedPrice($product);
            if ($calculatedPrice !== null) {
                $item['price'] = $this->roundMoney($calculatedPrice->getUnitPrice());

                $discount = $this->extractItemDiscount($calculatedPrice);
                if ($discount !== null) {
                    $item['discount'] = $discount;
                }
            }
        }

        $manufacturer = $product->getManufacturer();
        if ($manufacturer !== null) {
            $item['item_brand'] = $manufacturer->getTranslation('name') ?? $manufacturer->getName();
        }

        $variant = $this->buildVariantLabel($product);
        if ($variant !== null) {
            $item['item_variant'] = $variant;
        }

        // Only a single, best-effort category as fallback here. The hierarchical
        // item_category .. item_category5 slots are driven by the breadcrumb config
        // (see Migration1769592235AddBreadcrumbCategoryItemFields) so sibling
        // categories are never mixed into hierarchy levels.
        $categories = $product->getCategories();
        if ($categories !== null && $categories->count() > 0) {
            foreach ($categories as $category) {
                $categoryName = $category->getTranslation('name') ?? $category->getName();
                if ($categoryName) {
                    $item['item_category'] = $categoryName;
                    break;
                }
            }
        }

        if (!empty($listName)) {
            $item['item_list_id'] = $this->slugify($listName);
            $item['item_list_name'] = $listName;
        }

        // quantity only carries meaning for the single-product view_item event;
        // list/search items (listName set) omit it per GA4.
        if ($listName === '') {
            $item['quantity'] = 1;
        }

        return $item;
    }

    private function buildLineItemData(LineItem $lineItem, int $index): array
    {
        $payload = $lineItem->getPayload() ?? [];

        $item = [
            'item_id' => $payload['productNumber'] ?? $lineItem->getReferencedId() ?? $lineItem->getId(),
            'item_name' => $lineItem->getLabel(),
            'quantity' => $lineItem->getQuantity(),
            'index' => $index,
        ];

        $price = $lineItem->getPrice();
        if ($price !== null) {
            $item['price'] = $this->roundMoney($price->getUnitPrice());

            $discount = $this->extractItemDiscount($price);
            if ($discount !== null) {
                $item['discount'] = $discount;
            }
        }

        if (isset($payload['manufacturerName'])) {
            $item['item_brand'] = $payload['manufacturerName'];
        }

        $variant = $this->buildVariantLabelFromPayload($payload);
        if ($variant !== null) {
            $item['item_variant'] = $variant;
        }

        return $item;
    }

    /**
     * Rundet Geldbetraege auf 2 Nachkommastellen (GA4-konforme Werte).
     */
    private function roundMoney(float $value): float
    {
        return round($value, 2);
    }

    /**
     * Liefert den Preis, den der Shop für die Menge 1 anzeigt und berechnet.
     *
     * Bei erweiterten Preisen (Regel-/Staffelpreise) liegt er in `calculatedPrices`
     * (je Staffel ein Eintrag). `calculatedPrice` enthält dann nicht den angezeigten
     * Preis. Ohne erweiterte Preise bleibt `calculatedPrice` maßgeblich.
     */
    private function resolveDisplayedPrice(SalesChannelProductEntity $product): ?CalculatedPrice
    {
        $tiers = $product->getCalculatedPrices();

        if ($tiers->count() > 0) {
            $first = null;
            foreach ($tiers as $tier) {
                if ($first === null || $tier->getQuantity() < $first->getQuantity()) {
                    $first = $tier;
                }
            }

            if ($first !== null) {
                return $first;
            }
        }

        return $product->getCalculatedPrice();
    }

    /**
     * Ermittelt den item-level Rabatt (GA4 `discount`) aus dem Streichpreis.
     *
     * Shopware liefert `ListPrice::getDiscount()` als (unitPrice - listPrice),
     * also negativ bei echtem Rabatt. GA4 erwartet einen positiven Betrag pro
     * Einheit; ohne Streichpreis gibt es keinen Rabatt (null).
     */
    private function extractItemDiscount(?CalculatedPrice $price): ?float
    {
        $listPrice = $price?->getListPrice();
        if ($listPrice === null) {
            return null;
        }

        $discount = abs($listPrice->getDiscount());

        return $discount > 0 ? $this->roundMoney($discount) : null;
    }

    /**
     * Summiert den reinen Warenwert (price * quantity) aller Items.
     * GA4 erwartet als value den Warenwert ohne Versandkosten.
     */
    private function sumItemsValue(array $items): float
    {
        $sum = 0.0;
        foreach ($items as $item) {
            $sum += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
        }

        return round($sum, 2);
    }

    /**
     * Baut das GA4 item_variant-Label aus den Varianten-Optionen eines Produkts.
     */
    private function buildVariantLabel(ProductEntity|SalesChannelProductEntity $product): ?string
    {
        $options = $product->getOptions();
        if ($options === null || $options->count() === 0) {
            return null;
        }

        $names = [];
        foreach ($options as $option) {
            $name = $option->getTranslation('name') ?? $option->getName();
            if ($name) {
                $names[] = $name;
            }
        }

        return $names === [] ? null : implode(', ', $names);
    }

    /**
     * Baut das item_variant-Label aus den im LineItem-Payload gespeicherten Optionen.
     *
     * @param array<string, mixed> $payload
     */
    private function buildVariantLabelFromPayload(array $payload): ?string
    {
        $options = $payload['options'] ?? null;
        if (!is_array($options) || $options === []) {
            return null;
        }

        $names = [];
        foreach ($options as $option) {
            $name = is_array($option) ? ($option['option'] ?? null) : null;
            if (is_string($name) && $name !== '') {
                $names[] = $name;
            }
        }

        return $names === [] ? null : implode(', ', $names);
    }

    /**
     * Spiegelt den Event-Coupon auf jedes Item (GA4 item.coupon).
     *
     * GA4 kennt `coupon` auf Event-Ebene (ganzer Warenkorb) UND auf Item-Ebene.
     * Shopware-Promotions sind eigene Line-Items und lassen sich NICHT zuverlaessig
     * einer einzelnen Produktzeile zuordnen – deshalb wird bewusst der Event-Coupon
     * 1:1 auf jedes Item kopiert (GA4-konform), statt eine fragile Pro-Produkt-Zuordnung
     * zu bauen. Nur dort angewendet, wo ein Event-Coupon existiert: begin_checkout,
     * add_shipping_info, add_payment_info, purchase. Coupons gibt es nur mit
     * Warenkorb/Bestellung -> auf view_item ist `coupon`/`item.coupon` immer leer (korrekt).
     *
     * Manueller Test:
     *   1. Produkt in den Warenkorb legen und einen Gutscheincode anwenden.
     *   2. Checkout starten (begin_checkout) bzw. Bestellung abschliessen (purchase).
     *   3. `ecommerce.coupon` traegt den Code; zusaetzlich traegt jedes
     *      `ecommerce.items[].coupon` denselben Code.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function applyCouponToItems(array $items, ?string $coupon): array
    {
        if ($coupon === null || $coupon === '') {
            return $items;
        }

        foreach ($items as &$item) {
            $item['coupon'] = $coupon;
        }
        unset($item);

        return $items;
    }

    /**
     * Liest die angewendeten Gutscheincodes aus dem Warenkorb (leere Auto-Promotions ausgenommen).
     */
    private function extractCartCoupon(Cart $cart): ?string
    {
        $codes = [];
        foreach ($cart->getLineItems() as $lineItem) {
            if ($lineItem->getType() !== LineItem::PROMOTION_LINE_ITEM_TYPE) {
                continue;
            }

            $code = $lineItem->getReferencedId();
            if (is_string($code) && $code !== '') {
                $codes[] = $code;
            }
        }

        return $codes === [] ? null : implode(', ', array_unique($codes));
    }

    /**
     * Liest die angewendeten Gutscheincodes aus der Bestellung.
     */
    private function extractOrderCoupon(OrderEntity $order): ?string
    {
        $lineItems = $order->getLineItems();
        if ($lineItems === null) {
            return null;
        }

        $codes = [];
        foreach ($lineItems as $lineItem) {
            if ($lineItem->getType() !== LineItem::PROMOTION_LINE_ITEM_TYPE) {
                continue;
            }

            $payload = $lineItem->getPayload() ?? [];
            $code = $payload['code'] ?? null;
            if (is_string($code) && $code !== '') {
                $codes[] = $code;
            }
        }

        return $codes === [] ? null : implode(', ', array_unique($codes));
    }

    private function slugify(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '_', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = strtolower(trim($text, '_'));
        $text = preg_replace('~_+~', '_', $text);

        return $text ?: 'unknown';
    }
}
