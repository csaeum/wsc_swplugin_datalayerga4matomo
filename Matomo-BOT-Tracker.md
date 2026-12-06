# Matomo AI Chatbot Tracker

Serverseitiges Tracking von KI-Chatbots über die **Matomo HTTP Tracking API**, für Matomos
**Core-Plugin „BotTracking"** (Report **„AI Chatbot Overview"**).

## Warum serverseitig? Und wie unterscheidet sich das von anderen Matomo-AI-Reports?

Matomo hat mehrere **unabhängige** AI-Features, die leicht verwechselt werden:

| Report | Was wird gezählt | Erkennung |
|---|---|---|
| **Acquisition → AI Assistants** | Menschen, die über einen Link aus einer KI-Antwort kommen | Referrer-Domain, normales JS-Tracking – **hat mit diesem Feature nichts zu tun** |
| **AI Agent Overview** (Core-Plugin `AIAgents`) | Agentische Browser, die die Seite wie ein Mensch besuchen (rendern HTML/CSS/JS) | HTTP-Request-Header `Signature-Agent` – **war früher ein zweites Feature in diesem Plugin, wieder entfernt** (siehe „Historie" unten) |
| **AI Chatbot Overview** (Core-Plugin `BotTracking`) | Reine Content-Fetcher ohne Rendering (`ChatGPT-User`, `GPTBot`, `ClaudeBot`, `PerplexityBot`, …) | User-Agent-String – **dieses Feature** |

KI-Chatbots führen kein JavaScript aus und werden daher vom clientseitigen Matomo-Tracker nie
erfasst. Dieser Service erkennt bekannte Chatbot-User-Agents am Request und meldet den
Seitenaufruf direkt an `matomo.php`.

**Referenz-Implementierung:** Matomos eigener Cloudflare-Worker
([github.com/matomo-org/tracker-cloudflare](https://github.com/matomo-org/tracker-cloudflare))
macht dasselbe für Cloudflare-Zonen. Unser Service folgt Matomos dort dokumentierter „custom
integration"-Variante der HTTP Tracking API (kein Cloudflare/CloudFront nötig – direkt aus dem
Shopware-Backend).

## Wie es funktioniert

- Ein Subscriber auf **`kernel.terminate`** prüft jeden Request **nach** dem Ausliefern der
  Antwort → keine Wartezeit für Besucher/Bot.
- Erfasst werden nur **erfolgreiche HTML-Storefront-Seiten** (GET, Content-Type
  `text/html`). Assets (CSS/JS/Bilder), JSON-/API-/Store-API- und Admin-Requests werden
  ausgeschlossen.
- Passt der User-Agent zu einem bekannten KI-Chatbot, wird ein Aufruf an `…/matomo.php`
  gesendet (fire-and-forget, 2 s Timeout). Fehler werden geloggt, beeinflussen aber niemals
  die Seite.

### Gesendete Parameter

| Parameter | Wert |
|-----------|------|
| `idsite` | Matomo Site-ID (Config) |
| `rec` | `1` |
| `recMode` | `1` – Matomos „AI Chatbot"-Modus, erwartet `ua`+`source` statt normalem Visit-Tracking |
| `ua` | echter User-Agent des Requests |
| `source` | frei konfigurierbares Label (Default `Shopware`), analog zu „Cloudflare"/„CloudFront" bei Matomos eigenen Integrationen |
| `url` / `action_name` | aufgerufene URL / Pfad |
| `cip` | echte Bot-IP (nur mit `token_auth`) |
| `cdt` | echter Zeitpunkt des Requests, UTC (nur mit `token_auth`) – verhindert Zeitversatz durch den asynchronen `kernel.terminate`-Aufruf |
| `urlref` / `lang` | Referrer / Accept-Language (falls vorhanden) |
| `token_auth` | Matomo-Auth-Token (Config, optional aber empfohlen) |

### Erkennung (User-Agent-Liste)

Eingebaute Liste bekannter KI-Chatbot-Fragmente in `MatomoChatbotTracker::DEFAULT_CHATBOT_USER_AGENTS`
(`ChatGPT-User`, `GPTBot`, `ClaudeBot`, `Claude-User`, `PerplexityBot`, `Perplexity-User`,
`MistralAI-User`, `Gemini-Deep-Research`, `Google-Extended`, u. a.) plus optionale Zusatz-Fragmente
aus der Plugin-Konfiguration (`botTrackingExtraUserAgents`, kommagetrennt).

## Shopwares eigener HTTP-Cache (Redis) und warum das Tracking sonst nie feuert

Ist Shopwares eingebauter HTTP-Cache aktiv (Redis-Backend, kein Varnish/CDN nötig), liefert er
bei einem **Cache-Treffer** die gespeicherte Antwort direkt aus – der Request läuft dabei
**nicht** durch den Kernel. `kernel.terminate` (an dem `BotTrackingSubscriber` hängt) feuert
für Cache-Treffer bewusst nicht:

```php
// Symfony\Component\HttpKernel\HttpCache\HttpCache::terminate()
// Do not call any listeners in case of a cache hit.
// This ensures identical behavior as if you had a separate
// reverse caching proxy such as Varnish and the like.
```

Da Shopwares Cache-Schlüssel i. d. R. NICHT nach User-Agent variiert, bekommt ein KI-Chatbot
für eine bereits von einem normalen Besucher gecachte Seite (z. B. Startseite,
Kategorie-/Produktseiten – genau die Seiten, die Bots am häufigsten abrufen) einfach die
vorhandene Cache-Antwort ausgeliefert. Unser Tracker läuft dann **nie**, unabhängig vom
Matomo-Mechanismus.

**Fix: `HttpCacheBypassSubscriber`** hört auf Shopwares Event
`Shopware\Core\Framework\Adapter\Cache\Event\HttpCacheKeyEvent` und setzt für erkannte
KI-Chatbot-User-Agents `$event->isCacheable = false`. Das ist Shopwares offizieller
Erweiterungspunkt dafür – ausgewertet in `CacheStore::lookup()`:

```php
$key = $this->cacheKeyGenerator->generate($request);
if (!$key->isCacheable) {
    return null; // erzwingt einen Cache-Miss -> Request läuft normal durch den Kernel
}
```

Für erkannte Bots wird die Seite dadurch **immer frisch durch PHP** gerendert (etwas
langsamer für den Bot selbst, aber ohne Auswirkung auf normale Besucher oder deren
Cache-Trefferquote) – und `MatomoChatbotTracker` läuft zuverlässig. Die UA-Erkennung ist in
`ChatbotUserAgentMatcher` ausgelagert, damit Tracking und Cache-Bypass dieselbe Liste nutzen.

## Pro-Verkaufskanal-Konfiguration (Matomo-URL/Site-ID/Token)

Die Config-Felder (`botTrackingMatomoUrl`, `botTrackingSiteId`, `botTrackingTokenAuth`, …)
können pro Verkaufskanal unterschiedlich gesetzt werden (z. B. eigene Matomo-Site-ID je
Domain). Damit das funktioniert, muss die Sales-Channel-ID zum Zeitpunkt des Trackings korrekt
ermittelt werden – das ist bei `kernel.terminate` **nicht trivial**:

Shopwares `RequestTransformer` erzeugt für die eigentliche Verarbeitung ein **dupliziertes**
Request-Objekt (`$request->duplicate()`), auf dem u. a. die Sales-Channel-ID als Attribut
gesetzt wird. Das ursprüngliche Request-Objekt, das bei `kernel.terminate` ankommt, bleibt
davon unberührt – dort sind **gar keine** Routing-Attribute mehr vorhanden. Ein direkter
`$request->attributes->get(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_ID)` in
`BotTrackingSubscriber::onTerminate()` lieferte deshalb immer `null`, egal wie die Config
gesetzt war – das Plugin griff dann fälschlich auf die (oft leere) globale Config zurück.

**Fix:** `BotTrackingSubscriber` hört zusätzlich auf `kernel.controller` (läuft auf dem
transformierten Request, mit vollständigen Attributen) und merkt sich die Sales-Channel-ID
dort zwischen, bevor sie bei `kernel.terminate` verwendet wird.

## Voraussetzung auf Matomo-Seite

Das Core-Plugin **`BotTracking`** muss in Matomo aktiv sein. Bei Matomo Cloud ist es automatisch
aktiviert; bei On-Premise-Installationen muss es manuell aktiviert werden:
**Administration → System → Plugins → Manage Plugins → `BotTracking` → Aktivieren.**
Ohne aktives Plugin läuft unser `matomo.php`-Aufruf zwar durch (HTTP 200), aber es gibt keinen
Report, in dem die Daten landen.

## Konfiguration (Admin → Plugin-Einstellungen → „Matomo KI-Chatbot-Tracker")

| Feld | Pflicht | Beschreibung |
|------|---------|--------------|
| KI-Chatbot-Tracking aktivieren | – | Feature ein/aus (Standard: aus) |
| Matomo-URL | ja | Basis-URL der Matomo-Instanz (→ `…/matomo.php`) |
| Matomo Site-ID | ja | **numerische** Site-ID (`idsite`), **nicht** die MTM-Container-ID |
| Matomo token_auth | empfohlen | 32-stelliges Auth-Token (für `cip`/`cdt`-Override) |
| Integrations-Quellbezeichnung | – | `source`-Parameter, Standard `Shopware` |
| Zusätzliche Bot-User-Agent-Fragmente | – | eigene UA-Teilstrings ergänzen, kommagetrennt |
| KI-Chatbot-Tracking Debug | – | loggt jeden Aufruf in `var/log/wsc_bot_tracking-*.log` |

> **Wichtig:** Das `token_auth` ist sensibel und gehört nur in die System-Config, **nie ins
> Git**.

## Im DDEV testen

1. **Konfigurieren** (Test-URL z. B. `https://example.com`, Dummy-Token genügt für den
   Flow-Test – ein echter Matomo-Treffer braucht eine echte Instanz):
   ```bash
   P=WSCPluginSWDatalayerGA4Matomo.config
   ddev exec bin/console system:config:set $P.enableChatbotTracking true
   ddev exec bin/console system:config:set $P.botTrackingMatomoUrl "https://example.com"
   ddev exec bin/console system:config:set $P.botTrackingSiteId 1
   ddev exec bin/console system:config:set $P.botTrackingTokenAuth "0123456789abcdef0123456789abcdef"
   ddev exec bin/console system:config:set $P.botTrackingDebug true
   ddev exec bin/console cache:clear
   ```

2. **Aufruf mit KI-Chatbot-User-Agent** (wird getrackt):
   ```bash
   curl -sk -A "Mozilla/5.0 ChatGPT-User/1.0" \
     "https://sw6-plugin.ddev.site/" -o /dev/null -w "HTTP %{http_code}\n"
   ```

3. **Aufruf mit normalem Browser-User-Agent** (wird NICHT getrackt – Gegenprobe):
   ```bash
   curl -sk "https://sw6-plugin.ddev.site/" -o /dev/null -w "HTTP %{http_code}\n"
   ```

4. **Log prüfen** (nur der Chatbot-Aufruf erscheint):
   ```bash
   ddev exec grep -a 'MatomoChatbotTracker' var/log/wsc_bot_tracking-*.log
   ```
   Erwartet: `MatomoChatbotTracker: KI-Chatbot-User-Agent erkannt` sowie
   `MatomoChatbotTracker: KI-Chatbot-Request getrackt` mit `userAgent` und `matomoStatus`.
   (Gegen `example.com` ist der Status `404` – das beweist nur, dass der HTTP-Aufruf abgesetzt
   wurde; gegen ein echtes Matomo ist es `200`.)

5. **Zurücksetzen** (Feature wieder aus):
   ```bash
   ddev exec bin/console system:config:set $P.enableChatbotTracking false
   ddev exec bin/console system:config:set $P.botTrackingDebug false
   ddev exec bin/console cache:clear
   ```

> Echten Treffer prüfen: In deiner echten Matomo-Instanz unter dem Hauptmenüpunkt **„AI"
> → AI Chatbot Overview** erscheint der Treffer mit der gesendeten URL. Nicht verwechseln mit
> **Acquisition → AI Assistants** (das ist reiner Referrer-Traffic von Menschen).

## Historie

- **v1.4.9:** Erste Version, feste UA-Liste + `recMode=2`/`bots=1` – zielte auf einen auf
  On-Premise-Instanzen nicht existierenden Matomo-Cloud-Report. Falsche Parameter für das
  eigentliche Ziel.
- **v1.5.0:** Ersetzt durch `Signature-Agent`-Header-Tracking (Core-Plugin `AIAgents`,
  Report „AI Agent Overview"). Technisch korrekt für dieses Feature, aber sehr enges Signal –
  nur agentische Browser, die diesen neuen Header senden. Über mehrere Live-Domains hinweg
  keine echten Treffer, weil kaum ein realer Bot diesen Header aktuell mitschickt.
  Recherche der offiziellen Matomo-Cloudflare-Referenzimplementierung
  ([tracker-cloudflare](https://github.com/matomo-org/tracker-cloudflare)) zeigte: Die
  eigentlich relevante Bot-Kategorie (reine Content-Fetcher wie `ChatGPT-User`, `GPTBot`)
  identifiziert sich über den User-Agent, nicht über `Signature-Agent`.
- **v1.5.3:** `Signature-Agent`-Weg (`MatomoBotTracker`, `AIAgents`) komplett entfernt, nur
  noch der User-Agent-basierte `BotTracking`-Weg (`MatomoChatbotTracker`) im Plugin. Beide
  Config-Cards zu einer zusammengeführt. `cdt`-Parameter ergänzt (analog zur offiziellen
  Cloudflare-Referenz).
