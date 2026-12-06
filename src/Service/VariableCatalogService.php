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

/**
 * Liefert pro Event den festen Katalog der verfuegbaren Platzhalter-Variablen.
 *
 * Quelle ist bewusst ein festes Schema (kein Debug-Capture): Felder wie
 * {coupon} oder {affiliation} sollen im Admin immer auswaehlbar sein, auch wenn
 * sie in einem konkreten Debug-Lauf nie aufgetreten sind.
 */
class VariableCatalogService
{
    /**
     * Vollstaendigen Variablen-Katalog fuer ein Event liefern.
     *
     * @return list<array{group: string, token: string, label: string}>
     */
    public function getCatalogForEvent(string $eventName): array
    {
        return match ($eventName) {
            'view_item' => $this->merge(
                $this->coreValueFields(),
                $this->itemFields(),
                $this->breadcrumbFields(),
                $this->contextFields(),
            ),
            'view_item_list' => $this->merge(
                [$this->currency()],
                $this->listFields(),
                $this->itemFields(),
                $this->breadcrumbFields(),
                $this->contextFields(),
                $this->customerFields(),
            ),
            // Marketing-Felder bewusst NICHT angeboten: Bei add/remove übergibt Shopware
            // nur die einzelne Position, kein Cart -> coupon/affiliation/campaign sind hier
            // nicht befuellbar.
            'add_to_cart', 'remove_from_cart' => $this->merge(
                $this->coreValueFields(),
                $this->itemFields(),
                $this->contextFields(),
            ),
            'view_cart' => $this->merge(
                $this->coreValueFields(),
                $this->marketingFields(),
                $this->itemFields(),
                $this->contextFields(),
            ),
            'begin_checkout' => $this->merge(
                $this->coreValueFields(),
                $this->marketingFields(),
                $this->itemFields(),
                $this->contextFields(),
            ),
            'add_shipping_info' => $this->merge(
                $this->coreValueFields(),
                $this->marketingFields(),
                [$this->shippingTier()],
                $this->itemFields(),
                $this->contextFields(),
            ),
            'add_payment_info' => $this->merge(
                $this->coreValueFields(),
                $this->marketingFields(),
                [$this->paymentType()],
                $this->itemFields(),
                $this->contextFields(),
            ),
            'purchase' => $this->merge(
                $this->orderFields(),
                $this->marketingFields(),
                $this->itemFields(),
                $this->customerFields(),
                $this->contextFields(),
            ),
            'search', 'view_search_results' => $this->merge(
                [$this->searchTerm(), $this->currency()],
                $this->itemFields(),
                $this->contextFields(),
            ),
            'select_item' => $this->merge(
                $this->listFields(),
                $this->itemFields(),
                $this->contextFields(),
            ),
            'login', 'sign_up' => $this->merge(
                $this->customerFields(),
                $this->contextFields(),
            ),
            'generate_lead' => $this->merge(
                $this->coreValueFields(),
                $this->customerFields(),
                $this->contextFields(),
            ),
            default => $this->merge(
                $this->coreValueFields(),
                $this->marketingFields(),
                $this->itemFields(),
                $this->contextFields(),
            ),
        };
    }

    /**
     * @param list<array{group: string, token: string, label: string}> ...$groups
     * @return list<array{group: string, token: string, label: string}>
     */
    private function merge(array ...$groups): array
    {
        return array_merge(...$groups);
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function entry(string $group, string $token, string $label): array
    {
        return ['group' => $group, 'token' => $token, 'label' => $label];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function coreValueFields(): array
    {
        return [
            $this->currency(),
            $this->entry('Allgemein', '{value}', 'Gesamtwert (Warenwert)'),
        ];
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function currency(): array
    {
        return $this->entry('Allgemein', '{currency}', 'Waehrung (ISO, z. B. EUR)');
    }

    /**
     * Event-Ebene Marketing-Felder, durchgaengig fuer alle E-Commerce-Events.
     *
     * @return list<array{group: string, token: string, label: string}>
     */
    private function marketingFields(): array
    {
        return [
            $this->coupon(),
            $this->affiliation(),
            $this->campaign(),
        ];
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function coupon(): array
    {
        return $this->entry('Marketing', '{coupon}', 'Gutschein-/Promotion-Code');
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function affiliation(): array
    {
        return $this->entry('Marketing', '{affiliation}', 'Shopware Affiliate-Code (URL-Parameter affiliate-code)');
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function campaign(): array
    {
        return $this->entry('Marketing', '{campaign}', 'Shopware Campaign-Code (URL-Parameter campaign-code)');
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function shippingTier(): array
    {
        return $this->entry('Checkout', '{shipping_tier}', 'Versandart (bei Versand-Info)');
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function paymentType(): array
    {
        return $this->entry('Checkout', '{payment_type}', 'Zahlart (bei Zahlungs-Info)');
    }

    /**
     * @return array{group: string, token: string, label: string}
     */
    private function searchTerm(): array
    {
        return $this->entry('Suche', '{search_term}', 'Suchbegriff');
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function listFields(): array
    {
        return [
            $this->entry('Liste', '{item_list_id}', 'Listen-ID (Kategorie/Listing)'),
            $this->entry('Liste', '{item_list_name}', 'Listen-Name (Kategorie/Listing)'),
        ];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function orderFields(): array
    {
        return [
            $this->entry('Bestellung', '{transaction_id}', 'Bestellnummer/Transaktions-ID'),
            $this->currency(),
            $this->entry('Bestellung', '{value}', 'Bestellwert'),
            $this->entry('Bestellung', '{tax}', 'Steueranteil'),
            $this->entry('Bestellung', '{shipping}', 'Versandkosten'),
        ];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function itemFields(): array
    {
        return [
            $this->entry('Item', '{item.id}', 'Produkt-ID (SKU/Artikelnummer)'),
            $this->entry('Item', '{item.label}', 'Produktname'),
            $this->entry('Item', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->entry('Item', '{item.price}', 'Einzelpreis'),
            $this->entry('Item', '{item.quantity}', 'Menge'),
            $this->entry('Item', '{item.manufacturer.name}', 'Hersteller/Marke'),
            $this->entry('Item', '{item.category}', 'Kategorie (erste, falls verfuegbar)'),
            $this->entry('Item', '{item.coupon}', 'Item-Gutschein (gespiegelt vom Event-Coupon)'),
            $this->entry('Item', '{item.discount}', 'Item-Rabatt (pro Produkt)'),
        ];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function breadcrumbFields(): array
    {
        return [
            $this->entry('Breadcrumb', '{breadcrumb.category1}', 'Kategorie Ebene 1'),
            $this->entry('Breadcrumb', '{breadcrumb.category2}', 'Kategorie Ebene 2'),
            $this->entry('Breadcrumb', '{breadcrumb.category3}', 'Kategorie Ebene 3'),
            $this->entry('Breadcrumb', '{breadcrumb.category4}', 'Kategorie Ebene 4'),
            $this->entry('Breadcrumb', '{breadcrumb.category5}', 'Kategorie Ebene 5'),
        ];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function customerFields(): array
    {
        return [
            $this->entry('Kunde', '{customer.email}', 'E-Mail'),
            $this->entry('Kunde', '{customer.firstName}', 'Vorname'),
            $this->entry('Kunde', '{customer.lastName}', 'Nachname'),
            $this->entry('Kunde', '{customer.customerNumber}', 'Kundennummer'),
            $this->entry('Kunde', '{customer.customerGroup.name}', 'Kundengruppe'),
            $this->entry('Kunde', '{customer.defaultBillingAddress.city}', 'Rechnungsadresse: Stadt'),
            $this->entry('Kunde', '{customer.defaultBillingAddress.zipcode}', 'Rechnungsadresse: PLZ'),
            $this->entry('Kunde', '{customer.defaultBillingAddress.country.iso}', 'Rechnungsadresse: Land (ISO)'),
        ];
    }

    /**
     * @return list<array{group: string, token: string, label: string}>
     */
    private function contextFields(): array
    {
        return [
            $this->entry('Kontext', '{context.currency.isoCode}', 'Waehrung aus Sales-Channel'),
            $this->entry('Kontext', '{context.salesChannel.name}', 'Sales-Channel-Name'),
        ];
    }
}
