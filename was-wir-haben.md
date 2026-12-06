# Was wir haben

> Diese Datei = **erreichter Stand** (fertig/funktioniert). Gegenstück: `was-noch-zu-tun-ist.md`.

## Stand 2026-06-18 · Version 1.4.12

### Consent-Integration-Einstellung verständlich dokumentiert
- **`wscConsentIntegration` (config.xml)** mit ausführlichem helpText in **DE/EN/FR** versehen und
  die Options-Namen sprechender gemacht (`<id>`-Werte unverändert → keine Datenmigration nötig).
- **Empfehlung im Feld klargestellt:** Bei **Google Consent Mode v2** gehört der Wert auf
  **„Keine (Scripts laden sofort)"** – die Events müssen sofort pushen, was tatsächlich an Google
  gesendet wird, entscheiden die `gtag('consent', …)`-Befehle. Die Optionen
  `wsc-cookie-orestbida`/`custom` halten die Events stattdessen im JS bis zur Einwilligung zurück
  (nur ohne Consent Mode sinnvoll; Risiko: Events von Besuchern ohne Banner-Interaktion gehen verloren).
- **Hintergrund:** Die eigentliche Consent-Reihenfolge (`default` vor `gtm.js`, früher synchroner
  `update`) wird vom Schwester-Plugin **WSC Cookie Consent (Orest Bida)** ab **v1.2.7** sichergestellt.
  Ergebnis im GTM: `consent default → consent update → GTM-Container → view_item`.

## Stand 2026-06-12 · Version 1.4.0

### GA4-Events vollständig + Migrationen auf sauberen Install-Stand konsolidiert
- **Hintergrund:** Keine Bestandsinstallationen (Entwicklungsphase) → die bisher gestapelten
  Patch-Migrationen wurden zu einem klaren Installations-Zustand zusammengefaltet.
- **Migrationen reduziert auf 3** (vorher 11): `…206` Config-Tabelle (finales Schema inkl.
  `trigger_type`/`trigger_route`, ohne `google_enabled`/`matomo_enabled`) + alle Events,
  `…215` Field-Tabelle (inkl. `hash_algorithm`), `…220` Default-Felder (GA4-vollständig,
  normalisierte `{token}`-Syntax). Die 7 Patch-Migrationen (230–236) gelöscht.
- **Neue Events:** `search` (GA4-Empfehlung) wird **parallel** zu `view_search_results`
  gefeuert (gleiche Daten, eigener Extension-Name + Twig-Partial `search.html.twig`); beide
  im Admin einzeln (de)aktivierbar. `generate_lead` als GA4-Vorlage (currency/value; nicht
  automatisch gefeuert – für Formulare via GTM).
- **Entfernt:** `refund` und `page_view` (nicht benötigt).
- **Default-Felder GA4-konform – nur tatsächlich befüllbare Tokens:**
  - `view_cart` (neu kompletter Baum), `add_shipping_info` (+`shipping_tier`),
    `add_payment_info` (+`payment_type`), alle Cart-/Checkout-/Purchase-Events mit
    `affiliation`/`campaign` und item-`discount`/`item_variant`/`item.coupon`.
  - JS-gesteuerte Events (`select_item`, `view_promotion`, `select_promotion`,
    `add_to_wishlist`) bewusst **ohne** Server-Felder (Werte liefert das Storefront-JS).
- **Variablen-Katalog bereinigt:** `{coupon}`/`{affiliation}`/`{campaign}` nicht mehr bei
  `view_item`/`view_item_list`/`add_to_cart`/`remove_from_cart`/`select_item` angeboten
  (dort nicht befüllbar).
- **Sauberes Uninstall:** `uninstall()` entfernt bei `keepUserData=false` jetzt zusätzlich die
  Plugin-SystemConfig (`WSCPluginSWDatalayerGA4Matomo.config.%`) und das Snapshot-Log.
- **Variable-Reference-Doku für ALLE Events** (Nicht-Programmierer): neu `view_cart`,
  `remove_from_cart`, `add_shipping_info`, `add_payment_info`, `search`,
  `view_search_results`, `select_item`, `view_promotion`, `select_promotion`,
  `add_to_wishlist`, `login`, `sign_up`, `user_data`, `generate_lead`; bestehende
  aktualisiert.
- **Verifiziert (DDEV):** Clean-Reinstall ohne Fehler; 19 Events + 184 Felder korrekt
  geseedet; Suchseite rendert `view_search_results` **und** `search` je einmal; `php -l`
  für alle geänderten Dateien sauber.

## Stand 2026-06-11 · Version 1.3.60

### Feldtyp-Konzept komplett entfernt (1.3.56)
- **Hintergrund:** Die vier Feldtypen (Shopware/Statisch/Dynamisch/Berechnet) waren redundant –
  `shopware` und `dynamic` riefen identisch `resolvePlaceholder()` auf, `static`/`calculated`
  wurden von keinem Feld genutzt. Platzhalter-Auflösung gibt Text ohne `{…}` ohnehin unverändert
  zurück, deckt also Konstanten mit ab.
- **Umgesetzt:** Jedes Feld löst jetzt immer per Platzhalter auf. Entfernt: `type`-Spalte (DB +
  Create-Migration + Entity + Definition), Admin-Dropdown + `typeOptions`, Snippets `fieldTypes`/
  `labelType`/`helpTextType` (de/en/fr), toter Code in `FieldMappingService` (`calculateValue`/`eval`,
  `getShopwareValue`, `applyFieldMappings`, `applyItemFieldMappings`). 25 `'type' =>`-Keys aus den
  4 Seed-Migrationen entfernt.
- **Wichtig:** Keine neue Migration – bestehende Migrationen bereinigt + DB-Spalte einmalig direkt
  gedroppt (Wunsch Christian: sauberer Endzustand statt Migrationskette).
- **Verifiziert (DDEV):** `php -l` sauber, Admin-Build ohne `fieldTypes`, `dal:validate` ohne neue Fehler.

### Info-Banner im Feld-Editor entfernt (1.3.57)
- Der Hinweis „Dies ist ein Shopware-Standard-Feld …" war überflüssig (die einzige reale Sperre –
  „Als Event feuern"/Event-Name bei Default-Feldern – ist durch ausgegraute Felder schon sichtbar).
- Entfernt: `<sw-alert>` in der Twig, Snippet `infoDefaultField` (de/en/fr), verwaiste SCSS-Klasse.

### `{item.variant}`-Bug behoben (1.3.58)
- **Problem:** Builder schreibt die Variantenbezeichnung als `item_variant`, der Token `{item.variant}`
  suchte aber den Quell-Key `variant` → Wert blieb leer trotz Variantenartikel.
- **Lösung:** Alias `$item['variant'] ??= $item['item_variant']` in `EventConfigService::normalizeItemContext`.
- **Verifiziert (Christian):** `view_item` zeigt `item_variant` bei Variantenartikeln.

### Affiliation/Coupon neu verdrahtet (1.3.59) + Doku (1.3.60)
- **Affiliation = Affiliate-Tracking (nicht GA4 „Verkäufer/Shop"):** `{affiliation}` =
  Shopware `getAffiliateCode()`, neues Token `{campaign}` = `getCampaignCode()`. Beide Event-Level,
  Quelle direkt aus `Cart`/`OrderEntity` (KEIN RequestStack nötig). Befüllt in `view_cart`,
  `begin_checkout`, `add_shipping_info`, `add_payment_info`, `purchase`.
- **`item.coupon` = Event-Coupon gespiegelt:** Helper `applyCouponToItems()` kopiert den Warenkorb-/
  Bestell-Coupon auf jedes Item (begin_checkout/add_shipping/add_payment/purchase). Shopware-
  Promotions sind eigene Line-Items → keine fragile Pro-Produkt-Zuordnung.
- **`{item.affiliation}` entfernt** (Katalog + Debug-Map) – wurde nie befüllt.
- **Doku:** Erklärungen + Test-Beispiele als deutsche Doku-Blöcke im `DataLayerBuilder` UND in den
  `Variable-Reference-*.md` (für Nicht-Programmierer), inkl. Berichtigung fehlender Tokens
  (`{item.variant}`, `{item.discount}`, `{item.coupon}`, `{affiliation}`, `{campaign}`).

## Stand 2026-06-10 · Version 1.3.55

### Bugfixes #1–#10 (auf `main`, Version 1.3.47)
`item_id`-SKU-Konsistenz (#1) · Consent-Bypass geschlossen (#2) · Dispatcher-SDK-Warteschlange
(#3) · `value` ohne Versand (#4) · `item_variant` + `coupon` (#5) · `item_category`-Hierarchie
(#6) · `quantity` nur `view_item` (#7) · Geldwerte 2 Nachkommastellen (#8) · toter Code entfernt
(#9) · Debug-/Prod-Payload angeglichen (#10).

### Schritt 2 – `view_item` Kategorie-Off-by-one behoben (1.3.48)
- **Problem:** Sales-Channel-Root („Katalog #1") landete in `item_category`, echte erste
  Kategorie rutschte auf `item_category2`.
- **Lösung:** nativer Shopware-`CategoryBreadcrumbBuilder` in `DataLayerSubscriber` – entfernt
  alles bis inkl. Sales-Channel-Einstiegspunkt (wie die Storefront-Breadcrumb). Namens-Blacklist
  (`home/startseite/accueil`) entfällt.
- **Dateien:** `src/Subscriber/DataLayerSubscriber.php`, `src/Resources/config/services.xml`, `composer.json`.
- **Verifiziert (DDEV/Snapshot):** `breadcrumb.category1 = "Dynamische"` (vorher „Katalog #1").

### Schritt 1a – Backend-Variablenkatalog (1.3.49)
- Neuer `VariableCatalogService`: liefert pro Event den **festen** Token-Katalog (gruppiert:
  Allgemein/Item/Breadcrumb/Kunde/Kontext/Marketing/Bestellung/Checkout/Suche/Liste). Quelle ist
  ein festes Schema – `{coupon}`, `{affiliation}`, `{breadcrumb.category1…5}` etc. sind **immer**
  enthalten, unabhängig vom Debug-Capture.
- Neue API-Route `GET /api/_action/wsc-datalayer/variables?event=…` (Controller-Methode `variables`).
- **Dateien:** `src/Service/VariableCatalogService.php` (neu), `src/Controller/DebugSnapshotController.php`,
  `src/Resources/config/services.xml`, `src/Resources/config/routes.xml`, `composer.json`.
- **Verifiziert (DDEV, Admin-Token):** `view_item` und `purchase` liefern korrekt; `purchase`
  enthält `{coupon}` + `{affiliation}`.

### Schritt 1b – Variablen-Panel im Feld-Editor (1.3.50)
- Im Feld-Editor (`wsc-datalayer-field-detail`) neues Panel **„Verfügbare Variablen"**: pro Event
  gruppierte Token-Liste mit **Label + Live-Beispielwert + „Einfügen"/„Kopieren"**. Statischer
  Beispiel-Block entfernt.
- `event-name` wird von der Detail-Seite an die Komponente durchgereicht; Panel lädt den Katalog
  vom 1a-Endpoint.
- Endpoint um **Beispielwerte** erweitert: zieht je Token den letzten Snapshot-Wert (Token→Pfad-Map),
  fehlende Werte → „kein Beispielwert" (Feld bleibt auswählbar).
- Snippets in **de/en/fr** ergänzt; Admin via Vite neu gebaut, Artefakte zurück ins Repo.
- **Verifiziert (DDEV):** Bundle enthält Panel-Code; `view_item` liefert 9/16 Tokens mit Live-Werten
  (`{item.id}=SW10003.1`, `{item.variant}=Weiß`, …).

### Schritt 1c – Snapshot-Ansicht aufgeräumt (1.3.51)
- Statt 5 verwirrender Stages zeigt die Snapshot-Seite jetzt **nur die kanonische Stage
  `client_final`** (das tatsächlich an den dataLayer gepushte Ergebnis). Stage-Dropdown entfernt,
  Quick-Filter auf Event-Presets vereinfacht.
- Neuer **„Log leeren"-Button** + Route `POST /api/_action/wsc-datalayer/snapshots/clear` (leert
  `var/log/wsc-context-snapshot.log`) gegen veraltete Werte.
- Snippets de/en/fr ergänzt; Admin neu gebaut.
- **Verifiziert (DDEV):** beide Routen registriert; Bundle enthält den Clear-Aufruf.

### Item-Rabatt `discount` (1.3.55) – fertig
- `DataLayerBuilder` berechnet `discount` pro Item aus dem **Streichpreis** (`CalculatedPrice
  ->getListPrice()->getDiscount()`, positiv, gerundet) – in `buildProductItem`, `buildLineItemData`
  und `buildPurchaseData`. Helper `extractItemDiscount()`.
- Damit der Wert im Output landet, braucht es ein `discount`-Feld unter `items` in der Feld-Config
  (sonst von `applyItemChildren` verworfen). **Entscheidung:** keine Migration – das Feld wird
  manuell im Admin angelegt (`discount`, Wert `{item.discount}`, aktiviert) und später per DB-Dump
  verteilt.
  > Hinweis (Stand 1.3.56): Der frühere Feldtyp (`shopware`) entfällt – es gibt keinen Typ mehr.
- **Verifiziert (Christian):** discount/coupon/affiliation funktionieren im Shop.

### Katalog erweitert – coupon/affiliation/discount durchgängig (1.3.54)
- **Event-Ebene (Marketing):** `{coupon}` + `{affiliation}` jetzt bei **allen** E-Commerce-Events.
- **Item-Ebene (Item):** neu `{item.coupon}`, `{item.affiliation}`, `{item.discount}` (item-level
  discount war zuvor gar nicht im Katalog).
  > Korrektur (Stand 1.3.59): `{item.affiliation}` wieder entfernt (wurde nie befüllt); Affiliation
  > läuft jetzt Event-Level über `{affiliation}`/`{campaign}`. Siehe Abschnitt 1.3.59 oben.
- Token→Pfad-Map im Controller ergänzt (`ecommerce.items.0.discount` etc.) für Live-Beispielwerte.
- Reine Backend-Änderung (`VariableCatalogService` + Controller), kein Admin-Build.
- **Verifiziert (DDEV):** `view_item`/`add_to_cart`/`purchase` zeigen alle fünf neuen Tokens.

### Fix 1b-Nachzug – Variablen-Panel sichtbar + Wert-Feld einzeilig (1.3.53)
- **Bug behoben:** Auf der Detail-Seite fehlte die `eventName`-Computed → Panel-Bindung war `undefined`,
  das Panel „Verfügbare Variablen" wurde nie gerendert. Computed ergänzt → Panel erscheint jetzt.
- Wert-Feld von `mt-textarea` auf einzeiliges **`mt-text-field`** umgestellt (ein Event-Wert = ein
  Token). Keine Auto-Vervollständigung – Auswahl über das Panel („Einfügen").

### Schritt 1d – Variable-Reference-Doku korrigiert (1.3.52)
- `Variable-Reference-view_item.md`, `-view_item_list.md`, `-add_to_cart.md`: Mapping-Empfehlung
  `item_category -> {breadcrumb.category2}` auf `{breadcrumb.category1}` korrigiert (nach Off-by-one-Fix).
- Schritt 1 (Variablen-Explorer) damit komplett.

---

## Architektur

- Zentrale GA4-DataLayer-Quelle im Plugin.
- Dispatcher-Konzept fuer externe Tools (Matomo MTM, OpenPanel, OpenReplay).
- Tool-Skripte werden ueber Plugin-Config ein-/ausgeschaltet.

## Tracking-Integration

- GTM-Integration aktiv und getestet.
- MTM-Integration auf DataLayer-Spiegelung (`window._mtm`) umgestellt.
- Matomo MTM Script-Loader ueber URL + Container-ID konfigurierbar.
- OpenPanel/OpenReplay Script-URLs und Loader vorhanden.

## Event-Flow / Daten

- `view_item_list` wird wieder stabil emittiert.
- `item_list_id` und `item_list_name` werden auf Kategorie-Kontext normalisiert.
- Debug/Null-Verhalten:
  - Debug an: `null` bleibt sichtbar.
  - Debug aus: `null` wird entfernt.

## Debug-Framework (MVP)

- Context-Snapshots als JSON-Zeilen in:
  - `var/log/wsc-context-snapshot.log`
- Snapshot-Filter in Plugin-Config:
  - `wscDebugSnapshotEvents` (komma-getrennte Eventnamen, leer = alle).
- Admin-Seite "Context Snapshots" vorhanden:
  - Event-Filter
  - Stage-Filter
  - Limit + Reload

## Context Snapshot Nutzung (kurz)

- Debug aktivieren: `wscDataLayerDebug = true`
- Optional Event-Filter setzen: `wscDebugSnapshotEvents`
  - leer = alle Events
  - z. B. `view_item_list,purchase`
- Events im Storefront ausloesen (PDP, Listing, Cart, Checkout)
- Snapshots ansehen:
  - Datei: `var/log/wsc-context-snapshot.log`
  - Admin: Event-Konfiguration -> Button "Context Snapshots"

## Client + Server Snapshot Quellen

- Serverseitig (EventConfigService): Stage `final`, `prepared`, `final_fallback`, `default`
- Clientseitig (Storefront Feed): Stage `client_final`, Source `storefront_js`
- Beides landet in derselben Snapshot-Datei und wird in der Admin-Ansicht zusammengefuehrt.

## Snapshot-Stages

- `view_item_list`: `prepared`, `final`, `final_fallback`
- `view_item`: `final`
- `view_cart`: `final`
- `begin_checkout`: `final`
- `purchase`: `final`

## Doku / QA

- `QA-Event-Checklist.md`
- `Event-Testmatrix.md`
- Variable-Referenzen:
  - `Variable-Reference-common.md`
  - `Variable-Reference-view_item_list.md`
  - `Variable-Reference-view_item.md`
  - `Variable-Reference-add_to_cart.md`
  - `Variable-Reference-begin_checkout.md`
  - `Variable-Reference-purchase.md`
