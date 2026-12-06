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
 * Erstellt die Event-Konfigurationstabelle und legt alle Standard-Events an.
 *
 * Diese Migration bildet den finalen Installations-Zustand ab (konsolidiert,
 * da es keine Bestandsinstallationen gibt). Das Schema enthält bereits die
 * Trigger-Spalten und verzichtet auf die früheren google_enabled/matomo_enabled
 * Flags (Ein-/Ausschalten erfolgt zentral über die Plugin-Konfiguration).
 */
class Migration1769592206CreateDataLayerEventConfigTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1769592206;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `wsc_datalayer_event_config` (
                `id` BINARY(16) NOT NULL,
                `event_type` VARCHAR(50) NOT NULL,
                `event_name` VARCHAR(100) NOT NULL,
                `custom_event_name` VARCHAR(100) NULL,
                `description` LONGTEXT NULL,
                `trigger_type` VARCHAR(50) NULL DEFAULT NULL,
                `trigger_route` VARCHAR(255) NULL DEFAULT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 1,
                `field_mappings` JSON NULL,
                `additional_fields` JSON NULL,
                `excluded_fields` JSON NULL,
                `position` INT NOT NULL DEFAULT 0,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq.event_name` (`event_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ');

        $this->insertDefaultEvents($connection);
    }

    private function insertDefaultEvents(Connection $connection): void
    {
        $events = [
            // --- E-Commerce Events (GA4 Enhanced Ecommerce) ---
            [
                'event_type' => 'ecommerce',
                'event_name' => 'view_item',
                'description' => 'Wird ausgelöst wenn ein Produkt angezeigt wird (Produktdetailseite)',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.detail.page',
                'position' => 10,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'view_item_list',
                'description' => 'Wird ausgelöst wenn eine Produktliste angezeigt wird (Kategorie, Listing)',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.navigation.page',
                'position' => 20,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'select_item',
                'description' => 'Wird ausgelöst wenn ein Produkt in einer Liste angeklickt wird',
                'position' => 30,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'view_cart',
                'description' => 'Wird ausgelöst wenn der Warenkorb angezeigt wird',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.checkout.cart.page',
                'position' => 40,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'add_to_cart',
                'description' => 'Wird ausgelöst wenn ein Produkt zum Warenkorb hinzugefügt wird',
                'position' => 50,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'remove_from_cart',
                'description' => 'Wird ausgelöst wenn ein Produkt aus dem Warenkorb entfernt wird',
                'position' => 60,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'add_to_wishlist',
                'description' => 'Wird ausgelöst wenn ein Produkt zur Wunschliste hinzugefügt wird',
                'position' => 70,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'begin_checkout',
                'description' => 'Wird ausgelöst wenn der Checkout gestartet wird',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.checkout.confirm.page',
                'position' => 80,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'add_shipping_info',
                'description' => 'Wird ausgelöst wenn Versandinformationen hinzugefügt werden',
                'position' => 90,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'add_payment_info',
                'description' => 'Wird ausgelöst wenn Zahlungsinformationen hinzugefügt werden',
                'position' => 100,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'purchase',
                'description' => 'Wird ausgelöst wenn eine Bestellung abgeschlossen wird',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.checkout.finish.page',
                'position' => 110,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'view_search_results',
                'description' => 'Wird ausgelöst wenn Suchergebnisse angezeigt werden (GA4-Standard für Such-Ergebnisseiten)',
                'trigger_type' => 'page_load',
                'trigger_route' => 'frontend.search.page',
                'position' => 120,
            ],
            [
                'event_type' => 'ecommerce',
                'event_name' => 'search',
                'description' => 'GA4-Empfehlungs-Event für den Suchvorgang. Wird parallel zu view_search_results gefeuert (gleiche Daten).',
                'position' => 130,
            ],

            // --- User Events ---
            [
                'event_type' => 'user',
                'event_name' => 'login',
                'description' => 'Wird ausgelöst wenn sich ein Kunde anmeldet',
                'position' => 200,
            ],
            [
                'event_type' => 'user',
                'event_name' => 'sign_up',
                'description' => 'Wird ausgelöst wenn sich ein neuer Kunde registriert',
                'position' => 210,
            ],
            [
                'event_type' => 'user',
                'event_name' => 'user_data',
                'description' => 'Nutzer-Daten Event – wird auf jeder Seite gefeuert wenn Kunde eingeloggt ist. Werte werden SHA-256 gehasht (DSGVO-konform / GA4 Enhanced Conversions).',
                'trigger_type' => 'page_load',
                'trigger_route' => '*',
                'position' => 220,
            ],

            // --- Lead Event (für Formulare, manuell/per GTM befüllbar) ---
            [
                'event_type' => 'lead',
                'event_name' => 'generate_lead',
                'description' => 'GA4-Empfehlungs-Event für Lead-Generierung (z. B. Kontakt-/Newsletter-Formular). Wird nicht automatisch gefeuert – per GTM/dataLayer auslösen.',
                'position' => 230,
            ],

            // --- Promotion Events (Storefront-JS-gesteuert) ---
            [
                'event_type' => 'promotion',
                'event_name' => 'view_promotion',
                'description' => 'Wird ausgelöst wenn eine Promotion/Banner angezeigt wird',
                'position' => 300,
            ],
            [
                'event_type' => 'promotion',
                'event_name' => 'select_promotion',
                'description' => 'Wird ausgelöst wenn eine Promotion/Banner angeklickt wird',
                'position' => 310,
            ],
        ];

        $now = (new \DateTime())->format('Y-m-d H:i:s.v');

        foreach ($events as $event) {
            $exists = $connection->fetchOne(
                'SELECT COUNT(*) FROM wsc_datalayer_event_config WHERE event_name = ?',
                [$event['event_name']]
            );

            if ($exists) {
                continue;
            }

            $connection->insert('wsc_datalayer_event_config', [
                'id' => Uuid::randomBytes(),
                'event_type' => $event['event_type'],
                'event_name' => $event['event_name'],
                'custom_event_name' => null,
                'description' => $event['description'],
                'trigger_type' => $event['trigger_type'] ?? null,
                'trigger_route' => $event['trigger_route'] ?? null,
                'active' => $event['active'] ?? 1,
                'field_mappings' => json_encode([]),
                'additional_fields' => json_encode([]),
                'excluded_fields' => json_encode([]),
                'position' => $event['position'],
                'created_at' => $now,
            ]);
        }
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
