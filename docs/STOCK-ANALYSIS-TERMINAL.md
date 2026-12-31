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

## Public European price-source review (29 December 2026)

The source review does not authorize a public quote adapter by itself:

| Venue/source | Confirmed access | Public display / redistribution decision |
|---|---|---|
| Euronext delayed trades | MiFID II trade files are published at least 15 minutes late and are free to access for use. | The current delayed-trade terms prohibit copying/further dissemination unless specifically authorized. Euronext also says free delayed-data use is for internal purposes; public website redistribution needs the applicable licence/approval. Not enabled as a public feed. |
| Deutsche Börse Group delayed data | Free 15-minute delayed pre-/post-trade files, updated once per minute, available as JSON downloads. | Data Usage Declaration is mandatory for API/feed subscribers; prior approval and applicable licensing are required for onward dissemination. Do not treat free download as a public-display licence. |
| SIX Swiss Exchange | Daily closing-price download files are published for Swiss securities. | The reviewed public page does not establish a general right to republish the data on QuintPrivate. Keep disabled until the current usage terms are verified in writing. |

Primary references:
- Euronext delayed trade files and terms: https://marketdata.euronext.com/data-reporting-service/trades-file
- Euronext market-data fees and redistribution policy: https://www.euronext.com/en/data/real-time-data/pricing-specs-agreements/market-data-pricing-policies
- Deutsche Börse delayed data: https://mds.deutsche-boerse.com/mds-en/real-time-data/Delayed-data
- Deutsche Börse Data Usage Declaration: https://www.mds.deutsche-boerse.com/mds-en/real-time-data/Data-Usage-Declaration-2127122
- SIX historical prices: https://www.six-group.com/en/market-data/statistics/historical-prices.html

Result: no unauthenticated, zero-cost source was confirmed to grant QuintPrivate blanket public redistribution for all 796 listings. Therefore no price feed is fabricated or silently activated. A public price adapter remains gated on written usage rights and a venue-by-venue ISIN + MIC coverage map.


## Free issuer information hub (PR #57)

Every issuer page now shows its exchange identity even before a full company-profile record has been entered:
- Issuer/catalogue name, exact exchange-qualified symbol, venue, country, MIC and venue trading currency.
- The legacy share catalogue does not yet have source-verified ISINs. The page explicitly marks that identity field as unverified rather than inventing an ISIN.
- A company-profile panel always renders. Source-backed legal name, share class, industry, headquarters, website, founding year, employee count, fiscal year and other details appear when entered in Admin → Company profiles.
- A separate share-capital panel displays issued capital and shares outstanding only when a dated, sourced record exists. Otherwise it links to the relevant official source group and says that no verified figure has been published.

Official source discovery links are grouped for each of the four mandatory markets:
- Netherlands / XAMS: AFM financial reporting, issued capital, substantial holdings and inside-information registers; Euronext company announcements.
- Germany / XETR: Unternehmensregister company disclosures and annual accounts; Bundesanzeiger company publications.
- Belgium / XBRU: FSMA STORI regulated information, FSMA's listed-company investor-relations directory, NBB Consult filed annual accounts and Euronext company announcements.
- Austria / XWBO: OeKB OAM issuer filings and capital/voting-right notifications; Wiener Börse issuer/company information.

The source hub passes the issuer's catalogue name and exact listing symbol as search context. It is a discovery layer, not an automated filing crawler:
- NBB Consult is free for individual consultation; its terms do not grant systematic or mass downloading.
- German Company Register searching and viewing public register information are free; retrieval of deposited annual financial statement documents is charged (currently EUR 1.00 plus VAT) and requires registration.
- OeKB OAM offers free public access without login to original issuer information; public access is not by itself a blanket automated republication licence.
- AFM register search/export is public; source terms still govern any automated republication.

The news panel retains exact issuer-symbol news association and publisher reuse checks. If no approved issuer-specific news item has been imported, it displays the relevant official issuer-announcement search links instead of unrelated market stories.

Research, fundamentals, projects, and recommendations continue to require dated source records and editorial approval. No financial metric, share-capital figure, quote, recommendation, ISIN, or news item is generated to fill an empty field. The source-backed admin profile and research fields must be populated from original issuer/regulator documents; this release does not claim that every legal/financial fact is prefilled for all 796 listings.
