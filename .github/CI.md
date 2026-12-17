# CI secrets

`vanadiphp/account` installs from Packagist (`coolsam/filament-grid`) and needs no sibling tokens.

Sibling packages (`l10n-ke`, `etims`) checkout private `vanadiphp/*` path deps with org secret:

| Secret | Purpose |
|--------|---------|
| `GH_PAT` | Fine-grained or classic PAT with `contents: read` on `vanadiphp/account` and `vanadiphp/l10n-ke` |

Add it under the **vanadiphp** org (or each repo) → Settings → Secrets → Actions.
