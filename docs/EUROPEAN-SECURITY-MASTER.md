# European security master

## Scope and identity

The European equity research catalogue is a listing catalogue, not a complete licensed exchange security master. Its legacy 796 records are retained as candidate listings and explicitly carry `isin=null` and `identity_status=isin_unverified` until matched to an authoritative source. Never infer an ISIN from a ticker or issuer name.

Each listing is identified by MIC + symbol. ISIN identifies the security, not an exchange listing; the same ISIN may legitimately appear on more than one venue. Do not deduplicate listings by ISIN alone.

## Canonical source-feed format

`EuropeanSecurityMaster::importCsv()` accepts UTF-8 CSV with this exact header order:

```csv
isin,issuer,symbol,mic,exchange_name,country,currency,security_type,source_name,source_url,source_as_of
```

Every row is checked for ISIN format and Luhn check digit, four-character MIC, ISO-style country/currency codes, non-empty security type and source name, HTTPS source URL, ISO date, and duplicate MIC+symbol. Import does not bypass source licensing review. A feed must not be redistributed unless its licence permits it.

## Exchange mapping for the legacy catalogue

| Catalogue group | MIC | Country |
| --- | --- | --- |
| Amsterdam | XAMS | NL |
| Brussels | XBRU | BE |
| Paris | XPAR | FR |
| Lisboa | XLIS | PT |
| Dublin | XDUB | IE |
| Xetra | XETR | DE |
| Milano | XMIL | IT |
| Madrid | XMAD | ES |
| Wien | XWBO | AT |
| Zürich | XSWX | CH |

These MICs identify the listing venues; legacy records do not yet contain verified ISINs, trading currency, security subtype, or source timestamps.

## Authoritative source coverage and licensing

- Euronext publishes a searchable all-markets equity list with issuer, ISIN, symbol and market, and offers detailed reference-data feeds subject to licensing. The public list is useful for discovery; feed redistribution rights must be checked before storing or serving bulk data.
- Wiener Börse's listed-company directory exposes ISIN, issuer, country, market, segment and security type. Ticker and venue-level matching must be separately verified.
- Deutsche Börse publishes Xetra tradable-instrument and static reference-data downloads; check the applicable market-data terms before reuse.
- Nasdaq Nordic reference-data products cover Stockholm, Helsinki, Copenhagen, Iceland and First North, with ISIN and ticker fields; these are commercial data products.

This repository currently implements the canonical record boundary and validation, not a claim that every European exchange feed has been licensed or imported. Missing ISINs remain visible as unverified rather than being guessed. Source adapters should be added only against documented, legally reusable feeds, with a captured source URL and as-of date.
