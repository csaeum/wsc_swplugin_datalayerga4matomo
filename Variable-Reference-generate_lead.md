# Variable Reference: generate_lead

Platzhalter für das Event `generate_lead` (Lead-Generierung, z. B. Formular-Absenden).

**Wann wird gefeuert?** **Nicht automatisch.** Dieses GA4-Empfehlungs-Event ist als Vorlage
gedacht – z. B. für Kontakt-, Newsletter- oder Anfrage-Formulare. Du löst es selbst aus,
typischerweise per GTM-Trigger oder mit einem eigenen `dataLayer.push({...})`.

## Vorgesehene Felder

- `event` -> `generate_lead`
- `currency` -> `{currency}` (optional, Währung des Lead-Werts)
- `value` -> `{value}` (optional, geschätzter Wert des Leads)

## So nutzt du es (Beispiel)

Beim Absenden eines Formulars im GTM einen Custom-HTML-Tag oder Trigger anlegen, der pusht:

```javascript
window.dataLayer.push({
    event: 'generate_lead',
    currency: 'EUR',
    value: 0
});
```

> Hinweis: Da das Plugin dieses Event nicht selbst feuert, kommen die Werte nicht aus
> Shopware-Platzhaltern, sondern aus deinem GTM-/Formular-Setup. Die beiden Felder dienen
> als GA4-konforme Struktur-Vorlage.
