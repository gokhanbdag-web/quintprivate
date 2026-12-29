# Stock analysis terminal

## Per-listing page

The existing `stock-analysis?symbol=MIC:TICKER` page is issuer/listing-specific. This change adds:
- a chart derived only from a validated stored market snapshot;
- observed 1-day / 1-week / 1-month performance only where the stored time series covers the full period;
- issuer-related articles filtered from published, rights-checked news records by exact ticker token or issuer name;
- an explicit buy/sell order-book area which remains unavailable until a licensed venue feed is connected.

No quote, performance, news item, bid, ask, or order is generated from a placeholder. Empty data is labelled as unavailable.

## Current data-source boundary

The current public quote pipeline stores validated snapshots for configured market records. It is not yet an on-demand quote service for every entry in the 796-share research universe. Consequently, the chart and performance panels appear only for a symbol with a fresh stored quote. Related news appears only when an already-published, rights-cleared article actually names the issuer or exact ticker.

The former Twelve Data integration has been removed completely. The existing ECB provider is retained only for its supported daily EUR reference-rate pairs; ECB is not an equity quote source and must not be presented as one. No API key, external account, or paid data provider is configured for equity prices.

The next equity-data layer must use public, unauthenticated exchange/regulatory transparency downloads and issuer-published public documents only. Each source adapter must document its endpoint, venue coverage, timestamp/delay, file format, permitted display/redistribution terms, and failure behavior. It must join records by ISIN + MIC, never by ticker alone. Sources that require an account, API key, paid plan, or a separate licence are out of scope.

## Order book policy

A public buy/sell order list must be sourced from a venue's actual order-book feed. Euronext offers Level 2/full depth, and Deutsche Börse offers Xetra Level 2 / order-by-order products. Those are licensed market-data products. Until the required redistribution/display licence and feed connection are configured, the page explicitly says the book is unavailable. No synthetic bids/asks, broker orders, or user orders are presented as exchange liquidity.

## Next implementation gate

SEC EDGAR issuer-fundamentals requests identify QuintPrivate with the configured contact `quintprivateequity@gmail.com` in the SEC User-Agent. Deployments may override this using `QUINT_SEC_CONTACT_EMAIL`; the adapter sends no request if the selected value is not a valid email address.

The follow-up provider work must add a per-listing market-data service with:
- MIC + ticker resolution;
- quote, OHLCV history, company profile and fundamentals;
- provider observation timestamps, currency, source and staleness checks;
- rate-aware caching and stale-cache fallback;
- issuer news feeds and corporate announcements with rights/provenance checks;
- separate adapters for licensed Level 2 order-book sources.

The public page should not block on slow third-party requests; cache refreshes belong in the internal scheduler. A source outage must preserve the last valid snapshot with its original timestamp and mark it stale, not replace it with a guessed value.

## SEC issuer fundamentals pipeline

SEC Company Facts are refreshed only for explicit, reviewed mappings in Admin → SEC issuer mappings. Each enabled mapping must contain a validated European catalogue symbol, a zero-padded 10-digit CIK, the exact issuer name returned by SEC Company Facts, and an HTTPS evidence URL confirming the listing-to-issuer relationship. The job rejects an issuer-name mismatch; it never guesses a CIK from a ticker or fuzzy company-name search.

The scheduled job is `sec.fundamentals` (daily; enabled only while at least one mapping is enabled). It stores parsed facts and provenance in `sec_company_facts`, preserves a newer filing if a stale response arrives, and exposes validated SEC fields on the matching stock page. SEC financial facts are not share prices, valuation multiples, dividends, or order-book data. The public page shows the filing date and form per metric.

To add coverage, an administrator must review the SEC issuer identity and listing relationship, then create one mapping per European listing. Do not add a mapping based only on a matching ticker.

## Release and database migration

A Git pull updates application files only; it does not run SQL. After taking a database backup and deploying the reviewed release, run `php bin/migrate-admin.php` from the application directory. This command reapplies idempotent `CREATE TABLE IF NOT EXISTS` schema definitions and synchronizes scheduled jobs. It is safe to run again, but it is not run automatically by `git pull` or public page requests. Keep the previous release and database backup until smoke tests pass. The new `sec_company_facts` table is created by this migration; existing content and manual fundamentals records are not overwritten.
