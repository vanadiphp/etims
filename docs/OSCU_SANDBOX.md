# OSCU sandbox runbook

Mock remains the CI default (`VANADI_ETIMS_DRIVER=mock`). Use this checklist against KRA sandbox only with a provisioned test PIN.

## Required secrets (never commit)

| Secret | Where |
|---|---|
| KRA PIN (`tin`) | `companies.kra_pin` |
| Branch `bhfId` | `companies.etims_branch_id` (usually `00`) |
| Device serial `dvcSrlNo` | `companies.etims_device_serial` |
| CMC key | Returned by init → `companies.etims_cmc_key` |
| Optional fallback | `VANADI_ETIMS_CMC_KEY` |

```env
VANADI_ETIMS_DRIVER=live
VANADI_ETIMS_BASE_URL=https://etims-api-sbx.kra.go.ke/etims-api
VANADI_ETIMS_QUEUE=true
VANADI_ETIMS_AUTO_FISCALIZE=false
VANADI_ETIMS_REQUIRE_SYNCED_ITEMS=true
```

## Happy path

1. Install Kenya chart: `php artisan vanadi-account:install-chart {id} ke`
2. Set company PIN + device serial (Filament Company or DB)
3. **Init eTIMS device** (Filament) or `DeviceInitService` → stores CMC/SDC
4. Sync classifications: `php artisan vanadi-etims:sync-classifications {id}`
5. Sync code lists via `CodeListSyncService` (payment / credit reasons)
6. Create products with `etims_item_cls_cd`; **Sync to eTIMS** (`saveItem`)
7. Post customer invoice → Fiscalize (or auto-fiscalize)
8. Credit note via reverse → fiscalize with `orgInvcNo` + `rfdRsnCd`

## Verify locally (mock)

```bash
cd ~/Projects/vanadiphp/etims && vendor/bin/pest --filter=OscuCertSmoke
```

## VAT A–E (KRA)

| Code | Meaning | Rate |
|---|---|---|
| A | Exempt | 0% |
| B | Standard | 16% |
| C | Zero-rated | 0% |
| D | Non-VAT | 0% |
| E | Reduced | 8% |
