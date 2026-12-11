# Test results

Session 1 implementation commit: verified 24/24 successful. Closing commit e7c19faa543a4d6c924402b045295f4f7ef23cae verified 24/24 before session 2.

Configured matrix: PHP 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 × MySQL 8 and MariaDB 10.11 = 12 jobs per event (push and pull_request).

Tests: PHP syntax; setup token and CSRF; single-use installation; authentication, bad password and logout; protected storage routes; locale routing and database-backed public content; HTML escaping; roles and revocation; persistent rate limiting; scheduler due execution, duplicate suppression, mutual exclusion and failure retry.

The built-in HTTP server tests the application routing; actual Apache/Nginx access rules and HTTPS configuration must be verified on deployment. No live deployment or external API test is claimed.

## Verified matrix — implementation commit

| PHP | MySQL push | MySQL PR | MariaDB push | MariaDB PR |
|---|---|---|---|---|
| 8.0 | Pass | Pass | Pass | Pass |
| 8.1 | Pass | Pass | Pass | Pass |
| 8.2 | Pass | Pass | Pass | Pass |
| 8.3 | Pass | Pass | Pass | Pass |
| 8.4 | Pass | Pass | Pass | Pass |
| 8.5 | Pass | Pass | Pass | Pass |

Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). Closing commit verified: [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48799817735), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48799826540). Production web server/TLS validation remains a deployment prerequisite.

## Session 2 acceptance

New head: CI pending; no result claimed before observation. Same 24 jobs. Added admin service and HTTP tests: localized CRUD and duplicate slug rollback, menu hierarchy/cycles and dependent records, feed rights and URL validation, news translations, string synchronization, secret encryption and masking, quota and license bounds, appearance, role grants and privilege escalation, account reset session revocation, inbox status/delete and isolation, email templates/header safety, audit, all admin routes, CSRF, public page readback, image upload and private paths, editor permission checks. Actual SMTP credentials and public form delivery are not tested in CI. Browser visual inspection and production TLS/web-server validation are not yet performed.

First session 2 CI failure observed on PHP 8.1/MariaDB push: the test called a nonexistent Inquiries::delete method. Corrected the acceptance test to exercise the same change(..., 'delete', ...) path used by the panel. Corrected commit verified 24/24.


Session 2 implementation evidence: `78451346d8aeabfe5cd8330e4b0ac9dbe9aa04db` passed all 24 jobs (12 push and 12 PR). [Push](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825283036), [PR](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48825294117). Subsequent browser and acceptance improvements require a fresh full CI verification. Live SMTP credentials, actual production HTTPS and third-party service integration remain deployment or later-session checks; no live test is claimed.

Enhanced acceptance: added browser coverage within existing PHP 8.4/MySQL push and PR jobs (matrix stays 24), accessible tabs, screenshots, generic section CRUD, malformed grant rejection, local asset URL validation and partial settings persistence. Tests not yet executed on the enhanced commit.
