# Vanadi eTIMS

Kenya **eTIMS** fiscalization for posted [`vanadiphp/account`](https://github.com/vanadiphp/account) moves — soft-fail OSCU outbox, catalogue gate, purchases, and a **VSCU driver stub**.

[![CI](https://img.shields.io/github/actions/workflow/status/vanadiphp/etims/ci.yml?branch=main&label=CI&style=for-the-badge&logo=github&labelColor=1e2340)](https://github.com/vanadiphp/etims/actions/workflows/ci.yml)
[![Coverage](https://img.shields.io/badge/coverage-100%25%20domain-brightgreen?style=for-the-badge&labelColor=1e2340)](https://github.com/vanadiphp/etims/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=for-the-badge&logo=php&logoColor=white&labelColor=1e2340)](composer.json)
[![License: MIT](https://img.shields.io/badge/license-MIT-5b5bf0?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=1e2340)](LICENSE.md)

![Vanadi eTIMS](docs/images/thumbnail.jpg)

Depends on `vanadiphp/account` + [`vanadiphp/l10n-ke`](https://github.com/vanadiphp/l10n-ke).

## Drivers

```dotenv
VANADI_ETIMS_DRIVER=mock   # CI default
# VANADI_ETIMS_DRIVER=live  # OSCU HTTP — TIS cert path
# VANADI_ETIMS_DRIVER=vscu  # LocalSigner stub — NOT certified
VANADI_ETIMS_BASE_URL=https://etims-api-sbx.kra.go.ke/etims-api
VANADI_ETIMS_QUEUE=true
VANADI_ETIMS_AUTO_FISCALIZE=false
VANADI_ETIMS_REQUIRE_SYNCED_ITEMS=true
```

| Driver | Behaviour |
|--------|-----------|
| `mock` | Deterministic CU data, no HTTP |
| `live` | OSCU HTTP (`selectInitOsdcInfo`, `saveTrnsSalesOsdc`, …) |
| `vscu` | `LocalSigner` / `StubLocalSigner` — see [`docs/VSCU.md`](docs/VSCU.md) |

## Flow

```php
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\FiscalizeMove;

app(DeviceInitService::class)->initialize($company, 'DEV-SERIAL');
$posted = app(PostMoveService::class)->post($draftInvoice);
app(FiscalizeMove::class)->queue($posted); // sync when vanadi-etims.queue=false
```

Receipt partial: `@include('vanadi-etims::receipt', ['move' => $move])`.

### Artisan

```bash
php artisan vanadi-etims:sync-classifications {company}
php artisan vanadi-etims:sync-code-lists {company}
php artisan vanadi-etims:import-purchases {company}
php artisan vanadi-etims:retry-failed --due
```

Sandbox runbook: [`docs/OSCU_SANDBOX.md`](docs/OSCU_SANDBOX.md).

## Filament

`EtimsPlugin`: **Company settings** (KRA PIN / device init), Submissions outbox, and Item classifications.

Sync from KRA soft-fails with a notification and link when the company PIN is missing — use **eTIMS → Company settings** (also linked from the classifications/submissions banners and the accounting health widget).

## CI note

Private sibling checkouts require org secret **`GH_PAT`** with `contents:read` on `vanadiphp/account` and `vanadiphp/l10n-ke`.

## Testing

```bash
vendor/bin/pest
vendor/bin/pint --test
```

Domain `src/` (excluding Filament) must stay at **100%** line coverage in CI.

## Security

See [SECURITY.md](SECURITY.md). Never commit CMC keys or production PINs.

## License

MIT

## Funding

[GitHub Sponsors](https://github.com/sponsors/coolsam726)
