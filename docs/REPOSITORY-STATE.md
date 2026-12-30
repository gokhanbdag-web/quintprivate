# Repository state and no-backtracking handoff

Audit date: 2026-12-30  
Repository: `gokhanbdag-web/quintprivate`  
Verified main HEAD: `6f2df6843d81cda5d569c5f9744ea005a04cf8fb`  
Latest merged PR: [#52](https://github.com/gokhanbdag-web/quintprivate/pull/52)  
Main CI: [run 52737255010](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52737255010), 12/12 jobs successful.

## Handoff rule

Start future work from the current `main` HEAD above. Do not replay old branch commits just because GitHub reports them as “ahead”: this repository uses squash merges, so commit ancestry can differ even when the resulting source is already in main. Compare the actual files and behavior before proposing any port. Do not weaken tests to resolve conflicts. A merge is allowed only when the exact PR HEAD has all required CI jobs successful and the acceptance checks pass.

## Pull request disposition

| PR | Current disposition | Action |
|---|---|---|
| #1–#41 except #42 | Merged | Treat as historical; do not replay |
| #42 — European ISIN catalogue | Open; licensing approval pending | Keep blocked until explicit licensing approval; do not merge |
| #43 — European security master | Merged | Current source/tests match main |
| #44 — stock analysis terminal | Merged | Supersedes overlapping #46 work |
| #45 — Twelve Data removal | Closed without merge | Superseded by #47/#49; do not replay |
| #46 — stock analysis terminal | Closed without merge | Superseded by #44; do not replay |
| #47 — Twelve Data removal / ECB-only FX | Merged | Current source is in main |
| #48 — SEC EDGAR adapter | Open but stale/unmergeable | Adapter implementation and exchange/IFRS work are in #50–#52; port only its missing invalid-contact regression tests, then close as superseded |
| #49 — obsolete Twelve Data fallback | Merged | Current source is in main |
| #50 — SEC EDGAR fundamentals source | Merged | Current source is in main |
| #51 — SEC issuer fundamentals pipeline | Merged | Current source is in main |
| #52 — exchange-aware SEC index and IFRS | Merged | Current source is in main |

## Branch audit

The following are the branches that showed commits ahead of main in the 2026-12-30 comparison. The ahead count alone is not evidence of missing work.

| Branch | Ahead / behind | Finding |
|---|---:|---|
| `feature/european-equity-universe-isin` | 1 / 20 | PR #42; held for licensing approval |
| `feature/research-evidence-assistant` | 50 / 21 | Compared files are already in main; main has newer versions of admin panel/records/registry, admin JS and HTTP tests |
| `feature/stock-analysis-terminal-clean` | 5 / 19 | Stock analysis data, CSS and tests match main; investor view and docs on branch are older |
| `feature/european-security-master-isin` | 9 / 20 | Security master, market integration, docs and tests match main (PR #43) |
| `feature/investor-research-platform` | 18 / 23 | Older versions of investor pages/tests; source JS matches main (PR #39 and follow-up work supersede it) |
| `feature/live-stock-analysis-terminal` | 19 / 20 | Overlaps merged PR #44 and later main changes; do not replay |
| `feature/verified-investor-content` | 9 / 22 | Source/seed/docs files match main; branch browser/platform tests are older |
| `feature/remove-twelve-data-ecb-clean` | 12 / 18 | Superseded by merged PR #47 |
| `feature/remove-twelve-data-ecb-preserved` | 32 / 20 | Superseded by merged PR #47 and later main changes |
| `feature/remove-twelve-data-residual` | 2 / 3 | Both changed files are byte-identical to main |
| `feature/remove-twelve-data-residual-main-sync` | 2 / 3 | Same branch head and identical files as residual branch |
| `feature/sec-edgar-fundamentals` | 13 / 18 | Superseded by merged PRs #50–#52; do not replay |
| `feature/sec-edgar-fundamentals-mainbase` | 7 / 17 | Superseded by merged PRs #50–#52; do not replay |
| `feature/sec-edgar-fundamentals-clean` | 12 / 17 | PR #48 is stale; code is in main through #50–#52. Missing invalid-contact tests are being ported independently |
| `feature/sec-edgar-fundamentals-pipeline` | 0 / 4 | Behind main; PR #51 merged |
| `fix/news-session-concurrency` | 5 / 2 | Historical branch for merged PR #32; do not replay |
| `fix/sec-edgar-exchange-ifrs` | 6 / 1 | Historical branch for merged PR #52; do not replay |
| `fix/ticker-passive-hover` | 5 / 25 | Historical branch for merged PR #9; main has newer widget and tests |
| `review/exchange-logo-sources` | 1 / 65 | Intentionally isolated, review-only artifact collection. Contains trademark/licence review notes; not a production feature and must not be merged into the public site without rights approval |

All other branches in the audit were behind-only and contained no commits ahead of main. Their work should not be replayed.

## Confirmed current product boundaries

- SEC EDGAR provides issuer fundamentals and provenance, not live prices or order-book data.
- ECB provides daily FX reference rates, not real-time equity quotes.
- European index display is a separate, sandboxed TradingView widget.
- MyMemory translation and internal news scheduling are implemented; live external service availability remains a runtime/provider matter.
- Market/news empty states must remain honest; do not fabricate data or source permissions.

## Remaining gates after this audit

1. Complete the maintenance PR that adds the invalid SEC contact-email negative regression tests and updates this handoff.
2. After that PR is merged and main CI is green, close stale PR #48 as superseded. Do not merge its stale branch.
3. Keep PR #42 blocked pending licensing approval.
4. Keep exchange logo artifacts review-only until rights and trademark permissions are confirmed.
5. For future changes, update this handoff and the feature/test summaries in the same PR so the next session starts from a current source of truth.

## Verification links

- [Main branch](https://github.com/gokhanbdag-web/quintprivate/tree/main)
- [PR #52](https://github.com/gokhanbdag-web/quintprivate/pull/52)
- [Main CI 52737255010](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52737255010)
- [PR #48 latest Push CI 52738932084](https://github.com/gokhanbdag-web/quintprivate/actions/runs/52738932084)
