# Design

For each private product, find the matching products in the customer's rival stores. The result is either a **connection** (reliable, very few false positives) or a **suggestion** (plausible, needs review). Precision comes first.

Domain terms are defined in the [glossary](glossary.md). The details are in [data quality](data-quality.md), the [matching strategy](matching-strategy.md), the [domain model](domain-model.md) and the [decisions](decisions.md).

## Workflow components

The workflow follows the classic record-linkage pipeline (references in the [matching strategy](matching-strategy.md)).

![Product matching workflow components: coded in green, partly coded in amber, designed only in grey](product-matching-workflow.png)

1. **Ingestion** (coded, minimal): readers stream raw records into private and public products, identified by `(StoreID, Code, SubCode)`. Raw values are kept.
2. **Standardisation** (coded): the translator parses `Attributes` into typed evidence with provenance, validates GTINs, and normalises brand, title and variant. Words in variants and brands are translated through the alias table (component 11). A record it cannot translate is set aside with a reason.
3. **Indexing** (coded, in memory): keeps the product indexes up to date with each clean product. Active public products are indexed per store, by GTIN and by brand + title tokens; inactive ones are removed. It owns tokenisation and token counts, so lookups follow the same rules. A public product is indexed once and shared by every customer. A private-side index by GTIN and brand, kept per customer, serves the reverse lookup (designed only). Indexing a product never starts a match. The prototype builds the index once per run from the input files, through one port; updates, removals and the split into writing and lookup sides are designed only.
4. **Candidate generation** (coded): looks up the product indexes to find the few public products worth comparing with one private product, by GTIN and by brand + title tokens, in the customer's rival stores. In a store that already has a connection, only equivalent offers of a connected product are kept (designed only: the prototype starts with no existing connections). Brand + REF/MPN is designed only.
5. **Pairwise comparison** (coded): produces the evidence for each candidate pair: agree / conflict / unknown for GTIN, brand and variant, and a similarity from 0 to 1 for title and category overlap. Category overlap only adjusts the score. A variant or brand that cannot be compared, e.g. two words with no known alias, is unknown, never a conflict.
6. **Confidence policy** (coded): decides connection, suggestion or non-match. The ambiguity guard keeps several connections in one store only when they are equivalent offers (e.g. marketplace sellers) and demotes the rest, and suggestions are ranked and capped. The guard asks the equivalent offers specification ([D-012](decisions.md)).
7. **Match registry** (partly coded: only the rules within one run; the lifecycle and the repository are designed only, [D-021](decisions.md)): holds every connection and suggestion, keyed by the match identity, with method, reason, evidence and timestamps. It enforces their rules: a pending suggestion can be accepted, rejected or expired, and automatic matching never changes existing connections; in a store that already has one, it only adds equivalent offers. These rules span many runs and reviews, so they live in one aggregate per private product, **the private product's matches**, which the registry saves and loads as its repository. When a connection stops being active and how rejected pairs come back are in the [domain model](domain-model.md).
8. **Match review** (designed only): reviewer queues and the UI that accept or reject suggestions, and check connections: the audit sample and doubtful manual connections. Their decisions become labelled data.
9. **Quality monitoring** (designed only): watches matching quality per store: the precision of connections (the key metric), the suggestion acceptance rate, set-aside rows, rival stores with no candidates vs only non-matches, and drift over time. It sends a small sample of automatic connections to match review, so people check connections too. When quality drops, it alerts an engineer, who changes rules or thresholds and ships a new policy version. Nothing tunes itself.
10. **Incremental re-matching** (designed only): routes each indexed change to matching. It decides which existing matches are now outdated and which private products must be matched again. It never compares products itself. What it does for each kind of change is in the [domain model](domain-model.md).
11. **Vocabulary** (designed only; a configuration file in the prototype): the aliases that standardisation uses to translate words into the model's values, for variants ("Einheitsgröße", "Talla única" and "One Size" all mean one size) and brands ("Hoka" for "Hoka One One"). Aliases belong to a language, the table is versioned with the policy version, and proposals are mined from GTIN agreements and approved in match review. Details in [data quality](data-quality.md), [D-015](decisions.md) and [D-017](decisions.md).

The prototype codes components 1 to 6, and the complete matches of component 7 (identities, method, reason, evidence, timestamp, policy version, review snapshot), runnable from a CLI on the sample CSVs. The public file is streamed, not loaded ([D-008](decisions.md)). The match registry, its suggestion transitions and what triggers them (review, re-matching) stay designed only.

## Bounded contexts

- **Catalogue** (upstream, out of scope): crawling and importing private and public products.
- **Matching** (core domain, implemented): turns products into connections and suggestions.
- **Vocabulary** (supporting, designed only): aliases for variants and brands, shared by every customer, with overrides per customer. Matching reads it through the Anti-Corruption Layer.
- **Review** (designed only): match review, the reviewer queues and the UI that accept or reject suggestions and check connections. The transitions themselves are rules of the suggestion, in Matching.
- **Reporting** (downstream, out of scope): consumes active connections.

Matching reads from Catalogue through an Anti-Corruption Layer: the sanitization step.

## Architecture

The Matching context uses hexagonal architecture (ports and adapters). Dependencies point inwards only, and Deptrac enforces this.

```
src/Matching/
  Domain/          pure PHP, depends on nothing
  Application/     use cases, depends on Domain
  Infrastructure/  adapters, depends on both
bin/match          CLI entry point
```

- **Domain**: the model and its rules. This includes the value objects (product identity, GTIN with provenance and trust, brand, variant, evidence, score, matching method, reason, match identity), connections and suggestions, and first-class collections (candidates, connections, suggestions). The matching strategy is built from injected parts: candidate generators, evidence comparators, the confidence policy and the ambiguity guard. The domain also defines driven ports (the product index, split into a writing side for indexing and a lookup side for candidate generation, rival stores, existing connections, clock) and its own domain exceptions.
- **Application**: one use case, *match a private product*. It finds candidates through the ports, applies the strategy and returns connections and suggestions, each with a reason. For a rival store with neither, it says whether no candidate was found or every candidate was a non-match: the first points to candidate generation, the second to the rules and thresholds. An unknown private product throws; a private product with no rival stores gives an empty outcome. The prototype's use case takes the private product itself, as the command line streams it, so it never looks one up.
- **Infrastructure**: the Anti-Corruption Layer, an in-memory public product index for the prototype, and the CLI. The Anti-Corruption Layer has two parts:
  - **Readers** fetch raw records from a data source: in the prototype the sample files, in production the Catalogue's stream of changes.
  - **The translator** turns one raw record into a private or public product, or sets it aside with a reason. It parses `Attributes` and builds the domain's value objects, so the domain's rules always apply.

  Readers never parse `Attributes`, and indexes never sanitize: they store products that are already translated. Any reader can use the same translator.

The boundary between layers:

- Parsing the raw `key=>value[|]` format is infrastructure.
- Deciding whether a GTIN is valid and how far to trust it is domain.

Production adapters (a search engine and key-value index, persistence, events) and the Review and Reporting contexts plug in as new adapters or contexts. The domain does not change.

## Domain model

Value objects for identities, GTINs with their trust, evidence and scores; separate private and public product types; first-class collections that own the rules of a run (candidates, pair evidence, connections, suggestions); the matching outcome of one run; and one aggregate per private product, its matches, designed only. Policies are injected parts, each open to extension: candidate generators, comparators, the scorer, the ordered confidence rules and the ambiguity guard. Details, invariants and the lifecycle of a match are in the [domain model](domain-model.md).

## Data model (designed only)

How the information would be persisted. Persistence is out of the time budget.

- **Product**: keyed by `(StoreID, Code, SubCode)`. Holds environment (private or public), title, subtitle, category tags, `Active` and lifecycle dates.
- **Product attribute**: product key, attribute key, raw value. Keys may repeat; values are never flattened.
- **Product identifier**: product key, identifier type, normalised value, provenance, trust. Indexed by normalised value for GTIN lookup.
- **Rival store**: private `StoreID` → followed public `StoreID`s.
- **Connection**: keyed by the 6-tuple, with a unique constraint on active connections. Each private product's matches carry a version number, so concurrent writes fail cleanly instead of overwriting each other. Holds method, reason with its evidence, policy version, active flag and timestamps. An append-only history supports reporting.
- **Suggestion**: keyed by the 6-tuple. Holds status, method, reason with its evidence, policy version, source, score, timestamps and a snapshot of the public data for review. It expires when either product has an identity-relevant change. A rejected suggestion is kept, so the same pair is not proposed again until one of them does.
- **Search index**: brand + title tokens, partitioned by store (e.g. OpenSearch).

## Candidate generation

Multi-pass blocking. The candidates are the union of a same-GTIN lookup and a same-brand, shared-title-token lookup. GTIN alone is not enough: about 86% of public products in the sample have no usable GTIN. Very frequent title tokens are skipped and each pass returns at most K candidates per rival store, so a lookup never degenerates into comparing against a whole store. Details are in the [matching strategy](matching-strategy.md).

## Trade-offs

- **Precision over recall.** Any doubt becomes a suggestion, not a connection: an inferred GTIN without brand and title support, a GTIN derived from a REF, a GTIN conflict, or two qualifying products in one store that are not equivalent offers.
- **Rules over machine learning.** There are no labels, the time budget is short, and every decision must carry a reason. Learned weights come later, from reviewer decisions.
- **Simple similarity.** Token Jaccard instead of TF-IDF weights or embeddings: explainable, cheap and reproducible, but every word weighs the same and it is weaker on poor titles. Chosen for the time budget: ideally the search engine ranks candidates with BM25, and a TF-IDF cosine comparator scores each pair ([D-016](decisions.md)).
- **Titles compared in their own language.** The prototype has no translation of title words, so the same product titled in two languages shares no words. A pair connected only by an inferred GTIN then stays a suggestion: recall and review time are lost, never precision. The sample is all French, so it does not show this; production has thousands of stores in many countries ([D-017](decisions.md)).
- **In-memory indexes in the prototype.** The public file is streamed once, and only products whose GTIN or brand appears in the private catalogue are kept ([D-008](decisions.md)). Memory grows with the number of candidates, and production needs real indexes (see below). Each run sanitizes the public file again. Production does it once, at ingestion (see below).
- **Unknown attributes are ignored.** This avoids treating noise as identity evidence, at the cost of missing some useful source-specific keys.

## Test plan

The matching cases that matter most, each covered by a test:

- An explicit GTIN agrees → connection. Only an inferred GTIN agrees → connection only with brand and title support, otherwise suggestion. A GTIN derived from a REF → at most a suggestion.
- A GTIN conflict → never a connection. A brand or variant conflict → non-match, even if the GTIN agrees.
- Two qualifying products in one rival store → both suggestions, unless they are equivalent offers (e.g. marketplace sellers), which all stay connections.
- More suggestions than the limit → only the top N kept. Category overlap only changes the score.
- A very frequent title token is skipped, and K bounds each pass, so the candidate set stays bounded.
- Inactive products are never matched nor candidates. A rival store with no candidates is reported apart from one with only non-matches.
- A row with an invalid GTIN keeps its product without that GTIN; a row with an invalid identity is set aside and the run continues.
- Real rows from the sample → the expected connections and suggestions (acceptance).

Designed only: a labelled set of tricky pairs, so precision, recall and candidate recall do not drop when rules change.

Tests follow the layers: unit (domain), application (in-memory adapters), integration (data source adapters), acceptance (CLI).

## Scale and observability (designed only)

How the components run at production volumes, and how we keep them reliable. The data volume snapshot: about 547M active public products, 32M private products, 7,168 public stores, and about 775M missing connections.

- **Partition** the work by private store × rival store. Each customer only needs its rivals (median 7), so the problem splits into many independent jobs.
- **Match active products only.** This roughly halves the public catalogue.
- **Use dedicated indexes:** a key-value index for GTIN lookups, and a search engine (e.g. OpenSearch) for brand + title blocking.
- **Sanitize once, at ingestion.** An ingestion worker runs the same translator on each public product when it is collected, then indexes it. Every customer's matching reuses that result.
- **Run as queue workers:** a batch backfill for the existing gap, then incremental re-matching triggered by product-change events.
- **Monitor matching quality** per store (component 9), so precision drift is caught early.
- **Survive a crash mid-run.** Each private product is one job on an at-least-once queue, so a crashed worker's job is simply retried. A retry is harmless: matches are keyed by match identity, and the version number of the private product's matches rejects a stale write. The prototype has no such safety: a crash loses the run, which is started again from scratch.
- **Audit** every decision: it keeps the evidence behind it, so any connection or suggestion can be explained.

## Not implemented

The Review context, persistence, events, incremental re-matching, and scale and observability are designed only, because of the time budget. Each document has a short "designed only" list.

## Future improvements

Ideas beyond this design:

- A learned scorer, trained on reviewer decisions.
- A configurable size equivalence table (US and UK to EU), per brand and product type, because conversions differ by brand (adidas rounds to thirds, others to halves) and by product (shoes, trouser waists). With it, `8,5 US` and `42` agree or conflict instead of staying unknown.
- Text and image embeddings, with approximate nearest-neighbour search, to find candidates for products with poor titles and no GTIN.
