/*
 * This file is part of wsc_swplugin_datalayerga4matomo.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

const Plugin = window.PluginBaseClass;

export default class WscDataLayerPlugin extends Plugin {
    static options = {
        productLinkSelector: '.product-box a.product-name, .product-box .product-image-link',
        productBoxSelector: '.product-box',
        promotionSelector: '[data-wsc-promotion]',
        removeFromCartSelector: '.line-item-remove-button',
        quantityChangeSelector: '.js-quantity-selector',
        compareSelector: '[data-compare-product-id], [data-product-compare-add], [data-product-compare-remove], [data-compare-add], [data-compare-remove], .product-compare-button, .compare-button',
        debug: false,
    };

    init() {
        this.debug = window.wscDataLayerDebug || this.options.debug;
        this.pushedEvents = new Map();

        this._registerProductClickEvents();
        this._registerPromotionEvents();
        this._observePromotions();
        this._registerCartEvents();
        this._registerWishlistEvents();
        this._registerCompareEvents();
        this._pushCheckoutInfoEvents();

        if (this.debug) {
            console.warn('[WSC DataLayer Plugin] Initialized');
        }
    }

    _registerProductClickEvents() {
        document.addEventListener('click', this._onProductClick.bind(this));
    }

    _onProductClick(event) {
        const link = event.target.closest(this.options.productLinkSelector);
        if (!link) {
            return;
        }

        const productBox = link.closest(this.options.productBoxSelector);
        const productData = this._extractProductData(productBox);
        if (!productData) {
            return;
        }

        this._pushDataLayer({
            event: 'select_item',
            ecommerce: {
                items: [productData],
            },
        });
    }

    _registerPromotionEvents() {
        document.addEventListener('click', this._onPromotionClick.bind(this));
    }

    _onPromotionClick(event) {
        const promotion = event.target.closest(this.options.promotionSelector);
        if (!promotion) {
            return;
        }

        const promotionData = this._extractPromotionData(promotion);
        if (!promotionData) {
            return;
        }

        this._pushDataLayer({
            event: 'select_promotion',
            ecommerce: {
                items: [promotionData],
            },
        });
    }

    _observePromotions() {
        if (typeof IntersectionObserver === 'undefined') {
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !entry.target.dataset.wscPromotionViewed) {
                    entry.target.dataset.wscPromotionViewed = 'true';
                    this._onPromotionView(entry.target);
                }
            });
        }, {
            threshold: 0.5,
        });

        document.querySelectorAll(this.options.promotionSelector).forEach((promotion) => {
            observer.observe(promotion);
        });
    }

    _onPromotionView(element) {
        const promotionData = this._extractPromotionData(element);
        if (!promotionData) {
            return;
        }

        this._pushDataLayer({
            event: 'view_promotion',
            ecommerce: {
                items: [promotionData],
            },
        });
    }

    _registerCartEvents() {
        this._subscribeToPluginEvent('AddToCart', 'beforeFormSubmit', this._onAddToCart.bind(this));
        document.addEventListener('click', this._onRemoveFromCart.bind(this));
        document.addEventListener('change', this._onCartQuantityChange.bind(this));
    }

    _onAddToCart(event) {
        const formData = event.detail;
        const form = event.target;
        const productId = this._extractProductIdFromFormData(formData);
        if (!productId) {
            return;
        }

        const quantity = this._parseNumber(formData.get(`lineItems[${productId}][quantity]`)) || 1;
        const item = this._extractProductData(form, productId, quantity) || { item_id: productId, quantity };
        item.quantity = quantity;

        this._pushDataLayer({
            event: 'add_to_cart',
            ecommerce: {
                currency: this._getCurrency(),
                value: this._calculateItemValue(item),
                items: [item],
            },
        });
    }

    _onRemoveFromCart(event) {
        const button = event.target.closest(this.options.removeFromCartSelector);
        if (!button) {
            return;
        }

        const productId = button.getAttribute('data-product-id');
        const item = this._extractLineItemData(productId) || { item_id: productId };
        if (!item.item_id) {
            return;
        }

        this._pushDataLayer({
            event: 'remove_from_cart',
            ecommerce: {
                currency: this._getCartProperties().currency || this._getCurrency(),
                value: this._calculateItemValue(item),
                items: [item],
            },
        });
    }

    _onCartQuantityChange(event) {
        const input = event.target.closest(this.options.quantityChangeSelector);
        if (!input) {
            return;
        }

        const productId = this._extractLineItemIdFromQuantityInput(input);
        const item = this._extractLineItemData(productId);
        const newQuantity = this._parseNumber(input.value);
        if (!item || newQuantity === undefined) {
            return;
        }

        const oldQuantity = this._parseNumber(item.quantity) || 0;
        const delta = newQuantity - oldQuantity;
        if (!delta) {
            return;
        }

        const changedItem = { ...item, quantity: Math.abs(delta) };

        this._pushDataLayer({
            event: delta > 0 ? 'add_to_cart' : 'remove_from_cart',
            ecommerce: {
                currency: this._getCartProperties().currency || this._getCurrency(),
                value: this._calculateItemValue(changedItem),
                items: [changedItem],
            },
        });
    }

    _extractLineItemIdFromQuantityInput(input) {
        const group = input.closest('[id^="line-item-quantity-group-"]');
        return group ? group.id.replace('line-item-quantity-group-', '') : null;
    }

    _registerWishlistEvents() {
        this._subscribeToPluginEvent('WishlistStorage', 'Wishlist/onProductAdded', (event) => {
            this._pushWishlistEvent('add_to_wishlist', event.detail?.productId);
        });

        this._subscribeToPluginEvent('WishlistStorage', 'Wishlist/onProductRemoved', (event) => {
            this._pushWishlistEvent('remove_from_wishlist', event.detail?.productId);
        });

        document.addEventListener('submit', this._onWishlistFormSubmit.bind(this));
    }

    _onWishlistFormSubmit(event) {
        const form = event.target;
        if (!form.classList?.contains('product-wishlist-form')) {
            return;
        }

        const action = form.getAttribute('action') || '';
        const removeMatch = action.match(/\/wishlist\/product\/delete\/([a-f0-9-]+)/i);
        if (removeMatch) {
            this._pushWishlistEvent('remove_from_wishlist', removeMatch[1], form);
        }
    }

    _pushWishlistEvent(eventName, productId, fallbackElement = null) {
        if (!productId) {
            return;
        }

        const item = this._extractProductData(fallbackElement, productId) || this._extractLineItemData(productId) || { item_id: productId };

        this._pushDataLayer({
            event: eventName,
            ecommerce: {
                currency: this._getCurrency(),
                value: this._calculateItemValue(item),
                items: [item],
            },
        });
    }

    _registerCompareEvents() {
        document.addEventListener('click', this._onCompareClick.bind(this));
    }

    _onCompareClick(event) {
        const button = event.target.closest(this.options.compareSelector);
        if (!button) {
            return;
        }

        const productId = button.dataset.compareProductId || button.dataset.productId || button.value;
        const item = this._extractProductData(button, productId) || { item_id: productId };
        if (!item.item_id) {
            return;
        }

        const removesProduct = button.matches('[data-product-compare-remove], [data-compare-remove]')
            || button.classList.contains('is-added')
            || button.getAttribute('aria-pressed') === 'true';

        this._pushDataLayer({
            event: removesProduct ? 'remove_from_compare' : 'add_to_compare',
            ecommerce: {
                items: [item],
            },
        });
    }

    _pushCheckoutInfoEvents() {
        if (!document.body.classList.contains('is-act-confirmpage')) {
            return;
        }

        const items = this._getLineItems();
        if (items.length === 0) {
            return;
        }

        const properties = this._getCartProperties();
        const shippingTier = this._getSelectedMethodName('.shipping-method-input:checked', '.shipping-method-radio', '.shipping-method-description strong');
        const paymentType = this._getSelectedMethodName('.payment-method-input:checked', '.payment-method-radio', '.payment-method-description strong');

        if (shippingTier) {
            this._pushDataLayer({
                event: 'add_shipping_info',
                ecommerce: {
                    ...properties,
                    shipping_tier: shippingTier,
                    items,
                },
            });
        }

        if (paymentType) {
            this._pushDataLayer({
                event: 'add_payment_info',
                ecommerce: {
                    ...properties,
                    payment_type: paymentType,
                    items,
                },
            });
        }
    }

    _getGraduatedPrice(quantity) {
        const rows = Array.from(document.querySelectorAll('.product-block-prices-grid .product-block-prices-body .product-block-prices-row'));
        if (!rows.length) {
            return undefined;
        }

        for (let index = 0; index < rows.length; index += 1) {
            const row = rows[index];
            const threshold = this._parseNumber(row.querySelector('.product-block-prices-quantity')?.textContent);
            // The visible price cell is locale-formatted (e.g. "1,010.52" in English
            // shops) and unsafe to re-parse with _parseNumber's German-style comma
            // handling. The itemprop="price" meta content is the raw, unformatted
            // Twig-rendered number and is safe to parse regardless of shop locale.
            const price = this._parseNumber(row.querySelector('meta[itemprop="price"]')?.content);

            if (index === rows.length - 1 || (threshold !== undefined && quantity <= threshold)) {
                return price;
            }
        }

        return undefined;
    }

    _extractProductData(element = null, productId = null, quantity = 1) {
        const productBox = this._findProductBox(element, productId);
        const productInfo = productBox?.dataset.productInformation || productBox?.dataset.productInfo;

        if (productInfo) {
            try {
                const info = JSON.parse(productInfo);
                return {
                    item_id: info.sku || info.id || productId,
                    item_name: info.name,
                    price: this._parseNumber(info.price),
                    item_brand: info.brand,
                    quantity: 1,
                };
            } catch (e) {
                if (this.debug) {
                    console.warn('[WSC DataLayer Plugin] Could not parse product info:', e);
                }
            }
        }

        const detailName = document.querySelector('.product-detail-name')?.textContent?.trim();
        const detailPrice = this._getGraduatedPrice(quantity) ?? this._parseNumber(document.querySelector('meta[property="product:price:amount"]')?.content);
        if (detailName && (productId || element?.closest?.('#productDetailPageBuyProductForm'))) {
            const detailSku = document.querySelector('.product-detail-ordernumber')?.textContent?.trim();
            return {
                item_id: detailSku || productId || 'unknown',
                item_name: detailName,
                price: detailPrice,
                item_brand: document.querySelector('[itemprop="brand"] [itemprop="name"]')?.content,
                quantity: 1,
            };
        }

        const itemName = productBox?.querySelector('.product-name')?.textContent?.trim();
        if (!productId && !itemName) {
            return null;
        }

        return {
            item_id: productId || productBox?.dataset.productId || 'unknown',
            item_name: itemName,
            price: this._parseNumber(productBox?.querySelector('.product-price')?.textContent),
            quantity: 1,
        };
    }

    _extractPromotionData(element) {
        const promotionId = element.dataset.wscPromotionId;
        const promotionName = element.dataset.wscPromotionName;
        const creativeName = element.dataset.wscCreativeName;
        const creativeSlot = element.dataset.wscCreativeSlot;

        if (!promotionId && !promotionName) {
            return null;
        }

        return {
            promotion_id: promotionId || 'unknown',
            promotion_name: promotionName || 'Unknown Promotion',
            creative_name: creativeName || undefined,
            creative_slot: creativeSlot || undefined,
        };
    }

    _extractProductIdFromFormData(formData) {
        if (!formData?.forEach) {
            return null;
        }

        let productId = null;
        formData.forEach((value, key) => {
            if (key.endsWith('[id]')) {
                productId = value;
            }
        });

        return productId;
    }

    _extractLineItemData(productId) {
        const lineItem = productId ? document.querySelector(`.hidden-line-item[data-id="${productId}"]`) : null;
        if (!lineItem) {
            return null;
        }

        return {
            item_id: lineItem.getAttribute('data-sku') || lineItem.getAttribute('data-id'),
            item_name: lineItem.getAttribute('data-name'),
            quantity: this._parseNumber(lineItem.getAttribute('data-quantity')) || 1,
            price: this._parseNumber(lineItem.getAttribute('data-price')),
            item_brand: lineItem.getAttribute('data-brand'),
            ...this._getCategoriesFromElement(lineItem),
        };
    }

    _getLineItems() {
        return Array.from(document.querySelectorAll('.hidden-line-items-information .hidden-line-item'))
            .map((lineItem) => this._extractLineItemData(lineItem.getAttribute('data-id')))
            .filter(Boolean);
    }

    _getCartProperties() {
        const container = document.querySelector('.hidden-line-items-information');
        if (!container) {
            return {};
        }

        return {
            currency: container.getAttribute('data-currency'),
            shipping: this._parseNumber(container.getAttribute('data-shipping')),
            value: this._parseNumber(container.getAttribute('data-value')),
            tax: this._parseNumber(container.getAttribute('data-tax')),
        };
    }

    _getCategoriesFromElement(element) {
        const categories = {};

        for (let index = 1; index <= 5; index += 1) {
            const category = element.getAttribute(`data-category-${index}`);
            if (!category) {
                break;
            }

            categories[index === 1 ? 'item_category' : `item_category${index}`] = category;
        }

        return categories;
    }

    _findProductBox(element = null, productId = null) {
        return element?.closest?.(this.options.productBoxSelector)
            || (productId ? document.querySelector(`.product-wishlist-${productId}`)?.closest(this.options.productBoxSelector) : null);
    }

    _getSelectedMethodName(inputSelector, wrapperSelector, labelSelector) {
        const input = document.querySelector(inputSelector);
        return input?.closest(wrapperSelector)?.querySelector(labelSelector)?.textContent?.trim() || '';
    }

    _subscribeToPluginEvent(pluginName, eventName, callback) {
        let instances;
        try {
            instances = window.PluginManager.getPluginInstances(pluginName);
        } catch {
            return;
        }

        if (!instances?.length) {
            return;
        }

        instances.forEach((pluginInstance) => {
            pluginInstance.$emitter.subscribe(eventName, callback);
        });
    }

    _calculateItemValue(item) {
        const price = this._parseNumber(item.price);
        const quantity = this._parseNumber(item.quantity) || 1;

        return price ? price * quantity : undefined;
    }

    _getCurrency() {
        return document.querySelector('meta[property="product:price:currency"]')?.content || window.currencyIsoCode;
    }

    _parseNumber(value) {
        if (typeof value === 'number') {
            return value;
        }

        if (!value) {
            return undefined;
        }

        const normalized = String(value)
            .replace(/[^\d,.-]/g, '')
            .replace(',', '.');

        const parsed = parseFloat(normalized);
        return Number.isNaN(parsed) ? undefined : parsed;
    }

    _pushDataLayer(eventData) {
        if (!eventData?.event || this._isDuplicateEvent(eventData)) {
            return;
        }

        // Route interaction events through the consent queue as well, so they are
        // buffered until consent is granted instead of firing immediately.
        if (typeof window.wscQueueOrPushEvent === 'function') {
            window.wscQueueOrPushEvent(eventData);
        } else if (typeof window.wscPushDataLayer === 'function') {
            window.wscPushDataLayer(eventData);
        } else if (window.dataLayer) {
            window.dataLayer.push({ ecommerce: null });
            window.dataLayer.push(eventData);
        }

        if (this.debug) {
            console.warn('[WSC DataLayer Plugin] Event pushed:', eventData);
        }
    }

    _isDuplicateEvent(eventData) {
        const key = JSON.stringify({
            event: eventData.event,
            value: eventData.ecommerce?.value,
            items: eventData.ecommerce?.items?.map((item) => ({
                item_id: item.item_id,
                quantity: item.quantity,
            })),
        });
        const now = Date.now();
        const lastPush = this.pushedEvents.get(key);

        this.pushedEvents.set(key, now);
        if (lastPush && now - lastPush < 1000) {
            return true;
        }

        return false;
    }
}
