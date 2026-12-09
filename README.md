# Product matching

A reliable product-matching workflow between a private catalogue and public rival stores: the design, and a tested prototype of its core path.

![Product matching workflow components: coded in green, partly coded in amber, designed only in grey](docs/product-matching-workflow.png)

## Reading path

1. This README: how to run it, what it does not do yet.
2. [Design](docs/design.md): the workflow, the architecture, the data model, candidate generation, trade-offs and scale.
3. [Matching strategy](docs/matching-strategy.md): how candidates are found and pairs decided.
4. [Decisions](docs/decisions.md): each significant choice, with the alternatives discarded.
5. The code path, from the outside in: [the acceptance test](tests/Acceptance/MatchCommandTest.php), [the command](src/Matching/Infrastructure/Cli/MatchCommand.php), [the use case](src/Matching/Application/MatchPrivateProduct.php) and [the matching outcome](src/Matching/Domain/Decision/MatchingOutcome.php).

Also: the [domain model](docs/domain-model.md), the [glossary](docs/glossary.md), [data quality](docs/data-quality.md), the [roadmap](docs/roadmap.md) the prototype was built from, and how [AI was used](docs/ai-usage.md).

## Setup

PHP 8.4 or later and Composer.

```bash
composer install
```

The sample files are not in the repository. Put them in `data/` to run on the whole sample:

- `data/use-case-private_products-intersport.csv`
- `data/use-case-public_products-final.csv`

## Run

On the fixtures, a few real rows from the sample:

```bash
bin/match tests/Fixtures/private_products.csv tests/Fixtures/public_products.csv
```

On the whole sample, writing the matches to a file:

```bash
php -d memory_limit=2G bin/match data/use-case-private_products-intersport.csv data/use-case-public_products-final.csv > matches.jsonl
```

On another dataset, such as a held-out one, run the same command with its two files. New attribute keys go in `config/ingestion.php`, and the rival stores of each private store in `config/matching.php` (by default, every public store in the input). Memory grows with the public products that share a GTIN or a brand with the private file.

Each line of the output is one private product: its connections and suggestions, each with its decision, reason, method, score, evidence, the passes that found it, a timestamp, the policy version and a review snapshot, then the rival stores with no candidate and those with only non-matches. A summary goes to standard error. Thresholds, limits and rival stores are in `config/matching.php`; the attribute keys and aliases in `config/ingestion.php`.

## Sample run

The run on the whole sample above, with the shipped configuration, on an Apple M5 laptop with PHP 8.5:

- 52,192 active private products matched against 1,717,072 public rows, read once.
- Time: 99 s.
- Peak memory: 1.6 GB, almost all of it the in-memory index of the public products that share a GTIN or a brand with the private catalogue (about 615,000). PHP's default memory limit is too low for it.
- Candidates per private product: 40 on average, 74 at the 99th percentile, 85 at most. Never more than K per pass and rival store.
- 25,958 connections for 17,405 private products, almost all by a trusted GTIN. 64,848 suggestions for 19,983 private products. 25,647 private products got neither.
- 25 would-be connections were demoted to suggestions because several products in one rival store qualified.
- No row was set aside.

## Spot check

A first measure of precision, on the run above. 50 connections and 20 suggestions were drawn at random (seed 20261208): 46 of the 25,954 connections by a trusted GTIN, all 4 connections by a less trusted GTIN with brand and title support, and 20 of the 64,848 suggestions. I labelled each pair by comparing titles, sizes and both product photos; an AI first pass proposed each label and I checked it. The labels are in [spot-check.csv](docs/spot-check.csv).

- **Connections**: 49 the same product and variant, 0 wrong, 1 unsure (the same Speedo swimsuit, sized `36` in one store and `40 FR` in the other). With 0 wrong out of 49, the error rate is at most about 6% (95% upper bound). Titles alone would have misled: one pair shares no title word, but the photos show the same 6-pack of headbands.
- **Suggestions**: 18 wrong, 2 unsure, none clearly right. Almost all are the right brand and model, or a sibling model, in another colour or size, or the men's version of a women's product. Keeping them out of the connections was right, but most would waste a reviewer's time: the public product often has no size, so the variant evidence is unknown, and titles do not tell colours apart.
- **Recall finding**: public sizes written as `36 - 5.5` (EU then US) are not read as 36, so the variant evidence is unknown where it could agree.

Limits: one labeller, one sample, and a small one. It shows connections are not often wrong; it cannot show a rate below a few percent. It does not measure recall. These labels are the seed of the labelled set (what comes next, step 1).

## Checks

The same three checks run in CI:

```bash
composer test
```

```bash
composer analyse
```

```bash
composer deptrac
```

## Known limitations

- **Memory.** The public products worth comparing are kept in memory: 1.6 GB on the sample. Production needs real indexes (see the design).
- **Every run starts from scratch.** There is no persistence: no existing connections, no rejected pairs, and each run reads and sanitizes the whole public file again.
- **Suggestions cannot be accepted, rejected or expired.** The lifecycle is designed in the [domain model](docs/domain-model.md), not built ([D-021](docs/decisions.md)):
  - It needs a match registry. Accept, reject and expire change state that must outlive the run, and there is no persistence, so the next run would forget every decision.
  - Nothing would call it. Accept and reject come from match review, a UI the requirements leave out of scope; expiry comes from incremental re-matching on product changes. Both are designed only.
  - The time budget went to what decides match quality: candidates, evidence and the confidence policy, run and tested end to end. The lifecycle adds no precision to a single run.
- **Thresholds and weights are hand-set**, not tuned on labelled data. Precision is only spot-checked on 70 pairs (see Spot check), and recall is unknown.
- **Titles are compared word by word, in their own language.** Token Jaccard, no translation: a pair titled in two languages shares no words and stays a suggestion at best.
- **Rival stores default to every public store in the input**, as the data has no list of followed stores.
- **Single process.** No partitioning by store and no parallel runs.

## What comes next

In order, each with the reason it comes first:

1. **A labelled set of tricky pairs**, checked on every change. Precision of connections is the first goal, and today it is only spot-checked: the thresholds are hand-set. Labels turn every later change into a measured one, starting from the spot check's 70 pairs.
2. **The private product's matches**: the aggregate that records each run and carries out accept, reject and expire. A suggestion is only useful once a reviewer can act on it, and these rules (never touch an existing connection, never propose a rejected pair again) protect precision across runs.
3. **Persistence of the match registry**, so existing connections and rejected pairs feed each run. Without it every run starts from nothing, so a manual connection or a rejection is forgotten.
4. **Dedicated indexes filled once at ingestion** (key-value for GTINs, a search engine for titles), **and incremental re-matching on product changes.** The in-memory index is the limit to scale (1.6 GB for the sample), and re-matching only what changed is what makes 775M missing connections reachable.
5. **Match review and quality monitoring.** They close the loop: reviewer decisions become labels, and monitoring catches precision drift per store before customers do.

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
