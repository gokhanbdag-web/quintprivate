# Test results

Session 1 implementation commit: verified 24/24 successful. Closing commit acceptance remains subject to its own CI results.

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

Core implementation verification: 24/24 successful CI jobs on `cb24651f718f202619225e2d5734e6f38e523790` (12 push + 12 pull request). [Push run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985078) · [PR run](https://github.com/gokhanbdag-web/quintprivate/actions/runs/48784985692). The documentation-only closing commit requires its own 24/24 verification before session 2 begins. Production web server/TLS validation remains a deployment prerequisite.
