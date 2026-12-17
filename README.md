# vanadiphp/etims

Vanadi **Kenya eTIMS** fiscalization for posted `vanadiphp/account` moves.

- Depends on `vanadiphp/account` + `vanadiphp/l10n-ke`
- Soft-fail outbox (`EtimsSubmission`) — books stay posted if KRA fails
- Per-branch sequential `etims_invc_no`
- Mock OSCU driver by default; live HTTP is a scaffold

## Config

```env
VANADI_ETIMS_DRIVER=mock   # mock | live | vscu (stub — not certified)
VANADI_ETIMS_BASE_URL=https://etims-api-sbx.kra.go.ke/etims-api
VANADI_ETIMS_QUEUE=true
```

Drivers: **mock** (CI), **live** (OSCU HTTP — cert path), **vscu** (local `LocalSigner` stub; see [`docs/VSCU.md`](docs/VSCU.md)).

Store PIN / branch / device serial / CMC key on the company (Filament: **Init eTIMS device** calls `selectInitOsdcInfo`).

## Flow

```php
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Services\DeviceInitService;
use Vanadi\Etims\Services\FiscalizeMove;

app(DeviceInitService::class)->initialize($company, 'DEV-SERIAL');
$posted = app(PostMoveService::class)->post($draftInvoice);
app(FiscalizeMove::class)->queue($posted); // sync when vanadi-etims.queue=false
```

Live driver posts to `saveTrnsSalesOsdc` with `tin` / `bhfId` / `cmcKey` headers.

Signed moves expose: `etims_cu_invoice_no`, `etims_receipt_no`, `etims_signature`, `etims_internal_data`, `etims_qr`.

Receipt partial: `@include('vanadi-etims::receipt', ['move' => $move])`.

Filament: Submissions outbox + Item classifications (sync from KRA).

Artisan:

```bash
php artisan vanadi-etims:sync-classifications {company}
php artisan vanadi-etims:import-purchases {company}
php artisan vanadi-etims:retry-failed --due
```

Set `VANADI_ETIMS_AUTO_FISCALIZE=true` to enqueue OSCU on `MovePosted`.

## Develop

```bash
cd ~/Projects/vanadiphp/etims
composer install
vendor/bin/pest
```

## License

MIT
