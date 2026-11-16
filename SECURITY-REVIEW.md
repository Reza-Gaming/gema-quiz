# Security Review Summary

## Scope and result

The latest ZAP report summarized in this review recorded 0 High, 6 Medium, 5
Low, and 3 Informational alerts. The application-controlled findings addressed
here were the incomplete Content Security Policy and external JavaScript assets
without Subresource Integrity. A new ZAP scan was not run after these changes.

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟡 MEDIUM | `app/Http/Middleware/SecurityHeaders.php` | 29-43 | The CSP was incomplete. It now includes restrictive source directives and a per-response nonce. `unsafe-eval` remains enabled for existing Alpine expressions and is a residual risk. | 9/10 |
| 2 | 🟡 MEDIUM | `resources/js/app.js` | 1-4 | External JavaScript dependencies without SRI were replaced with local dependencies and Vite bundles. | 9/10 |
| 3 | ⚪ LOW | Third-party hosts | — | Missing CORS, HSTS, or nosniff response headers reported on third-party hosts cannot be corrected from this Laravel application. | 8/10 |

## Changes and validation

- Added CSP directives, per-response nonces, `X-Content-Type-Options`, and
  `X-Frame-Options`; removed `X-Powered-By`.
- Bundled Alpine, CropperJS, and fonts locally; removed external CDN asset
  references from the application views.
- Verified with `npm run build`, targeted Laravel feature tests (17 passed,
  160 assertions), Pint, and browser checks of banner cropping and account UI.
- `unsafe-eval` remains a known CSP trade-off. Removing it requires refactoring
  existing Alpine expressions; a follow-up ZAP scan is still needed to confirm
  the final alert set.
