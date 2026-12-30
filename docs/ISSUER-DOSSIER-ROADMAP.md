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

## Six-session delivery scope

| Session | Deliverable | Acceptance |
|---|---|---|
| 1 | Per-listing company profile and internal navigation; source-backed company identity, industry, headquarters, website, description, founded year, employees, share capital and share counts where public sources report them. | Every catalogue listing opens its own QuintPrivate page; profile fields are source-attributed and absent values stay absent. |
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
- Added acceptance coverage for profile records and SEC share-count parsing. CI and browser acceptance are still required before Session 1 is marked complete.

## Release discipline

Each session must change application code and tests, run exact-head Push and PR CI, inspect failing/raw logs where needed, and merge only after all required checks and acceptance pass. Update this file and the repository handoff after each completed session. Do not deploy as part of a GitHub merge.
