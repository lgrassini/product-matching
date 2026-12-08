# Design

For each private product, find the matching products in the customer's rival stores. The result is either a **connection** (reliable, very few false positives) or a **suggestion** (plausible, needs review). Precision comes first.

Domain terms are defined in the [glossary](glossary.md).

## Documents

- [Glossary](glossary.md): the ubiquitous language
- [Data quality and sanitization](data-quality.md): risks, and how products are cleaned before matching
- [Matching strategy](matching-strategy.md): candidate generation, evidence and decision rules
- [Decisions](decisions.md): key decisions and the alternatives we discarded

## Workflow components

The workflow follows the classic record-linkage pipeline (references in the [matching strategy](matching-strategy.md)).

1. **Ingestion** (coded, minimal): readers stream raw records into private and public products, identified by `(StoreID, Code, SubCode)`. Raw values are kept.
2. **Standardisation** (coded): the translator parses `Attributes` into typed evidence with provenance, validates GTINs, and normalises brand, title and variant. Words in variants and brands are translated through the alias table (component 11). A record it cannot translate is set aside with a reason.
3. **Indexing** (coded, in memory): keeps the product indexes up to date with each clean product. Active public products are indexed per store, by GTIN and by brand + title tokens; inactive ones are removed. It owns tokenisation and token counts, so lookups follow the same rules. A public product is indexed once and shared by every customer. A private-side index by GTIN and brand, kept per customer, serves the reverse lookup (designed only). Indexing a product never starts a match. The prototype builds the index once per run from the input files, through one port; updates, removals and the split into writing and lookup sides are designed only.
4. **Candidate generation** (coded): looks up the product indexes to find the few public products worth comparing with one private product, by GTIN and by brand + title tokens, in the customer's rival stores. In a store that already has a connection, only equivalent offers of a connected product are kept (designed only: the prototype starts with no existing connections). Brand + REF/MPN is designed only.
5. **Pairwise comparison** (coded): produces the evidence for each candidate pair: agree / conflict / unknown for GTIN, brand and variant, and a similarity from 0 to 1 for title and category overlap. Category overlap only adjusts the score. A variant or brand that cannot be compared, e.g. two words with no known alias, is unknown, never a conflict.
6. **Confidence policy** (coded): decides connection, suggestion or non-match. The ambiguity guard keeps several connections in one store only when they are equivalent offers (e.g. marketplace sellers) and demotes the rest, and suggestions are ranked and capped. The guard asks the equivalent offers specification ([D-012](decisions.md)).
7. **Match registry** (rules coded, repository designed only): holds every connection and suggestion, keyed by the match identity, with method, reason, evidence and timestamps. It enforces their rules: a pending suggestion can be accepted, rejected or expired, and automatic matching never changes existing connections; in a store that already has one, it only adds equivalent offers. These rules span many runs and reviews, so they live in one aggregate per private product, **the private product's matches**, which the registry saves and loads as its repository.
   - **When a connection stops being active:** an automatic connection becomes inactive when its public product becomes inactive or its GTIN now conflicts. A manual connection is never deactivated automatically; it is sent to match review instead.
   - **Rejected pairs:** rejections are kept, so a rejected pair is proposed again only after an identity-relevant change to either product. A matching run reads the private product's rejected pairs along with its existing connections, and a regenerated suggestion for a rejected pair is dropped before the suggestion limit, so it never takes a slot. Dropping it is a decision, not an error.
8. **Match review** (designed only): reviewer queues and the UI that accept or reject suggestions, and check connections: the audit sample and doubtful manual connections. Their decisions become labelled data.
9. **Quality monitoring** (designed only): watches matching quality per store: the precision of connections (the key metric), the suggestion acceptance rate, set-aside rows, rival stores with no candidates vs only non-matches, and drift over time. It sends a small sample of automatic connections to match review, so people check connections too. When quality drops, it alerts an engineer, who changes rules or thresholds and ships a new policy version. Nothing tunes itself.
10. **Incremental re-matching** (designed only): routes each indexed change to matching. It decides which existing matches are now outdated and which private products must be matched again. It never compares products itself. For each kind of change:
    - **Not identity-relevant** (e.g. price, stock): nothing.
    - **New private product:** match it.
    - **Private product changed:** expire its pending suggestions. If a GTIN now conflicts with one of its connections, deactivate it when automatic, or send it to match review when manual. Allow its rejected pairs again, and match it again.
    - **New public product:** a reverse lookup finds the private products with the same GTIN or brand, whose customer follows that store. Match each of them: this fills missing connections and adds new equivalent offers.
    - **Public product changed:** the same clean-up for the suggestions and connections that involve it. Match the affected private products again, plus those the reverse lookup finds with its new values.
    - **Public product becomes inactive:** expire its suggestions, deactivate its automatic connections and send its manual ones to match review. Match those private products again.
    - **New policy version:** a backfill matches again every private product with a missing connection.
    - **Private product becomes inactive:** its suggestions expire and it is not matched. What happens to its connections is an open question (README).
11. **Vocabulary** (designed only; a configuration file in the prototype): the aliases that standardisation uses to translate words into the model's values, for variants ("Einheitsgröße", "Talla única" and "One Size" all mean one size) and brands ("Hoka" for "Hoka One One"). See [D-015](decisions.md).
    - **Languages:** every alias belongs to a language, because the same letters mean different things. Spanish and Portuguese write letter sizes as `P` (pequeño), `M`, `G` (grande) and `GG` or `XG`, aliases of `S`, `M`, `L` and `XL`; but `P` can mean "petite" in English, and `G` means nothing in French. The translator picks the language from the store (its `CountryCode`, or the language detected in its titles) and applies only that language's aliases, plus the ones that hold in every language. A spelling with no alias in its language stays unknown, never a conflict.
    - **Title words across languages:** product-type and material words ("chaqueta", "veste" and "Jacke" mean jacket; "cuero" and "cuir" mean leather) are mapped to one canonical word before titles are compared, so "Chaqueta de Cuero" and "Leather Jacket" share words. Only this bounded set: a table of every title word would be too large to review, and ambiguous words ("basket" is a sneaker in French) would create false title agreements. Everything a table cannot cover is left to a multilingual title comparator (embeddings), added later as one more comparator ([D-017](decisions.md)).
    - **Scope:** a global table for public data, shared by every customer, with one section per language, and overrides per customer for private catalogues.
    - **Versioned:** the vocabulary version is part of the policy version, so an old decision stays explainable.
    - **Filled automatically:** two stores that list the same explicit GTIN with different spellings propose an alias. The same pairs with titles in two languages propose translations of title words: over many pairs, "chaqueta" keeps lining up with "jacket". An LLM can also normalise each distinct spelling once, offline (the sample has about 72,000 distinct public SubTitles for 1.7 million rows). Match review approves the proposals.
    - **Monitored:** quality monitoring tracks the share of unknown variants and brands, and of cross-language pairs left as suggestions, per store and language, which shows where aliases are missing.
    - **In the prototype:** a configuration file read by the translator, with the spellings seen in the sample.

The prototype codes components 1 to 6 for one private product, runnable from a CLI on the sample CSVs. The public file is streamed, not loaded ([D-008](decisions.md)). Then, if time allows, the suggestion transitions of component 7. What triggers them (review, re-matching) stays designed only.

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

The concepts and rules of the Matching context. It knows nothing about storage.

Value objects:

- **Product identity**: `(StoreID, Code, SubCode)`. It is never merged across stores.
- **GTIN**: validated and normalised. It carries its provenance and trust level (explicit, source-derived, inferred, derived from REF).
- **Brand**, **title tokens**, **variant**: the sanitized features used for comparison.
- **Evidence**: one agree / conflict / unknown fact about a pair, with its provenance.
- **Score**: a number from 0 to 1; it throws outside that range.
- **Matching method**: manual, deterministic rule or automated decision.
- **Reason**: the rule that decided and the evidence behind it; never empty.
- **Match identity**: the private identity plus the public identity (the 6-tuple from the requirements).
- **Suggestion limit**: the configured cap (normally 5–10).

Entities, aggregates and the result of a run:

- **Private product** and **public product**: separate types, because their trust differs and the two sides of a match must never be swapped.
- **Connection**: a confirmed match, with its method, reason and timestamps.
- **Suggestion**: an unconfirmed match, with its method, reason, source, score and timestamps. It owns its transitions: a pending suggestion can be accepted (it becomes a manual connection), rejected or expired. What triggers them, a reviewer or a product change, is designed only.
- **Matching outcome**: a value object, the result of one matching run for one private product: its new connections, its ranked suggestions, and for each rival store with neither, whether no candidate was found or every candidate was a non-match. It is built once and never changes. Its collections own the rules within the run.
- **Private product's matches** (designed only): the aggregate. It holds every connection, pending suggestion and rejected pair of one private product, across all runs and reviews, and it is identified by the private product identity. It records a matching outcome, and it carries out accept, reject and expire on its suggestions. It protects the rules that span runs: only equivalent offers next to an existing connection, only a pending suggestion changes state, a rejected pair is not proposed again. A version number per private product handles concurrent changes (optimistic locking), e.g. a reviewer accepting a suggestion while re-matching expires it. It stays small, because connections per store and suggestions are capped.

Collections (they own their rules; the outcome and the aggregate only orchestrate):

- **Candidates**: the public products to compare against one private product.
- **Pair evidence**: the evidence collected for one pair. It owns finding evidence by kind, so the rules never search a raw list.
- **Connections**: starts with the private product's existing connections. A new automatic connection in a rival store that already has connections must be an equivalent offer of one of them.
- **Suggestions**: starts with the private product's rejected pairs. A suggestion for a rejected pair is dropped first; the rest are ranked by score and only the top N are kept (the suggestion limit). Both drops are expected behaviour, not errors.

Policies and ports:

- **Matching strategy**: composed of injected parts. Each part is open to extension: a new pass, evidence kind or rule is a new class, not an edit.
  - candidate generators: one per blocking pass (Strategy)
  - evidence comparators: one per evidence kind, behind one comparator interface (Strategy); pair evidence collects what the comparators given produce
  - the scorer: turns a pair's evidence into a score (Strategy)
  - the confidence policy, per pair: an ordered list of rules (Chain of Responsibility)
  - the ambiguity guard, per rival store: a separate policy, because it must see every pair at once. It asks the equivalent offers specification, which compares two public products
- **Candidate eligibility**: only active public products may become candidates. It is a domain specification; the streaming loader asks it instead of deciding itself.
- **Existing connections are kept**: they are never changed or removed. In a rival store that already has a connection, only equivalent offers of a connected product can be added ([D-012](decisions.md)).
- **Configuration**: thresholds, the minimum trust level for a connection, K, the frequent-token cutoff, the suggestion limit, the policy version and the rival stores of each private store are injected, never constants. They are read from `config/matching.php` when the run starts.
- **Ports**: the product index, with two sides: indexing writes to it (add, update or remove a product) and candidate generation looks it up (by GTIN, or by brand + title tokens). Then the rival stores of a customer, the existing connections and rejected pairs, a clock for timestamps, and the review snapshots of public products ([D-018](decisions.md)). The prototype has the product index, the rival stores, the clock and the review snapshots. The existing connections port is designed only, because the input files hold no connections.

Decisions are not errors. The confidence policy produces valid results: connection, suggestion or non-match. Demoting ambiguous connections (the ambiguity guard) and dropping suggestions beyond the limit are also decisions.

Invariants are enforced by throwing a domain exception:

- A connection links exactly one private product to one public product.
- Adding an automatic connection to a rival store that already has one throws, unless it is an equivalent offer of a connection there. The collection starts with the existing connections and has no way to remove one, so a manual connection is never changed or removed. This is a safety net: the ambiguity guard already applies the rule.
- Only a pending suggestion can change state.
- Value objects throw on invalid input, e.g. an invalid GTIN or an invalid product identity.
- At most one active connection per match identity, across all runs. The private product's matches aggregate protects it (designed only).
- Accepting a suggestion goes through the same aggregate, so it obeys the same equivalent-offer rule as automatic matching (designed only).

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

The most important matching cases, each covered by a test:

- GTIN: EAN-13, UPC-12 and GTIN-14 forms of one code are equal; a bad check digit throws.
- Explicit GTIN agrees → connection.
- Only an inferred GTIN agrees → connection only with brand and title support, otherwise suggestion.
- A GTIN derived from a REF agrees (`EAN_FROM_REF`) → never a connection, at most a suggestion.
- Category overlap → changes the score, never creates a connection on its own.
- GTIN conflict → never a connection.
- Brand conflict or variant conflict → non-match, even if the GTIN agrees.
- Equivalent offers of one product in one rival store (e.g. marketplace sellers) → all connections (application). Offers that are not all equivalent of each other → all suggestions (unit).
- Two qualifying products in one rival store that differ from each other (e.g. two products sharing a wrong EAN) → both suggestions (ambiguity guard).
- More suggestions than the limit across rival stores → only the top N kept.
- Inactive public products → never candidates.
- Rival store with a manual connection → connection untouched; only an equivalent offer of it can be added (designed only: the prototype starts with no existing connections).
- Very frequent title token → skipped by pass B, so it does not blow up the candidate set; K bounds what is left.
- Adding an automatic connection that is not an equivalent offer to a rival store that already has one → throws (the safety net).
- Suggestion transitions: a pending suggestion can be accepted, rejected or expired; any other transition throws.
- A suggestion for a rejected pair → dropped before the suggestion limit, so a lower-ranked suggestion takes its slot (designed only: it needs the match registry).
- Score outside 0–1 → throws.
- Unknown private product → the use case throws (designed only); no rival stores → empty outcome.
- Rival store with no candidates vs one whose candidates are all non-matches → reported differently.
- Row with an invalid GTIN → the product is kept without that GTIN; row with an invalid identity → set aside with a reason, and the run continues (integration).
- Real rows from the sample files → expected connections and suggestions (acceptance).
- A labelled set of tricky pairs → precision, recall and candidate recall (true pairs never proposed as candidates) do not drop when rules change (regression suite).

Tests follow the layers: unit (domain), application (in-memory adapters), integration (data source adapters), acceptance (CLI).

## Scale and observability (designed only)

How the components run at production volumes, and how we keep them reliable. The data volume snapshot: about 547M active public products, 32M private products, 7,168 public stores, and about 775M missing connections.

- **Partition** the work by private store × rival store. Each customer only needs its rivals (median 7), so the problem splits into many independent jobs.
- **Match active products only.** This roughly halves the public catalogue.
- **Use dedicated indexes:** a key-value index for GTIN lookups, and a search engine (e.g. OpenSearch) for brand + title blocking.
- **Sanitize once, at ingestion.** An ingestion worker runs the same translator on each public product when it is collected, then indexes it. Every customer's matching reuses that result.
- **Run as queue workers:** a batch backfill for the existing gap, then incremental re-matching triggered by product-change events.
- **Monitor matching quality** per store (component 9), so precision drift is caught early.
- **Audit** every decision: it keeps the evidence behind it, so any connection or suggestion can be explained.

## Not implemented

The Review context, persistence, events, incremental re-matching, and scale and observability are designed only, because of the time budget. Each document has a short "designed only" list.

## Future improvements

Ideas beyond this design:

- A learned scorer, trained on reviewer decisions.
- A configurable size equivalence table (US and UK to EU), per brand and product type, because conversions differ by brand (adidas rounds to thirds, others to halves) and by product (shoes, trouser waists). With it, `8,5 US` and `42` agree or conflict instead of staying unknown.
- Text and image embeddings, with approximate nearest-neighbour search, to find candidates for products with poor titles and no GTIN.
