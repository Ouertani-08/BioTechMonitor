# Runtime Validation Report

**Generated:** 2026-12-29
**Target:** `C:\xampp\htdocs\BioTechMonitor`

## Summary

| Check | Status | Exit code | Result |
|---|---:|---:|---|
| Application startup | PASS | 0 | Existing XAMPP Apache/MySQL served the app; Playwright started its PHP API server and received HTTP 200 on readiness. |
| PHP syntax | PASS | 0 | All project PHP pages, modules, API endpoint, and test cleanup scripts passed `php -l`. |
| Browser end-to-end | PASS | 0 | `npm test`: 6 Chromium tests passed, 0 failed. |
| Python unit test | PASS | 0 | `npm run test:python`: 1 test passed, 0 failed. |
| JavaScript syntax | PASS | 0 | `npm run build`: `node --check assets/js/app.js` passed. |
| npm dependency audit | PASS | 0 | `npm audit`: 0 vulnerabilities reported. |
| CSV export | PASS | 0 | Report endpoint returned HTTP 200 and `text/csv`. |

**Overall:** PASS for the exercised local demo flows.

## Environment and test approach

- PHP 8.0.30, MySQL/MariaDB through the local XAMPP setup.
- Node.js 24.11.1, Playwright 1.66.0, Chromium installed.
- Docker CLI/daemon unavailable; tests used the existing local MySQL instance, not a container or mock.
- Browser tests start a local PHP server on `127.0.0.1:8765` with a test-only API token. The production/Apache simulator token is not set by the test run.
- Tests rely on the locally seeded `biotech_monitor` database. Maintenance and fault tests update one existing record and restore its original value. Equipment and monitoring tests create uniquely named rows and remove them during cleanup.
- Verified database totals after tests: 4 equipment, 2 maintenance records, 1 fault report, 5 monitoring logs; no test equipment or test logs remained.

## Browser journeys

1. Dashboard KPI/table render and client-side search/empty state.
2. All six pages render without uncaught browser JavaScript errors.
3. Equipment creation, update, persistence, invalid-CSRF rejection, and deletion cleanup.
4. Maintenance update persistence, invalid-CSRF rejection, and restoration.
5. Fault report update persistence, invalid-CSRF rejection, and restoration.
6. Monitoring API missing-token rejection, authenticated equipment lookup, synthetic log creation, read-back on the monitoring page, and cleanup.

## Known gaps

- The test suite uses the local seeded database; it is intended for a local development/demo environment, not production data.
- The application has no user login or role-based authorization. Keep it on a trusted local network and do not expose it publicly.
- This report records automated smoke/integration checks, not a full penetration test, accessibility audit, or production-readiness certification.
