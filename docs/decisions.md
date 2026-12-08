# Decisions

Key design decisions, with the alternatives we discarded. New decisions are added at the end.

## D-001 Rules, not machine learning, for the confidence policy

- **Decision**: hand-set, ordered rules with configured thresholds.
- **Discarded**: a trained classifier or learned Fellegi–Sunter weights; LLM-based matching.
- **Why**: there are no labels, the time budget is short, and every decision must carry an explainable reason. Learned weights come later, from reviewer decisions.

## D-002 A non-match is a decision, not an exception

- **Decision**: connection, suggestion and non-match are all valid results of matching a pair. Exceptions are reserved for broken invariants and invalid input.
- **Discarded**: throwing on a non-match; modelling refusals as domain events.
- **Why**: two products being different is a normal answer, not a refused operation. Invalid input (e.g. an invalid GTIN) and broken invariants (e.g. a second automatic connection in one store) must still fail loudly.

## D-003 The ambiguity guard is a separate per-store policy

- **Decision**: after the per-pair confidence policy, a separate policy demotes all connections when one rival store has more than one.
- **Discarded**: a rule inside the per-pair chain; a check inside the aggregate; letting the connections collection throw and catching it.
- **Why**: the guard must see every pair at once. Keeping it out of the aggregate keeps the aggregate orchestrating only, and avoids exceptions as control flow.
- **Amended by D-012**: the guard now keeps several connections in one store when they are equivalent offers, and demotes them only when they differ from each other.

## D-004 Multi-pass blocking: GTIN plus brand and title tokens

- **Decision**: the union of a same-GTIN lookup and a same-brand, shared-title-token lookup, with a frequent-token cutoff and a top-K limit. The cutoff counts the products of the brand in the rival store that have the token, the list the lookup would read, and skips tokens above it. If every shared token is above it, the rarest ones are still used.
- **Discarded**: GTIN only (misses about 86% of the sample); comparing every pair (does not scale); embedding search (needs extra infrastructure and is harder to explain). For the cutoff: a share of the brand's products instead of a count (in a small brand every word is in most products, so every token would be skipped); one count across all stores and brands (a word common in one brand can tell products apart in another); skipping every frequent token with no fallback (a product whose words are all common would get no candidates from this pass).
- **Why**: cheap, explainable, and each pass covers the other's blind spot.
- **Prototype**: both passes and both limits are built. The frequent-token cutoff counts products per store, brand and token, from the counts the index keeps, and is injected configuration. The fallback still reads the rarest list, however long; K bounds what it returns.

## D-005 Private and public products are separate types

- **Decision**: two types instead of one product with an environment flag.
- **Discarded**: a single product type.
- **Why**: their trust differs, and the two sides of a match must never be swapped by mistake.

## D-006 Sanitization is an Anti-Corruption Layer; GTIN rules stay in the domain

- **Decision**: parsing raw records and `Attributes` lives in infrastructure. GTIN validation and trust levels live in the domain.
- **Discarded**: everything in the domain (couples it to the raw format); everything in the data source reader (business rules in infrastructure).
- **Why**: source quirks stay out of the model, and business rules stay testable without files.

## D-007 Automatic matching only fills missing connections

- **Decision**: rival stores where the private product already has a connection are skipped. Manual connections are never changed.
- **Discarded**: re-evaluating and overwriting all connections on every run.
- **Why**: a person's decision is more trustworthy than an automatic one, and re-evaluating existing connections adds cost without adding coverage.
- **Amended by D-012**: a store with a connection is no longer skipped. Existing connections are still never changed, but an equivalent offer of a connected product can be added.
- **Prototype**: the input files hold no connections and the match registry is designed only, so a run starts with no existing connections. The existing-connections port is designed only.

## D-008 The prototype streams the public file once and keeps only plausible candidates in memory

- **Decision**: load the private catalogue into memory. Stream the public file once and keep only eligible products (the domain's candidate eligibility rule) whose GTIN or brand appears in the private catalogue, reduced to the features we compare. Match each private product and write its result straight away.
- **Discarded**: loading the whole public file (it does not fit in memory); SQLite staging with per-chunk checkpoints (it solves snapshot scale, which the requirements only ask us to discuss, and costs a large share of the budget); DuckDB (risky from PHP through FFI); external sort-merge or hash partitioning (more code, same result on the sample).
- **Why**: the requirements give the volume snapshot "for architecture discussion only". The prototype must run on the sample and on a held-out dataset of similar shape. The path to production volumes is explained in the design document.

## D-009 How matches change after a product changes

- **Decision**: only identity-relevant changes (GTIN, brand, title, variant, `Active`) affect matches. An automatic connection becomes inactive when its public product becomes inactive or its GTIN now conflicts. A manual connection is never deactivated automatically; it is sent to match review instead. Rejections are kept, and a rejected pair is proposed again only after an identity-relevant change to either product.
- **Discarded**: never deactivating connections (stale connections reach reporting); deactivating manual connections automatically too (overrides a person's decision); forgetting rejections (reviewers see the same wrong pair on every run); never proposing a rejected pair again (a corrected GTIN could never be reconsidered); reacting to any change, such as price or stock (constant churn with no identity meaning).
- **Why**: a doubtful connection must not stay active, and a person's decision is only reviewed by a person. These rules answer open questions in the README, so they may change once those questions are answered.

## D-010 Indexing is a component of its own, separate from candidate generation

- **Decision**: Indexing keeps the product indexes up to date on every change. Candidate generation only looks them up, when a matching run is requested. They share the index through a port with two sides: writing and lookup. Indexing owns tokenisation and token counts, and candidate generation reuses them.
- **Discarded**: one candidate generation component that both indexes and looks up (it hides that indexing a product and matching are separate steps, with different triggers); indexing inside standardisation (standardisation translates one row and stores nothing).
- **Why**: they are triggered, scaled and fail differently. A public product is indexed once and shared by every customer, while lookups run per customer and per private product. Private-side indexes stay per customer, so tenants remain isolated.

## D-011 An EAN built from a REF gets the lowest trust level

- **Decision**: when a product carries `EAN_FROM_REF`, its EAN gets a new trust level, "derived from REF", below inferred. It can support a suggestion but never creates a connection. A GTIN agreement takes the lower trust of its two sides, so this applies even on the private side.
- **Discarded**: trusting the EAN as given (in the sample it is the REF's digits padded with zeros, and it can pass the check digit by chance, so it risks false connections); dropping it entirely (loses a useful hint for suggestions).
- **Why**: the requirements say `EAN_FROM_REF` "indicates derivation, not independent confirmation". Precision of connections comes first, and the evidence stays visible for review.

## D-012 Several connections per rival store, for equivalent offers only

- **Decision**: a private product can have several connections in one rival store when the qualifying public products are equivalent offers of each other: they share a GTIN, have the same brand, no variant conflict, and titles at least as similar as a configured threshold. If they differ from each other, the ambiguity guard demotes all of them to suggestions. In a store that already has a connection, an equivalent offer of a connected product becomes a new connection, and other candidates there are ignored. Existing connections are never changed.
- **Discarded**: at most one connection per rival store (loses the other sellers' prices on marketplaces, and the requirements set no such limit); several connections with no check (two different products sharing a wrong EAN would both be connected, and the sample has such cases, e.g. two different Buff neck warmers with one EAN in store 28349); skipping stores that already have a connection (a new seller would never be connected).
- **Why**: on a price-intelligence platform, every seller's price for the same product is useful. The requirements ask for the corresponding products in each followed store and caps only suggestions. Checking that the offers are equivalent keeps precision when EANs are wrong.
- **Prototype**: the equivalent offers specification and the guard are built, with the equivalence threshold as injected configuration. Adding an equivalent offer next to an existing connection is designed only: the input files hold no connections.
- **Threshold**: 0.8 is proposed from the sample. In the first 600 MB of the public file, 20 pairs of active products share an explicit EAN and a brand in one store, with no different SubTitle. Three reach 0.8, and all three are the same product listed twice (a TYR swim cap in white, the same cap in blue, and ESI grips); the other 17, such as two different Overstims products, stay below.
- **Risk**: a long title that differs by one meaningful word, such as a colour, can still reach the threshold (10 shared words out of 12 is 0.83). Both products would then be connected, where the guard alone would have made them suggestions. The sample shows no such pair, the threshold is configuration, and quality monitoring's audit sample of automatic connections would surface it.

## D-013 The matching outcome is a value object; the aggregate is the private product's matches

- **Decision**: the matching outcome is the result of one run, a value object built once and never changed. The aggregate is the private product's matches: every connection, pending suggestion and rejected pair of one private product, across runs and reviews. It records outcomes, carries out accept, reject and expire, and protects the rules that span runs. One version number per private product handles concurrent changes. The match registry is its repository.
- **Discarded**: the matching outcome as the aggregate (it has no identity, is never loaded again and protects nothing over time, so rules spanning runs would leak into the use case or the repository); one aggregate per suggestion or per connection (the rules involve all matches of a private product in a store, so they could not be checked in one place); one aggregate per customer (too large, and unrelated products would block each other's writes).
- **Why**: an aggregate is a consistency boundary around state that changes over time. One private product's matches are the smallest set that the rules involve, stay small, and partition by customer.

## D-014 A restricted circulation number is never GTIN evidence

- **Decision**: a GTIN in a range GS1 reserves for internal use (e.g. EAN-13 starting with 2) is valid, but the GTIN knows it is not globally unique. An agreement on such a GTIN is not GTIN evidence, so it never creates a connection. Two different numbers are not a conflict either: the GTIN comparison ignores them, so a product with only such a number has unknown GTIN evidence. The pair can still become a suggestion through brand and title.
- **Discarded**: treating it like any GTIN (two stores can give the same in-store number to different products, so it risks false connections); rejecting it as invalid (it is a valid GTIN, and 115 private products would lose their EAN); a lower trust level (trust describes where a GTIN came from, not the number itself, and even the lowest level supports a suggestion on GTIN alone).
- **Why**: precision of connections comes first. The rule is fixed by GS1 and read from the prefix alone, with no external lookup. The sample has such numbers on both sides, e.g. `02000000008455` for a pair of pedals in store 28843.

## D-015 Words in variants and brands go through an alias table, never hard-coded in the domain

- **Decision**: language-neutral rules (case, numbers, decimals, fractions, ranges, separators) live in the domain value objects. Words, such as the spellings of one size ("One Size", "Unique", "Taille unique") or brand aliases, are translated by an alias table in the Anti-Corruption Layer, read from configuration. When two variants or brands cannot be compared, e.g. two words with no known alias, the evidence is unknown, never a conflict. In production, the alias table becomes the Vocabulary component (designed only).
- **Discarded**: hard-coding one-size synonyms in the `Variant` value object (it ties the domain to French and English, and every new language means editing domain code); building the full Vocabulary now (versioning, per-customer overrides, automatic filling and review do not fit the time budget); normalising variants with an LLM now (it needs an offline pipeline and review); treating any difference as a conflict (an unfamiliar spelling would turn a true match into a non-match); requiring the variant to agree, not just not conflict, when the only agreeing GTIN is inferred (see below).
- **Why**: the platform reads many languages and source conventions, so the vocabulary must grow without code changes. A missing alias then costs recall (a suggestion instead of a connection), never precision. Numbers and letter sizes keep their full power to conflict, so `47` and `41.5` never match.
- **Measured risk of unknown variants**: an inferred GTIN is often shared by a whole product family in one store (6,543 groups, 50,307 products in the sample). 95% of these groups are size families, which conflict on numbers or letter sizes. Families that differ only by colour, where the variant is unknown, are 2 groups and 5 products, and the colour in the title makes the ambiguity guard demote them. The real gap was size ranges (`XS/S`, `M/L`, `L/XL`: 306 groups, 1,132 products), which the separator rule merged into one word. It is fixed in `Variant`, which keeps them as ranges, instead of a blanket safeguard that would cost recall wherever the variant is empty (41% of public rows). If quality monitoring shows false connections on inferred GTINs, the safeguard is one more confidence rule.

## D-016 Title and category similarity use plain token Jaccard, not a weighted measure

- **Decision**: title similarity and category overlap are token Jaccard: shared words divided by all distinct words on both sides. Every word weighs the same. The frequent-token cutoff skips very common words when looking for candidates (D-004); the similarity itself counts every word.
- **Discarded**: TF-IDF weighted Jaccard, where rare words weigh more (cheap to code from the word counts the candidate index already keeps, but its weights depend on the whole public snapshot, so the same pair scores differently after each crawl, and every decision would need the version of the weight table to stay explainable and reproducible; it also needs a choice of scope, global, per rival store or per tenant); embeddings (not explainable, and need a model to host and version).
- **Why**: a decision must be explainable and reproducible from the two products alone. Title similarity is never the only evidence for a connection, and category overlap only adjusts the score, so a common word cannot create a connection on its own. A weighted measure is one more comparator, with no change to existing code, worth adding when quality monitoring shows false connections caused by common words.
- **Time budget**: plain Jaccard is chosen because of the time budget. Ideally, candidates are ranked by the search engine with BM25 (a refined TF-IDF that OpenSearch gives out of the box), and a TF-IDF cosine comparator scores each pair. Its word weights come from the token counts the index already keeps, versioned with the policy version so decisions stay reproducible. In PHP it can use Rubix ML behind a port, as an adapter, so the domain stays pure.

## D-017 The prototype compares titles in their own language

- **Decision**: title words are compared as written, with no translation. The same product titled in two languages ("Leather Jacket" and "Chaqueta de Cuero") gets no title similarity, so a pair connected only by an inferred GTIN stays a suggestion. In production, the Vocabulary maps product-type and material words across languages to one canonical word, mined from explicit GTIN agreements and reviewed (designed only); a multilingual title comparator covers the rest later.
- **Discarded**: building the cross-language word table now (it needs the mining pipeline and review, which do not fit the time budget, and the sample is all French, so it could not be tested on real data); embeddings now (a model to host and version, and scores that are harder to explain, see D-016); machine translation of every title at ingestion (a cost per product, translation errors and results that change with the translation service); skipping the title check when the languages differ (an inferred GTIN is often shared by a whole product family, and the title check is what catches it).
- **Why**: the gap costs recall and review time, never precision. Cross-language pairs become suggestions, where a reviewer decides. The fix is a Vocabulary entry or one more title comparator, with no change to existing code.

## D-018 The review snapshot is read through a port, only for matches

- **Decision**: the public data a reviewer needs (title as written, URL, photo URL, price and currency) is a review snapshot, read through a port only for the public products that become connections or suggestions. The product index keeps identities and matching features only.
- **Discarded**: keeping the snapshot on the public product in the index (hundreds of MB for the 1.7M public rows of the sample, for data matching never reads, and the index would hold raw data); filling snapshots in a second pass over the public file after matching (a match would be incomplete when it is built, and the file would be read twice); no snapshot, only the public identity (the reviewer would open the store's live page, which may have changed since the decision).
- **Why**: per private product, at most its connections and the suggestion limit are read, so the cost does not grow with the public catalogue. In the command line, the adapter can keep each row's byte offset and read back only the rows it needs. The reviewer sees the data the decision saw.

## D-019 The deciding confidence rule sets the matching method

- **Decision**: each confidence rule sets the method of the pair decisions it makes. Rules that decide from identifiers and fixed checks without the score (trusted GTIN, supported GTIN, contradictions, the ambiguity guard) are deterministic rules. Rules that compare the score with the minimum score (minimum score, GTIN conflict) are automated decisions. Manual comes from match review (designed only).
- **Discarded**: one method, automated decision, for every match the service makes (quality monitoring could not tell GTIN connections from score-based ones); deriving the method from the kind, connection or suggestion (a demoted connection and a score-based suggestion would look the same).
- **Why**: quality monitoring measures precision per method, and the two fail differently. A deterministic rule fails when its identifier is wrong, which is fixed with trust levels; an automated decision fails when weights or thresholds are wrong, which is fixed with a new policy version.

## D-020 The command line writes one JSON line per private product

- **Decision**: `bin/match` writes one JSON line per matched private product to standard output: the private identity, its connections and suggestions with every field a match carries, and the rival stores without candidates or with only non-matches. A summary goes to standard error: products matched, public products indexed, set-aside rows, time, peak memory and candidates per product.
- **Discarded**: one line per match (a private product with no match would leave no line, so "no candidates" and "only non-matches" would be lost); CSV (evidence and review snapshots are nested, and flattening them loses structure); a database (persistence of the match registry is designed only).
- **Why**: a line per private product is the matching outcome as the domain builds it, so a reviewer or a downstream job reads one product at a time, and the output streams like the input. JSON Lines is read by every tool without a schema.

## D-021 The suggestion lifecycle is designed, not built

- **Decision**: the prototype produces suggestions but cannot accept, reject or expire them. The lifecycle and the aggregate that carries it out, the private product's matches (D-013), are designed only.
- **Discarded**: transitions on a suggestion inside the matching outcome (the outcome is a value object of one run, so a changed status would be lost and no rule spanning runs could be checked); the aggregate with an in-memory repository only (it would hold state for one process and nothing would call it, so it is code without a path); the aggregate with a database (persistence, review and re-matching together do not fit the time budget).
- **Why**: the transitions only mean something with a match registry that keeps state across runs, and with callers: match review for accept and reject, incremental re-matching for expiry. None of them is in the time budget. The budget went to the single run that decides match quality. Next: a labelled set first, then this aggregate (README, what comes next).
