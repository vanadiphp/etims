# Security policy

## Supported versions

Security fixes are released for the latest version of `vanadiphp/etims`.

| Version | Supported |
| --- | --- |
| 1.x / main | Yes |

## Reporting a vulnerability

Do not report security problems in public issues, discussions, or pull requests.

Report them privately through [GitHub's private vulnerability reporting](https://github.com/vanadiphp/etims/security/advisories/new). If you cannot use GitHub, email [maosa.sam@gmail.com](mailto:maosa.sam@gmail.com) with `vanadiphp/etims security` in the subject.

Include the affected version, steps to reproduce, and impact if known. You should get a reply within 3 working days. Once confirmed, a fix is released and a GitHub security advisory is published, crediting you unless you prefer to stay anonymous.

## Credentials

Never commit real KRA PIN/CMC keys, production device serials, or live API responses that contain secrets. CI must use `VANADI_ETIMS_DRIVER=mock` (or Http::fake for live client unit tests). The VSCU stub signer is not certified — do not treat stub CU data as fiscal proof.
