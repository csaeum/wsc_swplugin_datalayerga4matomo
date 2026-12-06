# Variable Reference: user_data

Platzhalter für das Event `user_data` (Nutzer-Daten für GA4 Enhanced Conversions).

**Wann wird gefeuert?** Auf **jeder** Seite, sobald ein Kunde eingeloggt ist
(Trigger-Route `*`). Es liefert die gehashten Nutzerdaten für den erweiterten Abgleich
in GA4 / Google Ads.

> **Wichtig:** Alle Werte werden automatisch **SHA-256-gehasht** (DSGVO-konform). Es
> werden niemals Klartext-Daten in den dataLayer geschrieben.

## Felder (SHA-256 gehasht)

- `user_data.email` -> `{customer.email}` (aktiv)
- `user_data.phone_number` -> `{customer.defaultBillingAddress.phoneNumber}` (optional)
- `user_data.first_name` -> `{customer.firstName}` (optional)
- `user_data.last_name` -> `{customer.lastName}` (optional)
- `user_data.city` -> `{customer.defaultBillingAddress.city}` (optional)
- `user_data.postal_code` -> `{customer.defaultBillingAddress.zipcode}` (optional)
- `user_data.country` -> `{customer.defaultBillingAddress.country.iso}` (optional)

Standardmäßig ist nur die **E-Mail** aktiv. Weitere Felder kannst du im Admin
(Event-Konfiguration → `user_data`) einzeln aktivieren – sie werden dann ebenfalls
gehasht ausgegeben.
