# Variable Reference: sign_up

Platzhalter für das Event `sign_up` (neue Kundenregistrierung).

**Wann wird gefeuert?** Nach erfolgreicher Registrierung eines neuen Kunden.

## Event-Felder

- `event` -> `sign_up`
- `method` -> `{method}` (Registrierungs-Methode, Standard „Website")

## user_data (DSGVO-konform, SHA-256 gehasht)

Struktur identisch zu `login`. **Alle Werte werden automatisch SHA-256-gehasht.**
Standardmäßig nur E-Mail aktiv, weitere Felder optional aktivierbar.

- `user_data.email` -> `{customer.email}` (aktiv)
- `user_data.phone_number` -> `{customer.defaultBillingAddress.phoneNumber}` (optional)
- `user_data.first_name` -> `{customer.firstName}` (optional)
- `user_data.last_name` -> `{customer.lastName}` (optional)
- `user_data.city` -> `{customer.defaultBillingAddress.city}` (optional)
- `user_data.postal_code` -> `{customer.defaultBillingAddress.zipcode}` (optional)
- `user_data.country` -> `{customer.defaultBillingAddress.country.iso}` (optional)

> Siehe auch `Variable-Reference-login.md` und `Variable-Reference-user_data.md`.
