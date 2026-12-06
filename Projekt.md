# AGENT.md – WSCPluginSWDatalayerGA4Matomo

## Projektübersicht

Bestehendes Shopware 6.7 Plugin für Google Tag Manager (GTM), Google Analytics 4 (GA4) und Matomo Tag Manager Integration. Das Plugin ist **bereits installiert und in Betrieb** – es geht ausschließlich um Bugfixes und Verbesserungen, **kein Neuaufbau**.

Plugin-Klasse: `WSC\WSCPluginSWDatalayerGA4Matomo\WSCPluginSWDatalayerGA4Matomo`
Namespace-Root: `WSC\WSCPluginSWDatalayerGA4Matomo`
Shopware-Kompatibilität: `6.7.7.0+`
PHP: `8.1+`

---

## Entwicklungsumgebung

- **Lokale Entwicklung:** DDEV
- **IDE:** PHPStorm
- **Git:** Self-hosted GitLab (kein GitHub)
- **CI/CD:** GitLab CI (`.gitlab-ci.yml` mit Jobs in `.gitlab/ci/`)
- **Git-Workflow:** Kein autonomes `git push` durch Claude Code – Commits werden manuell in PHPStorm geprüft und gepusht

---

## Umgebung für Tests

- **hier liegt die ddev Umgebung:** /home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin/
- in der DDEV Umgebung bitte keine Dateien anpassen oder verändern
- Wenn Tests fehlschlagen dann immer hier im Verzeichniss die daten ändern und dann ins ddev koperien und alles notwendige machen wie Plugin Update usw

---

## Dokumentation die du beachten sollst:

- **Shopware Dokumentation Allgemein** https://developer.shopware.com/docs/
- **Shopware Dokumentation für Plugins** https://developer.shopware.com/docs/guides/plugins/plugins/
- **Shopware Dokumentation für Plugin Architecture** https://developer.shopware.com/docs/guides/plugins/plugins/architecture/
- **Shopware Dokumentation für Plugin Administration Templates and Styling** https://developer.shopware.com/docs/guides/plugins/plugins/administration/templates-styling/

---

## Versionierung beim Entwickeln

Nach jeder Dateiänderung die Plugin-Version in `composer.json` um einen Patch-Level erhöhen (`x.x.+1`).

Nach einem Build in der DDEV-Umgebung müssen die generierten Plugin-Build-Artefakte zurück ins Plugin-Repo kopiert werden.

Administration:
```bash
rsync -a \
/home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin/custom/plugins/wsc_swplugin_datalayerga4matomo/src/Resources/public/administration/ \
/home/csaeum/Entwicklungsumgebung/GitLab/SW-Plugins/wsc_swplugin_datalayerga4matomo/src/Resources/public/administration/
```

Storefront:
```bash
rsync -a \
/home/csaeum/Entwicklungsumgebung/ddev/sw6-plugin/custom/plugins/wsc_swplugin_datalayerga4matomo/src/Resources/app/storefront/dist/ \
/home/csaeum/Entwicklungsumgebung/GitLab/SW-Plugins/wsc_swplugin_datalayerga4matomo/src/Resources/app/storefront/dist/
```

Nicht zurückkopieren:
- `public/theme/`
- `public/bundles/`
- `var/`
- `vendor/`
- `node_modules/`

Vor dem Zurückkopieren die alten Dateien in diesen Zielverzeichnissen im GitLab-Repo löschen, danach die neu generierten Dateien ins Git aufnehmen.

Wichtig: `public/theme/` und `public/bundles/` sind Ausgabeverzeichnisse der Shopware-Installation und gehören nicht ins Plugin-Repo. Für dieses Plugin werden nur diese Build-Artefakte ausgeliefert:
- Administration: `src/Resources/public/administration/`
- Storefront: `src/Resources/app/storefront/dist/`

---

## Kernkonzepte

### 1. Zwei Entity-Typen

**DataLayerEventConfig** (Tabelle: `wsc_datalayer_event_config`)
- Repräsentiert ein GA4-Event (z.B. `add_to_cart`, `purchase`)
- Felder: `event_name`, `custom_name`, `active`, `google_active`, `matomo_active`

**DataLayerEventField** (Tabelle: `wsc_datalayer_event_field`)
- Repräsentiert ein einzelnes Feld im DataLayer-Objekt
- Felder: `name`, `type` (`shopware|static|dynamic|calculated`), `value`, `parent_id`, `is_default`, `active`, `fire_as_event`
- `parent_id` ermöglicht die **Baum-Struktur** (verschachtelte Objekte wie `ecommerce.items[].item_id`)

### 2. Default-Felder vs. Custom Fields

**Default-Felder** (`is_default = true`):
- Werden durch Migration `Migration1769592220InsertDefaultEventFields` erstellt
- Können nur aktiviert/deaktiviert werden
- Name, Typ und Wert sind **nicht änderbar** (im Admin gesperrt)
- Müssen bei Änderungen über eine neue Migration aktualisiert werden, **nicht** direkt in der DB

**Custom Fields** (`is_default = false`):
- Vollständig editierbar durch den Benutzer
- Können gelöscht werden

### 3. Twig Hash-Extension

`HashExtension.php` stellt den `|hash` Filter bereit:
```twig
{{ customer.email|lower|trim|hash }}           {# SHA-256 (Standard) #}
{{ customer.email|hash('sha512') }}
```
Unterstützte Algorithmen: `sha256`, `sha512`, `sha1`, `md5`

### 4. Shopware Native Events (ab 6.7.7.0)

Shopware pusht diese Events selbst ins `window.dataLayer`:
`add_to_cart`, `remove_from_cart`, `view_item`, `view_cart`, `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`, `add_to_wishlist`, `remove_from_wishlist`

Das Plugin ergänzt diese durch eigene Events:
`view_item_list`, `search`, `login`, `sign_up`, `select_item`, `select_promotion`, `view_promotion`

**Wichtig:** `datalayer-bridge.plugin.js` ist die Bridge zwischen Shopware Native Events und dem Plugin – hier keine Duplizierung von Events vornehmen.

### 5. Twig-Variablen je Event

E-Commerce Events:
```twig
{{ currency }}, {{ value }}, {{ tax }}, {{ shipping }}, {{ coupon }},
{{ transaction_id }}, {{ affiliation }}
{# Im items-Array: #}
{{ item.id }}, {{ item.label }}, {{ item.manufacturer.name }},
{{ item.category }}, {{ item.price }}, {{ item.quantity }}
```

User Events (`login`, `sign_up`):
```twig
{{ customer.email }}, {{ customer.firstName }}, {{ customer.lastName }},
{{ customer.customerNumber }},
{{ customer.defaultBillingAddress.phoneNumber }},
{{ customer.defaultBillingAddress.city }},
{{ customer.defaultBillingAddress.zipcode }},
{{ customer.defaultBillingAddress.country.iso }}
```

Search:
```twig
{{ search_term }}
```

---

## Admin-UI Struktur

Das Admin-Modul `wsc-datalayer-event-config` besteht aus:

- **List-Page** (`wsc-datalayer-event-config-list`): Übersicht aller Events
- **Detail-Page** (`wsc-datalayer-event-config-detail`): Split-View pro Event
    - Links (450px): `wsc-datalayer-field-tree` – Baum aller Felder
    - Rechts: `wsc-datalayer-field-detail` – Editor für ausgewähltes Feld
    - Einzelner Knoten: `wsc-datalayer-tree-item`

---

## Plugin-Einstellungen (config.xml)

- `enableDataLayer` – Master-Schalter
- `enableGoogleDataLayer` – `window.dataLayer` aktivieren
- `enableMatomoDataLayer` – `window._mtm` aktivieren
- `debugMode` – Browser-Konsolen-Ausgabe
- `enableGtm` / `gtmContainerId` / `enableServerSideGtm` / `serverSideGtmUrl`
- `enableMtm` / `matomoServerUrl` / `matomoContainerId`
- `cookieConsentPlugin` / `consentCategory` / `consentWaitTime`

---

## Arbeitsregeln für Claude Code

1. **Nie eigenständig pushen** – kein `git push`, kein `git commit` ohne explizite Aufforderung
2. **Eine Aufgabe nach der anderen** – nach jedem Schritt auf Bestätigung warten
3. **Migrations nicht rückwirkend ändern** – bei Schemaänderungen immer eine neue Migration erstellen
4. **Default-Felder nur via Migration ändern** – niemals direkt in der DB oder im Seed-Code einer bestehenden Migration
5. **Vor Storefront-Änderungen prüfen** ob ein Shopware Native Event betroffen ist – keine Duplizierung
6. **PHP-CS-Fixer und PHPStan** müssen nach PHP-Änderungen lokal grün sein:
7. ```bash
   vendor/bin/php-cs-fixer fix src/
   vendor/bin/phpstan analyse src/
   ```
7. **Admin-JS**: Shopware 6.7 Admin nutzt Vue 3 und das neue `@shopware-ag/meteor-component-library` – keine veralteten Shopware 6.5-Patterns verwenden
8. **Cache nach Änderungen leeren:**
   ```bash
   bin/console cache:clear
   ```
9. **Nach Storefront-Änderungen:**
   ```bash
   bin/build-storefront.sh
   ```
10. **Nach Admin-Änderungen:**
    ```bash
    ./bin/build-administration.sh && bin/console cache:clear
    ```

---

## Bekannte Besonderheiten

- Der `|hash`-Filter ist eine Custom Twig Extension – er ist nicht Teil von Shopware Core und muss beim Testen in DDEV verfügbar sein
- `DataLayerPageExtension.php` extended Shopware Pages via `PageLoadedEvent` – bei neuen Events darauf achten, dass die Extension greift
- Die Baum-Struktur der Felder wird über `parent_id` (nullable FK auf dieselbe Tabelle) abgebildet – bei Queries immer auf korrekte Rekursion achten
- Snippets müssen in **beiden** Dateien gepflegt werden: `de-DE.json` und `en-GB.json`



# AGENT.md – WSC Analytics DataLayer Plugin (Shopware 6) GRoßes Update

## Kontext

Du arbeitest an einem bestehenden Shopware 6 Plugin mit dem Präfix `WSC`.
Das Plugin heißt aktuell `WSCPluginSWDatalayerGA4Matomo` und schreibt derzeit
**zwei separate DataLayer** – einen für GA4 und einen für Matomo – direkt aus dem PHP/Twig-Code heraus.

Ziel ist ein vollständiger Umbau auf eine **zentrale DataLayer-Architektur**.

---

## Zielarchitektur

### 1. Shopware Plugin (PHP + Twig)
- Schreibt **ausschließlich einen GA4-konformen DataLayer** (ecommerce standard)
- Kein Matomo-Code mehr im Plugin selbst
- Alle Events werden als `dataLayer.push({...})` im GA4-Format ausgegeben

### 2. Dispatcher JS-Dateien (je Tool eine Datei)
- Jede Datei lauscht auf `window.dataLayer` und übersetzt die GA4-Events in das Format des jeweiligen Tools
- Jede Datei wird **nur geladen wenn der zugehörige Switch in der System Config aktiv ist**
- Folgende Dispatcher werden benötigt:
    - `matomo-dispatcher.js`
    - `openpanel-dispatcher.js`
    - `openreplay-dispatcher.js`

### 3. System Config (config.xml)
- Pro Tool ein Boolean-Switch (Checkbox):
    - `WSCPluginSWDatalayerGA4Matomo.config.enableMatomo`
    - `WSCPluginSWDatalayerGA4Matomo.config.enableOpenpanel`
    - `WSCPluginSWDatalayerGA4Matomo.config.enableOpenreplay`
- Zusätzlich pro Tool ein Textfeld für die jeweilige Client-ID / Tracking-ID:
    - Matomo: URL + Site ID
    - OpenPanel: Client ID
    - OpenReplay: Project Key

---

## GA4 DataLayer Format (Basis / Quelle)

Alle Events folgen dem GA4 Enhanced Ecommerce Standard:

```javascript
dataLayer.push({
    event: 'view_item',
    ecommerce: {
        currency: 'EUR',
        value: 49.99,
        items: [{
            item_id: 'SW10001',
            item_name: 'Produktname',
            item_category: 'Kategoriename',
            price: 49.99,
            quantity: 1
        }]
    }
});
```

---

## Zu implementierende Events

Folgende Events müssen in allen Dispatchern unterstützt werden:

| GA4 Event | Beschreibung |
|---|---|
| `view_item` | Produktdetailseite aufgerufen |
| `view_item_list` | Kategorieseite / Listing aufgerufen |
| `add_to_cart` | Produkt in den Warenkorb gelegt |
| `remove_from_cart` | Produkt aus dem Warenkorb entfernt |
| `begin_checkout` | Checkout gestartet |
| `add_payment_info` | Zahlungsmethode gewählt |
| `add_shipping_info` | Versandmethode gewählt |
| `purchase` | Bestellung abgeschlossen |
| `page_view` | Seitenaufruf allgemein |

---

## Dispatcher Implementierung

### matomo-dispatcher.js

Matomo nutzt `window._paq.push([...])`.

Mapping:
- `view_item` → `setEcommerceView` + `trackPageView`
- `add_to_cart` → `addEcommerceItem` + `trackEcommerceCartUpdate`
- `purchase` → `addEcommerceItem` (je Item) + `trackEcommerceOrder`
- `page_view` → `trackPageView`
- Alle anderen Events → `trackEvent` mit Kategorie/Aktion/Name

### openpanel-dispatcher.js

OpenPanel nutzt `op('track', eventName, properties)`.

Mapping:
- Alle Events 1:1 als `op('track', event.event, { ...flatProperties })`
- `ecommerce.items[0]` wird flach auf die Properties gemappt
- Bei `purchase` werden alle Items als Array übergeben

### openreplay-dispatcher.js

OpenReplay nutzt `tracker.event(eventName, properties)`.

Mapping:
- Identisch zu OpenPanel, nur `tracker.event()` statt `op('track')`
- `tracker` muss als globales Objekt verfügbar sein (wird durch OpenReplay SDK gesetzt)

---

## Technische Umsetzung Dispatcher (Grundprinzip)

```javascript
(function() {
    const originalPush = window.dataLayer.push.bind(window.dataLayer);
    window.dataLayer.push = function(event) {
        originalPush(event); // GA4 bekommt es automatisch über GTM

        if (!event || !event.event) return;

        // Hier das jeweilige Tool-spezifische Mapping
        switch(event.event) {
            case 'view_item':
                // ...
                break;
            case 'add_to_cart':
                // ...
                break;
            // usw.
        }
    };
})();
```

---

## Plugin Dateistruktur

```
WSCPluginSWAnalytics/
├── src/
│   ├── Resources/
│   │   ├── config/
│   │   │   └── config.xml                  # System Config mit Switches
│   │   ├── views/
│   │   │   └── storefront/
│   │   │       └── layout/
│   │   │           └── meta.html.twig      # DataLayer Push (nur GA4)
│   │   └── app/
│   │       └── storefront/
│   │           └── src/
│   │               ├── matomo-dispatcher.js
│   │               ├── openpanel-dispatcher.js
│   │               └── openreplay-dispatcher.js
│   └── Subscriber/ (optional für serverseitige Events)
└── WSCPluginSWAnalytics.php
```

---

## Wichtige Hinweise

- Der Dispatcher wird über Twig **nur geladen wenn der jeweilige Switch aktiv ist**:
```twig
{% if config('WSCPluginSWAnalytics.config.enableMatomo') %}
    <script src="{{ asset('bundles/wscpluginswanalytics/matomo-dispatcher.js') }}"></script>
{% endif %}
```

- Das GA4-Script (gtag.js / GTM) wird **weiterhin separat** geladen — nicht durch dieses Plugin
- Matomo-Script wird **weiterhin separat** geladen — der Dispatcher setzt nur `_paq`-Calls ab
- OpenPanel-Script (`op`) und OpenReplay-Script (`tracker`) müssen **vor dem Dispatcher** geladen sein

---

## Bestehender Code

Schaue dir zunächst den bestehenden Plugin-Code an und identifiziere:
1. Wo aktuell die Matomo `_paq.push()` Calls stehen → diese werden entfernt
2. Welche Events bereits implementiert sind → diese müssen alle in die Dispatcher
3. Ob es bereits eine `config.xml` gibt → diese wird erweitert

Beginne mit der Analyse des bestehenden Codes bevor du änderungen vornimmst.