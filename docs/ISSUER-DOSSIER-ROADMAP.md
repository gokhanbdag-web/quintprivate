# QuintPrivate issuer dossier — six-session delivery

This work continues the existing investor-platform implementation. It must not replay or replace merged PRs #39–#53.

## Non-negotiable data constraints

- No paid market-data provider, API key, paid account, or licensing purchase.
- Use public unauthenticated government/regulator data and issuer-published public documents where their access and reuse terms permit the intended display.
- No scraping behind authentication, paywalls, access controls, or rate limits.
- Preserve source URL, publisher, publication/observation date, reporting period, form and retrieval timestamp.
- Never infer issuer identity from a ticker alone; use MIC + ticker and ISIN where verified.
- Missing data remains explicitly unavailable. Do not fabricate company facts, quotes, trades, bids, asks or recommendations.
- Actual exchange order-book depth is distinct from the user's own virtual order list and is not to be simulated.

## Geographic priority and source strategy

This is a European issuer platform, not a US/Nasdaq-first product. The four mandatory core markets are equal-priority coverage: Netherlands, Germany, Belgium and Austria. The first coverage tier is:
1. Netherlands — Euronext Amsterdam (XAMS), AFM financial-reporting register, AFM substantial-holdings register and issuer investor-relations reports.
2. Germany — Xetra (XETR), Unternehmensregister public company disclosures and issuer investor-relations reports. Paid deposited-statement retrieval and CAPTCHA-protected flows are excluded.
3. Belgium — Euronext Brussels (XBRU), FSMA STORI regulated disclosures and National Bank of Belgium Consult annual accounts. NBB Consult is for individual consultation, not systematic or mass downloading.
4. Austria — Wiener Börse (Vienna/Wien), OeKB OAM Issuer Info as the central official storage mechanism and Wiener Börse company profiles, corporate calendars, reports and corporate actions.
5. Remaining European venues — issuer primary websites and national OAMs, using ESMA ESEF guidance as the common reporting framework.

SEC EDGAR remains an optional supplemental source only for a European listing whose issuer also has a verified SEC filing identity. It is not the default company profile, financial-data, ownership, or coverage pipeline and does not determine European market priorities.

Free-to-view is not the same as a right to bulk-download or republish. Source adapters must obey the source's actual terms, access controls, and rate limits. If automated reuse is not clearly permitted, the page links to the original source and an editor records permitted facts with provenance; no automated scraping is enabled.

## Six-session delivery scope

| Session | Deliverable | Acceptance |
|---|---|---|
| 1 | Per-listing company profile and internal navigation; Netherlands, Germany and Belgium official filing-source map; source-backed company identity, industry, headquarters, website, description and reported capital fields. | Every catalogue listing opens its own QuintPrivate page; XAMS/XETR/XBRU/Wiener Börse pages show the correct official national sources and access/reuse limits. |
| 2 | Capital structure and financial statements from free public regulatory filings and issuer annual/interim reports. | Share capital, issued/outstanding shares, equity, debt and financial periods retain exact source and filing dates; no ticker-only issuer matching. |
| 3 | Investments and projects: official issuer announcements, annual reports, investor presentations and public project disclosures. | Each project has issuer, description, status/date where reported, primary-source URL and last-checked timestamp. |
| 4 | Per-issuer current news from public RSS/Atom feeds and issuer newsrooms, using the existing internal scheduler and manual import. | Exact issuer/ticker association, deduplication, publication time, original link and source policy; no unauthorized full-text republication. |
| 5 | Research workspace: sourced metrics, period comparisons, calculated ratios, catalysts, risks and research documents. | Calculations reproducible from reported inputs; editorial analysis distinguished from source facts; dated evidence and disclosures retained. |
| 6 | Trade order list and final issuer-page integration. | User-created virtual/paper orders and order history are clearly labelled as simulations; public trade disclosures are separately labelled; no fabricated exchange order book. Desktop/mobile and full CI acceptance. |

## Work already present on main (do not repeat)

- PR #39: research, screener, events and browser-local virtual portfolio.
- PR #40: sourced Euronext, ASML, SAP and Siemens calendar events.
- PR #41: official issuer evidence discovery for selected issuers.
- PR #43: European security-master foundation and 796-entry legacy research universe.
- PR #44: per-symbol analysis page, stored-snapshot chart/performance, issuer-related published news and honest order-book unavailable state.
- PR #50–#52: free SEC EDGAR issuer facts, explicit issuer mappings, exchange-aware ticker index, US-GAAP/IFRS and period-matched free-cash-flow calculation.
- PR #53: current repository handoff and CI baseline.

## Session 1 implementation in progress

Branch: `feature/issuer-dossier-session-1`.

- Added localized internal company-profile links from the European share catalogue; removed the external TradingView symbol link from this catalogue view.
- Added a `company-profiles` admin record section with issuer identity, industry, headquarters, website, founding year, employee count, issued capital, shares outstanding, fiscal year-end and primary-source provenance.
- Added the company-profile panel to each stock analysis page. Values appear only when an editor has saved a source-backed profile.
- Extended the existing free SEC EDGAR XBRL parser to expose reported common shares outstanding and issued, and display those facts on mapped issuer pages.
- Added acceptance coverage for profile records and country-specific filing-source selection. CI and browser acceptance are still required before Session 1 is marked complete.

## GLEIF legal-entity reference data

The public stock profile may enrich a catalogue listing with GLEIF Level 1 legal-entity data. GLEIF records are CC0 and are fetched without an API key. Association is allowed only for one exact case-insensitive legal-name match whose LEI checksum is valid, entity status is ACTIVE and registration status is ISSUED. Ambiguous, inactive, fuzzy-only and unmatched results are not displayed. The GLEIF record URL, legal entity name, registered address, legal form, registry identifier and GLEIF update date are retained. GLEIF does not provide a company business description, segment breakdown, share capital or financial statements; these continue to require issuer or regulator primary documents. The visitor-triggered internal scheduler processes the catalogue in bounded batches and prioritises the share page being viewed.

## Release discipline

Each session must change application code and tests, run exact-head Push and PR CI, inspect failing/raw logs where needed, and merge only after all required checks and acceptance pass. Update this file and the repository handoff after each completed session. Do not deploy as part of a GitHub merge.
