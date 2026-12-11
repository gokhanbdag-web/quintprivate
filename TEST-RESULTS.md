# Test results

Session 1: acceptance pending. No CI result is claimed until observed for the branch head.

Configured matrix: PHP 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 × MySQL 8 and MariaDB 10.11 = 12 jobs per event (push and pull_request).

Tests: PHP syntax; setup token and CSRF; single-use installation; authentication, bad password and logout; protected storage routes; locale routing and database-backed public content; HTML escaping; roles and revocation; persistent rate limiting; scheduler due execution, duplicate suppression, mutual exclusion and failure retry.

The built-in HTTP server tests the application routing; actual Apache/Nginx access rules and HTTPS configuration must be verified on deployment. No live deployment or external API test is claimed.
