# Product matching

A reliable product-matching workflow between a private catalogue and public rival stores: the design, and a tested prototype of its core path.

## Documentation

- Design (start here): [docs/design.md](docs/design.md)
- Glossary (ubiquitous language): [docs/glossary.md](docs/glossary.md)
- Data quality and sanitization: [docs/data-quality.md](docs/data-quality.md)
- Matching strategy: [docs/matching-strategy.md](docs/matching-strategy.md)
- Decisions: [docs/decisions.md](docs/decisions.md)
- Roadmap: [docs/roadmap.md](docs/roadmap.md)
- AI usage: [docs/ai-usage.md](docs/ai-usage.md)

## Assumptions

- Private products are the trusted reference. Their variant (e.g. size) is in SubTitle, and SubCode is empty.
- A private product can have several connections in one rival store when the public products are equivalent offers of each other (e.g. several sellers on a marketplace): same EAN, brand and variant, near-identical titles. Otherwise they all become suggestions.
- Automatic matching never changes or removes existing connections, manual or automatic.
- Only active products are matched: an inactive private product is skipped, and an inactive public product is never a candidate.
- Broken text encoding in the public data is not repaired.
- The prototype streams the public file once and keeps in memory only products whose GTIN or brand appears in the private catalogue.
- The data has no rival-store mapping (the sample has 1 private store and 8 public stores), so by default every public store in the input is treated as a rival store of every private store. The rival stores of a private store can be listed in `config/matching.php`.

## Open questions

Until they are answered, we work with the assumption given after each question, or listed under Assumptions.

- Can a private product have several connections in the same rival store, e.g. equivalent marketplace offers? We assume yes, for equivalent offers only (see Assumptions).
- Should an inferred GTIN (`EAN_DEDUCTED`) ever produce an automatic connection, or only suggestions? We assume a connection only when the brand also agrees and the titles are similar; otherwise a suggestion.
- Where does the list of a customer's rival stores come from? Will the held-out dataset follow the same convention, or come with a list of followed stores? We assume every public store in the input is a rival store, unless a list is given (see Assumptions).
- A suggestion expires "when the source product changes". Is the source the private product, the public one, or both? And which changes count: any field, or only identity-relevant ones (GTIN, brand, title, variant)? We assume both sides, and only identity-relevant changes, including `Active`.
- When does a connection stop being active? For example, when its public product becomes inactive, or when a product's GTIN changes. Should a manual connection ever be deactivated automatically? We assume an automatic connection becomes inactive when its public product becomes inactive or its GTIN now conflicts. A manual connection is never deactivated automatically; it is sent to match review instead (designed only).
- Can one public product be connected to several private products of the same customer? It is legitimate for duplicate listings, but it may also hide a wrong connection. We assume it is allowed, and quality monitoring counts these cases so they can be checked.
- The requirements say `EAN_FROM_REF` is recorded during public import, yet private products carry it too, and a product can have several EAN keys. Which EAN does it mark, and does it apply to private products? We assume it marks every EAN of the product as derived from REF, on both sides: the lowest trust, which never creates a connection.
- Should a rejected suggestion be proposed again after one of its products changes? We keep rejections so the same pair is not proposed again, but a change (e.g. a new GTIN) may make it worth a second look. We assume a rejected pair is proposed again only after an identity-relevant change to either product.

## Sample run

`bin/match` on the whole sample, with the shipped configuration, on an Apple M5 laptop with PHP 8.5:

```bash
php -d memory_limit=2G bin/match data/use-case-private_products-intersport.csv data/use-case-public_products-final.csv > matches.jsonl
```

- 52,192 active private products matched against 1,717,072 public rows, read once.
- Time: 99 s.
- Peak memory: 1.6 GB, almost all of it the in-memory index of the public products that share a GTIN or a brand with the private catalogue (about 615,000). PHP's default memory limit is too low for it.
- Candidates per private product: 40 on average, 74 at the 99th percentile, 85 at most. Never more than K per pass and rival store.
- 25,958 connections for 17,405 private products, almost all by a trusted GTIN. 64,848 suggestions for 19,983 private products. 25,647 private products got neither.
- 25 would-be connections were demoted to suggestions because several products in one rival store qualified.
- No row was set aside.

Setup, execution and known limitations: to be written.
