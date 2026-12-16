# vanadiphp/etims

Vanadi **Kenya eTIMS** fiscalization for posted `vanadiphp/account` moves.

- Depends on `vanadiphp/account` + `vanadiphp/l10n-ke`
- Soft-fail outbox (`EtimsSubmission`) — books stay posted if KRA fails
- Per-branch sequential `etims_invc_no`
- Mock OSCU driver by default; live HTTP is a scaffold

## Flow

```php
use Vanadi\Account\Services\PostMoveService;
use Vanadi\Etims\Services\FiscalizeMove;

$posted = app(PostMoveService::class)->post($draftInvoice);
app(FiscalizeMove::class)->queue($posted); // sync when vanadi-etims.queue=false
```

Signed moves expose: `etims_cu_invoice_no`, `etims_receipt_no`, `etims_signature`, `etims_internal_data`, `etims_qr`.

Receipt partial: `@include('vanadi-etims::receipt', ['move' => $move])`.

Filament: `EtimsPlugin` registers the Submissions outbox resource (view + retry).

## Develop

```bash
cd ~/Projects/vanadiphp/etims
composer install
vendor/bin/pest
```

## License

MIT
