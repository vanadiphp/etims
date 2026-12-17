# VSCU driver stub

`VANADI_ETIMS_DRIVER=vscu` selects `VscuEtimsClient`, which signs sales through `LocalSigner` (default: `StubLocalSigner`) instead of calling OSCU `saveTrnsSalesOsdc`.

## What this is

| Piece | Status |
|---|---|
| Driver seam (`vscu`) | Shipped |
| `LocalSigner` contract | Shipped — bind your own implementation |
| `StubLocalSigner` | Deterministic offline CU/QR for wiring tests only |
| Catalogue / code lists / purchases | Still mock-shaped via `MockEtimsClient` |
| Certified local SCU / keystore | **Not implemented** |
| KRA sync of locally signed receipts | **Not implemented** |

**Do not** present stub receipts as fiscalised for TIS certification or production. OSCU (`live`) remains the cert path.

## Usage

```env
VANADI_ETIMS_DRIVER=vscu
```

Optional: replace the stub signer in a host service provider:

```php
use Vanadi\Etims\Contracts\LocalSigner;
use App\Etims\HardwareLocalSigner;

$this->app->singleton(LocalSigner::class, HardwareLocalSigner::class);
```

## Next (real VSCU)

1. Device key provisioning / secure storage (replace stub init CMC/SDC)
2. Hardware or approved software SCU that emits KRA-valid signatures
3. Outbound sync of signed receipts to KRA when online
4. Separate cert evidence from the OSCU live path

Until then, use `mock` for CI and `live` against the KRA sandbox (see `OSCU_SANDBOX.md`).
