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

namespace WSC\WSCPluginSWDatalayerGA4Matomo\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Legt die Default-Felder (DataLayer-Struktur) für alle Events an.
 *
 * Finaler GA4-konformer Installations-Zustand: Die Feldbäume enthalten genau die
 * Tokens, die der DataLayerBuilder serverseitig auch befüllt ("nur befüllbare
 * Felder"). Rein JS-gesteuerte Events (select_item, view_promotion,
 * select_promotion, add_to_wishlist) erhalten bewusst keine Server-Felder – ihre
 * Werte liefert das Storefront-JS direkt.
 *
 * WICHTIG: Läuft NACH den beiden Tabellen-Migrationen.
 */
class Migration1769592220InsertDefaultEventFields extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1769592220;
    }

    public function update(Connection $connection): void
    {
        if (!$this->tablesExist($connection)) {
            return;
        }

        $events = $connection->fetchAllAssociative(
            'SELECT HEX(id) as id, event_name FROM wsc_datalayer_event_config'
        );

        foreach ($events as $event) {
            $fields = $this->getDefaultFieldsForEvent($event['event_name']);
            if ($fields !== []) {
                $this->insertFieldsRecursive($connection, $event['id'], $fields);
            }
        }
    }

    private function tablesExist(Connection $connection): bool
    {
        $configTable = $connection->fetchOne(
            "SELECT COUNT(*) FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'wsc_datalayer_event_config'"
        );

        $fieldTable = $connection->fetchOne(
            "SELECT COUNT(*) FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'wsc_datalayer_event_field'"
        );

        return (bool) $configTable && (bool) $fieldTable;
    }

    /**
     * @param array<int, array<string, mixed>> $fields
     */
    private function insertFieldsRecursive(
        Connection $connection,
        string $eventConfigId,
        array $fields,
        ?string $parentId = null,
        ?string $previousId = null
    ): ?string {
        $lastId = $previousId;

        foreach ($fields as $field) {
            $fieldId = Uuid::randomBytes();

            $children = $field['children'] ?? [];

            $exists = $connection->fetchOne(
                'SELECT COUNT(*) FROM wsc_datalayer_event_field
                WHERE event_config_id = ? AND name = ? AND parent_id <=> ?',
                [hex2bin($eventConfigId), $field['name'], $parentId ? hex2bin($parentId) : null]
            );

            if ($exists) {
                continue;
            }

            $connection->insert('wsc_datalayer_event_field', [
                'id' => $fieldId,
                'event_config_id' => hex2bin($eventConfigId),
                'parent_id' => $parentId ? hex2bin($parentId) : null,
                'after_id' => $lastId ? hex2bin($lastId) : null,
                'child_count' => count($children),
                'name' => $field['name'],
                'value' => $field['value'] ?? null,
                'enabled' => ($field['enabled'] ?? true) ? 1 : 0,
                'description' => $field['description'] ?? null,
                'is_default' => 1,
                'on_event' => 0,
                'event_name' => null,
                'hash_algorithm' => $field['hash_algorithm'] ?? null,
                'created_at' => (new \DateTime())->format('Y-m-d H:i:s.v'),
                'updated_at' => null,
            ]);

            $lastId = Uuid::fromBytesToHex($fieldId);

            if ($children !== []) {
                $this->insertFieldsRecursive($connection, $eventConfigId, $children, $lastId);
            }
        }

        return $lastId;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDefaultFieldsForEvent(string $eventName): array
    {
        return match ($eventName) {
            'view_item' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->items($this->catalogItemFields()),
                ]),
            ],
            'view_item_list' => [
                $this->ecommerce([
                    $this->field('item_list_id', '{item_list_id}', 'Listen-ID'),
                    $this->field('item_list_name', '{item_list_name}', 'Listenname'),
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->items($this->listItemFields()),
                ]),
            ],
            'add_to_cart', 'remove_from_cart' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->items($this->cartItemFields()),
                ]),
            ],
            'view_cart' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->field('affiliation', '{affiliation}', 'Shopware Affiliate-Code'),
                    $this->field('campaign', '{campaign}', 'Shopware Campaign-Code'),
                    $this->items($this->cartItemFields()),
                ]),
            ],
            'begin_checkout' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->field('coupon', '{coupon}', 'Gutscheincode'),
                    $this->field('affiliation', '{affiliation}', 'Shopware Affiliate-Code'),
                    $this->field('campaign', '{campaign}', 'Shopware Campaign-Code'),
                    $this->items($this->checkoutItemFields()),
                ]),
            ],
            'add_shipping_info' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->field('shipping_tier', '{shipping_tier}', 'Versandart'),
                    $this->field('coupon', '{coupon}', 'Gutscheincode'),
                    $this->field('affiliation', '{affiliation}', 'Shopware Affiliate-Code'),
                    $this->field('campaign', '{campaign}', 'Shopware Campaign-Code'),
                    $this->items($this->checkoutItemFields()),
                ]),
            ],
            'add_payment_info' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->field('payment_type', '{payment_type}', 'Zahlart'),
                    $this->field('coupon', '{coupon}', 'Gutscheincode'),
                    $this->field('affiliation', '{affiliation}', 'Shopware Affiliate-Code'),
                    $this->field('campaign', '{campaign}', 'Shopware Campaign-Code'),
                    $this->items($this->checkoutItemFields()),
                ]),
            ],
            'purchase' => [
                $this->ecommerce([
                    $this->field('transaction_id', '{transaction_id}', 'Transaktions-ID (Bestellnummer)'),
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('value', '{value}', 'Gesamtwert'),
                    $this->field('tax', '{tax}', 'Steuern'),
                    $this->field('shipping', '{shipping}', 'Versandkosten'),
                    $this->field('coupon', '{coupon}', 'Gutscheincode'),
                    $this->field('affiliation', '{affiliation}', 'Shopware Affiliate-Code'),
                    $this->field('campaign', '{campaign}', 'Shopware Campaign-Code'),
                    $this->items($this->purchaseItemFields()),
                ]),
            ],
            'view_search_results', 'search' => [
                $this->ecommerce([
                    $this->field('currency', '{currency}', 'Währung'),
                    $this->field('search_term', '{search_term}', 'Suchbegriff'),
                    $this->items($this->searchItemFields()),
                ]),
            ],
            'generate_lead' => [
                $this->field('currency', '{currency}', 'Währung'),
                $this->field('value', '{value}', 'Lead-Wert'),
            ],
            'login', 'sign_up' => [
                $this->field('method', '{method}', 'Login-/Registrierungs-Methode'),
                $this->userDataObject(),
            ],
            'user_data' => [
                $this->userDataObject(),
            ],
            // Rein JS-gesteuerte Events haben keine Server-Felder.
            default => [],
        };
    }

    /**
     * ecommerce-Wrapper-Objekt.
     *
     * @param array<int, array<string, mixed>> $children
     * @return array<string, mixed>
     */
    private function ecommerce(array $children): array
    {
        return [
            'name' => 'ecommerce',
            'description' => 'E-Commerce Daten',
            'children' => $children,
        ];
    }

    /**
     * items-Array-Objekt.
     *
     * @param array<int, array<string, mixed>> $children
     * @return array<string, mixed>
     */
    private function items(array $children): array
    {
        return [
            'name' => 'items',
            'description' => 'Produkt-Array',
            'children' => $children,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function field(string $name, ?string $value, string $description, bool $enabled = true, ?string $hashAlgorithm = null): array
    {
        return [
            'name' => $name,
            'value' => $value,
            'description' => $description,
            'enabled' => $enabled,
            'hash_algorithm' => $hashAlgorithm,
        ];
    }

    /**
     * Item-Felder für Katalog-Events (view_item) – inkl. Breadcrumb-Kategorien.
     *
     * @return array<int, array<string, mixed>>
     */
    private function catalogItemFields(): array
    {
        return [
            $this->field('item_id', '{item.id}', 'Produkt-ID (SKU)'),
            $this->field('item_name', '{item.label}', 'Produktname'),
            $this->field('item_brand', '{item.manufacturer.name}', 'Marke'),
            $this->field('item_variant', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->field('item_category', '{breadcrumb.category1}', 'Kategorie Ebene 1'),
            $this->field('item_category2', '{breadcrumb.category2}', 'Kategorie Ebene 2'),
            $this->field('item_category3', '{breadcrumb.category3}', 'Kategorie Ebene 3'),
            $this->field('item_category4', '{breadcrumb.category4}', 'Kategorie Ebene 4'),
            $this->field('item_category5', '{breadcrumb.category5}', 'Kategorie Ebene 5'),
            $this->field('price', '{item.price}', 'Preis'),
            $this->field('discount', '{item.discount}', 'Rabatt (aus Streichpreis)'),
            $this->field('quantity', '{item.quantity}', 'Menge'),
        ];
    }

    /**
     * Item-Felder für Listen-Events (view_item_list) – mit Position, ohne Menge.
     *
     * @return array<int, array<string, mixed>>
     */
    private function listItemFields(): array
    {
        return [
            $this->field('item_id', '{item.id}', 'Produkt-ID (SKU)'),
            $this->field('item_name', '{item.label}', 'Produktname'),
            $this->field('item_brand', '{item.manufacturer.name}', 'Marke'),
            $this->field('item_variant', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->field('item_category', '{breadcrumb.category1}', 'Kategorie Ebene 1'),
            $this->field('item_category2', '{breadcrumb.category2}', 'Kategorie Ebene 2'),
            $this->field('item_category3', '{breadcrumb.category3}', 'Kategorie Ebene 3'),
            $this->field('item_category4', '{breadcrumb.category4}', 'Kategorie Ebene 4'),
            $this->field('item_category5', '{breadcrumb.category5}', 'Kategorie Ebene 5'),
            $this->field('price', '{item.price}', 'Preis'),
            $this->field('discount', '{item.discount}', 'Rabatt (aus Streichpreis)'),
            $this->field('index', '{item.index}', 'Position in der Liste'),
        ];
    }

    /**
     * Item-Felder für Such-Events – Einzelkategorie statt Breadcrumb (keine
     * Breadcrumb-Hierarchie auf der Suchseite).
     *
     * @return array<int, array<string, mixed>>
     */
    private function searchItemFields(): array
    {
        return [
            $this->field('item_id', '{item.id}', 'Produkt-ID (SKU)'),
            $this->field('item_name', '{item.label}', 'Produktname'),
            $this->field('item_brand', '{item.manufacturer.name}', 'Marke'),
            $this->field('item_variant', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->field('item_category', '{item.category}', 'Kategorie'),
            $this->field('price', '{item.price}', 'Preis'),
            $this->field('discount', '{item.discount}', 'Rabatt (aus Streichpreis)'),
            $this->field('index', '{item.index}', 'Position in der Liste'),
        ];
    }

    /**
     * Item-Felder für Warenkorb-Events (add/remove/view_cart).
     *
     * @return array<int, array<string, mixed>>
     */
    private function cartItemFields(): array
    {
        return [
            $this->field('item_id', '{item.id}', 'Produkt-ID (SKU)'),
            $this->field('item_name', '{item.label}', 'Produktname'),
            $this->field('item_brand', '{item.manufacturer.name}', 'Marke'),
            $this->field('item_variant', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->field('price', '{item.price}', 'Preis'),
            $this->field('discount', '{item.discount}', 'Rabatt (aus Streichpreis)'),
            $this->field('quantity', '{item.quantity}', 'Menge'),
        ];
    }

    /**
     * Item-Felder für Checkout-Events – zusätzlich gespiegelter Item-Coupon.
     *
     * @return array<int, array<string, mixed>>
     */
    private function checkoutItemFields(): array
    {
        return array_merge($this->cartItemFields(), [
            $this->field('coupon', '{item.coupon}', 'Item-Gutschein (gespiegelt vom Event-Coupon)'),
        ]);
    }

    /**
     * Item-Felder für purchase – der Builder liefert hier keine Marke/Kategorie.
     *
     * @return array<int, array<string, mixed>>
     */
    private function purchaseItemFields(): array
    {
        return [
            $this->field('item_id', '{item.id}', 'Produkt-ID (SKU)'),
            $this->field('item_name', '{item.label}', 'Produktname'),
            $this->field('item_variant', '{item.variant}', 'Varianten-Bezeichnung'),
            $this->field('price', '{item.price}', 'Preis'),
            $this->field('discount', '{item.discount}', 'Rabatt (aus Streichpreis)'),
            $this->field('quantity', '{item.quantity}', 'Menge'),
            $this->field('coupon', '{item.coupon}', 'Item-Gutschein (gespiegelt vom Event-Coupon)'),
        ];
    }

    /**
     * user_data-Objekt für login/sign_up/user_data – Werte werden via
     * hash_algorithm (SHA-256) gehasht (DSGVO-konform, GA4 Enhanced Conversions).
     * Nur E-Mail standardmäßig aktiv; weitere Felder optional aktivierbar.
     *
     * @return array<string, mixed>
     */
    private function userDataObject(): array
    {
        return [
            'name' => 'user_data',
            'description' => 'Nutzer-Daten Objekt (SHA-256 gehasht)',
            'children' => [
                $this->field('email', '{customer.email}', 'E-Mail (SHA-256 gehasht)', true, 'sha256'),
                $this->field('phone_number', '{customer.defaultBillingAddress.phoneNumber}', 'Telefonnummer (SHA-256 gehasht)', false, 'sha256'),
                $this->field('first_name', '{customer.firstName}', 'Vorname (SHA-256 gehasht)', false, 'sha256'),
                $this->field('last_name', '{customer.lastName}', 'Nachname (SHA-256 gehasht)', false, 'sha256'),
                $this->field('city', '{customer.defaultBillingAddress.city}', 'Stadt (SHA-256 gehasht)', false, 'sha256'),
                $this->field('postal_code', '{customer.defaultBillingAddress.zipcode}', 'PLZ (SHA-256 gehasht)', false, 'sha256'),
                $this->field('country', '{customer.defaultBillingAddress.country.iso}', 'Land ISO (SHA-256 gehasht)', false, 'sha256'),
            ],
        ];
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
