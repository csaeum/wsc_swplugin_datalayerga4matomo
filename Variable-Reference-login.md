# Variable Reference: login

Platzhalter für das Event `login` (Kunde meldet sich an).

**Wann wird gefeuert?** Nach erfolgreicher Anmeldung eines Kunden.

## Event-Felder

- `event` -> `login`
- `method` -> `{method}` (Anmelde-Methode, Standard „Website")

## user_data (DSGVO-konform, SHA-256 gehasht)

Für GA4 Enhanced Conversions / erweiterten Abgleich. **Alle Werte werden automatisch
SHA-256-gehasht** (Einstellung „Hash-Algorithmus = sha256" pro Feld). Standardmäßig ist nur
die E-Mail aktiv; die übrigen Felder kannst du im Admin bei Bedarf aktivieren.

- `user_data.email` -> `{customer.email}` (aktiv)
- `user_data.phone_number` -> `{customer.defaultBillingAddress.phoneNumber}` (optional)
- `user_data.first_name` -> `{customer.firstName}` (optional)
- `user_data.last_name` -> `{customer.lastName}` (optional)
- `user_data.city` -> `{customer.defaultBillingAddress.city}` (optional)
- `user_data.postal_code` -> `{customer.defaultBillingAddress.zipcode}` (optional)
- `user_data.country` -> `{customer.defaultBillingAddress.country.iso}` (optional)

> Hinweis: Es gibt zusätzlich ein eigenständiges `user_data`-Event, das auf **jeder** Seite
> gefeuert wird, sobald ein Kunde eingeloggt ist (siehe `Variable-Reference-user_data.md`).
