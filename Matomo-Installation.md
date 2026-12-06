# Matomo Tag Manager Installation & Setup

Diese Anleitung beschreibt, was **zusätzlich zum Container-Import** manuell in
Matomo eingerichtet werden muss, damit alle GA4-Events aus dem WSC Datalayer
Plugin korrekt in Matomo ankommen. Der Container selbst (Tags, Trigger,
Variablen) wird über den Import der Backup-Datei
`matomo-container-backups/MJ4rHLxv_v112_2026-09-13.json` wiederhergestellt
bzw. ist bereits im Matomo-Draft (`MJ4rHLxv`, Containerversion 112) enthalten.

## 1. Container-Backup importieren (falls neu aufgesetzt)

Matomo → Tag Manager → Container `MJ4rHLxv` → Versionen → "Version importieren"
→ die JSON-Datei aus `matomo-container-backups/` auswählen. Das erzeugt eine
neue Containerversion mit allen Tags/Triggern/Variablen aus dem Backup.

**Wichtig:** Ein Import überschreibt keine IDs 1:1 — je nach Matomo-Version
können neue idtag/idtrigger/idvariable vergeben werden. Danach die Referenzen
in den Custom-HTML-Tags prüfen (sie referenzieren Variablen über `{{Name}}`,
nicht über IDs, das bleibt also stabil).

## 2. Consent-Integration (Voraussetzung für Tracking überhaupt)

Der Matomo-Tracker im Container ist auf `requireConsent: true` gesetzt
("Projektleder Alle Domains Matomo Konfiguration"-Variable) — ohne echte
Einwilligung wird **gar nichts** getrackt (kein Fingerprint, keine Cookies,
nichts). Das Freigeben/Widerrufen läuft komplett über das Schwester-Plugin
`wsc_swplugin_cookieorestbida`, **nicht** über eigenen Code im Datalayer-Plugin
oder im Container selbst — daher hier die Voraussetzung dokumentiert:

**Im Shopware-Admin von `wsc_swplugin_cookieorestbida` muss aktiviert sein:**
Einstellungen → Erweiterte Einstellungen → Plugins → WSC Cookie Consent →
Karte "Tag Manager Integration" → **„Matomo Tag Manager Events"
(`enableMatomoTagManagerEvents`) auf AN.**

Ist dieser Schalter AUS, pusht das Cookie-Consent-Plugin kein
`cookieConsentUpdate`-Event nach `window._mtm`, unser
`TAG_Matomo_ConsentBridge` feuert nie, und `requireConsent: true` blockt dann
**dauerhaft** jegliches Matomo-Tracking auf der ganzen Seite (nicht nur bis
zur Einwilligung, sondern für immer, da die Einwilligung Matomo nie
mitgeteilt wird). Prüfbar live über:
`GET https://<domain>/cookie-consent/config` → Feld
`"enableMatomoTagManagerEvents"` muss `true` sein (Stand 2026-09-13 auf
projektleder.de bereits aktiv).

**Wie das zusammenspielt:** `wsc_swplugin_cookieorestbida` pusht bei jeder
Consent-Änderung (Erst-Consent, spätere Änderung über den
Präferenzen-Button) `{event: 'cookieConsentUpdate', analytics: true/false, ...}`
direkt nach `_mtm` (kein Umweg über `dataLayer`/`matomo-dispatcher.js`
nötig). Der Container liest das `analytics`-Flag (`VAR_ConsentAnalytics`)
und ruft je nachdem `_paq.push(['rememberConsentGiven'])` bzw.
`_paq.push(['forgetConsentGiven'])` auf (`TAG_Matomo_ConsentBridge`).

## 3. Multi-Domain-Zuordnung pflegen

Der Container wird von mehreren Shops geteilt (projektleder.de/.at/.ch,
mobirex.fr, projectleather.international, DDEV-Testumgebung). Die Zuordnung
Domain → Matomo-Site läuft über zwei Custom-JS-Function-Variablen:

- `VAR_SuchT_MatomoSideID` — Hostname → idSite
- `VAR_SuchT_MatomoURL` — Hostname → Matomo-Server-URL

**Bei jeder neuen Domain (auch Test-/Staging-Domains) müssen beide
`siteMap`-Objekte in diesen zwei Variablen erweitert werden.** Fehlt ein
Eintrag, fällt die Domain auf einen Default-Wert zurück (`idSite '1'` bzw.
eine nicht existierende URL) — das sieht wie "Tag feuert, aber es kommt nichts
an" aus, ist aber nur eine fehlende Zuordnung.

## 4. Goals anlegen (pro Matomo-Site!)

Matomo Goals sind **immer pro `idSite`** konfiguriert — ein Goal-Name ist
nicht global, jede Site braucht ihr eigenes Goal-Objekt mit eigener
`idGoal`-Nummer. Für die aktuell umgesetzten Conversion-Ziele:

| GA4-Event | Goal-Name | Match-Typ |
|---|---|---|
| `sign_up` | Sign Up | **Manuell** ("manually") |
| `begin_checkout` | Begin Checkout | **Manuell** ("manually") |

**So anlegen:** Matomo → Administration → Websites → [Site wählen] → Ziele →
"Neues Ziel hinzufügen" → Name eingeben → als "Übereinstimmung" **"Manuell
(per JavaScript-Code)"** wählen (matchAttribute `manually`). Damit wird das
Goal **nie** automatisch per URL/Titel-Matching ausgelöst, sondern
ausschließlich über den `trackGoal`-Aufruf aus dem Tag Manager.

Nach dem Anlegen zeigt Matomo die vergebene `idGoal`-Nummer (z. B. in der
URL der Zieleinstellungen oder über die API `Goals.getGoals`). Diese Nummer
muss in die passende Lookup-Variable im Container eingetragen werden (siehe
Punkt 5).

**Bereits angelegt** (Stand 2026-09-13, per API):

| Site | idSite | Sign Up | Begin Checkout |
|---|---|---|---|
| ProjektLeder DE | 6 | 2 | 3 |
| ProjektLeder AT | 9 | 1 | 2 |
| ProjektLeder CH | 10 | 1 | 2 |
| DDEV/Test | 12 | 1 | 2 |
| mobirex.fr | 14 | **noch offen** | **noch offen** |
| projectleather.international | 11 | **noch offen** | **noch offen** |

Die beiden letzten Sites waren über den verwendeten Matomo-API-Zugang nicht
erreichbar (vermutlich anderes Benutzerkonto/andere Berechtigung auf dieser
Matomo-Instanz) — dort müssen die 2 Goals manuell wie oben beschrieben
angelegt werden.

## 5. Neue Goal-IDs in die Lookup-Variablen eintragen

Für jedes Goal-Event gibt es eine Custom-JS-Function-Variable, die die
`idGoal` je nach Domain zurückgibt (gleiches Muster wie
`VAR_SuchT_MatomoSideID`):

- `VAR_Goal_SignUp` (Hostname → idGoal für `sign_up`)
- `VAR_Goal_BeginCheckout` (Hostname → idGoal für `begin_checkout`)

Nach dem manuellen Anlegen der 2 fehlenden Goals (mobirex.fr,
projectleather.international) die `goalMap` in beiden Variablen um die
jeweilige Domain + reale `idGoal` ergänzen. Domains, die (noch) keinen
Eintrag haben, liefern `'0'` zurück — die zugehörigen Tags
(`TAG_Matomo_SignUp_Goal`, `TAG_Matomo_BeginCheckout_Goal`) prüfen das ab und
feuern in dem Fall bewusst **kein** `trackGoal` (kein Risiko, versehentlich
die falsche Site-Conversion zu zählen).

## 6. Segmente anlegen

Segmente filtern Berichte auf Besuche/Aktionen mit bestimmten Eigenschaften.
Anders als Tags/Trigger/Variablen sind sie **kein Bestandteil des Tag-Manager-
Containers** — sie werden direkt in Matomo (Administration → Segmente, oder
über den Segment-Editor oben in jedem Bericht) angelegt und brauchen keine
Integration in den Container selbst. Sie nutzen aber genau die Daten, die
unsere Tags bereits nach Matomo schicken (Ecommerce-Status, User-ID,
Event-Kategorie), sind also nur sinnvoll **nachdem** Punkt 1–5 umgesetzt sind.

**Wichtig — nicht per API angelegt:** Der für dieses Projekt verwendete
Matomo-API-Zugang (Login `KI-MCP-Server`) ist kein Super User und darf daher
keine Segmente mit "Für alle Websites" (`idSite` leer) oder "Für alle Benutzer
sichtbar" (`enabledAllUsers`) anlegen — beides sind Super-User-Rechte. Ein
Testsegment wurde probeweise angelegt und sofort wieder gelöscht, da es nur
für diesen Service-Account und nur für eine einzelne Site sichtbar gewesen
wäre. **Die folgenden 3 Segmente müssen daher von Christian selbst (als
Super User) angelegt werden**, damit sie domainübergreifend und für alle
Matomo-Nutzer sichtbar sind:

| Name | Definition | Zweck |
|---|---|---|
| Warenkorb ohne Kauf | `visitEcommerceStatus==abandonedCart` | Besuche mit Artikel im Warenkorb, aber ohne Kaufabschluss (Remarketing-Kandidaten) |
| Angemeldete Besucher | `userId!=` | Besuche mit gesetzter User-ID (aus `login`/`sign_up`, siehe Punkt 3 „setUserId") |
| Checkout-Abbrecher nahe Kauf | `eventCategory==Checkout;visitEcommerceStatus!=ordered;visitEcommerceStatus!=orderedThenAbandonedCart` | Besuche mit `add_shipping_info`/`add_payment_info`-Event (Event-Kategorie "Checkout"), die NICHT in einer Bestellung endeten |

**So anlegen:** Matomo → beliebiger Bericht → oben "Alle Besucher" anklicken →
"+ Neues Segment" → Name + Definition wie oben eintragen (im UI über die
Dropdown-Bedingungen zusammenklicken, nicht die Roh-Syntax eintippen) → bei
"Website" **"alle Websites"** wählen (nicht eine einzelne Site) → unter
"Erweitert" **"Für alle Benutzer sichtbar machen"** aktivieren → Speichern.

Optional: `autoArchive` (im UI "Diesen Segment vorverarbeiten") aktivieren,
wenn die Segmente regelmäßig in Berichten/Dashboards genutzt werden — das
beschleunigt das Laden, kostet aber zusätzliche Archivierungs-Rechenzeit.

## 7. Weitere Conversion-Ziele die noch fehlen

- **`generate_lead`**: Im Plugin-Admin als Event-Definition vorbereitet
  (Felder `currency`/`value`), aber **es gibt aktuell keinen tatsächlichen
  `dataLayer.push({event: 'generate_lead', ...})` im Storefront** — weder
  Twig-Template noch JS feuert dieses Event. Ein Matomo-Goal dafür würde nie
  auslösen. Vor einer Goal-Einrichtung muss zuerst geklärt werden, an welchem
  Formular/welcher Erfolgsseite (z. B. Kontaktformular) das Event ausgelöst
  werden soll, und ein entsprechender `dataLayer.push` im Plugin ergänzt
  werden.

## 8. Preview-Mode zum Testen von Draft-Änderungen

Der öffentlich ausgelieferte `container_MJ4rHLxv.js` ist **immer** die
zuletzt veröffentlichte Version — nie der Draft. Um Änderungen an einer noch
nicht veröffentlichten Containerversion zu testen:

1. Beliebige Seite der Ziel-Domain mit Query-Parameter
   `?mtmPreviewMode=MJ4rHLxv` aufrufen (setzt einen Session-Cookie).
2. Danach liefert die Seite den Draft aus und zeigt unten ein
   Debug-Overlay.
3. Nach **jeder** Änderung an Draft-Variablen/-Tags erneut
   `TagManager.enablePreviewMode` aufrufen (bzw. die Seite neu mit dem
   Query-Parameter laden), sonst nutzt eine bereits laufende
   Preview-Session noch den alten Snapshot.
4. Zum Verifizieren nicht nur auf das Debug-Panel "Fired" verlassen (das
   zeigt nur JS-Ausführung, nicht den tatsächlichen Netzwerk-Request) —
   zusätzlich Network-Tab/HAR bzw. `window._mtm`/`window.dataLayer` direkt
   prüfen.

## 9. Veröffentlichen

Wenn alle Punkte oben erledigt sind (insbesondere Punkt 2 Consent-Integration,
die 2 fehlenden Goals + Lookup-Werte für mobirex.fr/projectleather.international),
kann die Containerversion 112 über Matomo → Tag Manager → "Veröffentlichen"
live gestellt werden. Das war zum Zeitpunkt dieser Anleitung noch **nicht**
geschehen — die Veröffentlichung erfolgt bewusst manuell durch Christian.

## Bekannte, im Storefront-Plugin behobene Bugs (v1.5.10)

Im Rahmen des Live-Tests am 2026-09-13 wurden neben den Container-Themen oben
auch 2 echte Bugs im Storefront-JS (`datalayer.plugin.js`) gefunden und
behoben — betrifft ausschließlich die neue Plugin-Version, kein
Container-Thema:
- Doppelte Pageviews auf Produkt-/Kategorieseiten (Ursache: siehe Punkt 1,
  Container-seitig mit Guard-Flag + `TAG_Matomo_Init` gelöst).
- `item_id` bei `add_to_cart`/Warenkorb-Events war die interne Shopware-
  Produkt-UUID statt der Artikelnummer (jetzt `data-sku`/
  `.product-detail-ordernumber` statt `data-id`/UUID). **Wichtig:** damit das
  korrekt ankommt, muss der Shop auf Plugin-Version **≥ 1.5.10** aktualisiert
  sein — ältere Versionen liefern weiterhin die UUID.
