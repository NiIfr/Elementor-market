# License bridge — provider dependency

## Status in this repository

- Contract: `ProviderInterface` + filter `em_license_provider`
- Default: `NullProvider` (no-op issue / empty list / validate error)
- Hooks: order completed → `issue_for_order`, product checkbox `_em_license_enabled`, shortcode `[em_my_licenses]`, REST `em/v1/license/validate`

## Missing for a complete connection

No concrete license provider implementation and **no vendor/provider documentation** are present in this source tree.

To finish:

1. Supply provider docs / SDK for the chosen license issuer.
2. Implement `ProviderInterface` and register via `add_filter( 'em_license_provider', … )`.
3. Confirm issue-on-purchase and validate REST against that provider’s API.

Until then, license issuance remains a stub in source only.
