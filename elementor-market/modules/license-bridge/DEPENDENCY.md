# License system (built-in LocalProvider)

## Model
- **One license key per purchased product line** (`order_item_id` unique).
- **Plugin & theme** products require a license by default (`_em_product_type` ∈ plugin|theme).
- **Kit / file / pack** do not, unless `_em_license_enabled` is checked.
- Activations are **domain-bound** with `max_activations` (default 1, overridable per product via `_em_license_max_activations`).

## Files
- `LicenseService.php` — issue / activate / deactivate / status
- `LocalProvider.php` — default `ProviderInterface` implementation
- `Client.php` — sample REST client for distributed products
- `Hooks.php` — Woo issue hooks, product fields, `[em_my_licenses]`, REST, domain release
- `Bridge.php` — provider filter `em_license_provider` (defaults to LocalProvider)

## REST (`/wp-json/em/v1/`)
- `POST /license/activate` `{ license, domain, slug }`
- `POST /license/deactivate` `{ license, domain }`
- `GET /license/status?license=&domain=&slug=`
- `POST /license/validate` (legacy; uses provider validate)

## DB
- Table `{prefix}em_licenses` (schema version **1.1.5**)

## Override
External providers can still replace LocalProvider:

```php
add_filter( 'em_license_provider', fn() => new MyProvider() );
```
