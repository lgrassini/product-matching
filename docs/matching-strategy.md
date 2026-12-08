# Matching strategy

The matching strategy covers three steps of the workflow: candidate generation, evidence collection and the decision. This follows the standard record-linkage pipeline [2]. It runs once per private product, against the active public products of the customer's rival stores.

Existing connections are never changed. A rival store that already has a connection is still matched, but only to add equivalent offers of a connected product ([D-012](decisions.md)).

For the strategy to be reliable, products must be sanitized first: validated identifiers with their provenance, plus normalised brand, title and variant. See [Data quality and sanitization](data-quality.md).

Guiding principle from the requirements: **precision for connections, uncertainty preserved in suggestions.**

## Generate candidates: multi-pass blocking (component 4)

Comparing every pair is impossible at scale. Blocking [2] keeps only plausible pairs. The passes look up product indexes kept up to date by Indexing (component 3), which also counts how often each title token appears. The candidate set is the union of several cheap passes:

- **Pass A, same GTIN**: an exact lookup in a GTIN index. Restricted circulation numbers are not looked up: they are not globally unique ([D-014](decisions.md)).
- **Pass B, same brand and shared title tokens**: a token index restricted to the brand, keeping the top-K by token overlap.

Each pass covers the other's blind spot. The sample data needs both: about 86% of public products have no usable GTIN.

Each pass is its own candidate generator, so a new pass is a new class. Two limits keep the cost bounded:

- Very frequent title tokens are skipped: a token found in more public products of the brand in the store than the frequent-token cutoff, such as the brand name in titles written "Merrell - …", or "moab" in 495 of the 2,392 Merrell titles of one store. The index keeps the count of each token, so checking it costs nothing. If every shared token is that frequent, the rarest ones are still used, so the cutoff never leaves a product without candidates from this pass ([D-004](decisions.md)).
- Each pass returns at most K candidates per rival store, so one crowded store cannot push out the others. A product found through several GTINs takes one slot. A test proves the candidate set stays bounded when a whole store qualifies.

Without them, a lookup could degenerate into comparing against a whole store.

## Collect evidence per pair (component 5)

Each piece of evidence is agree / conflict / unknown, and keeps its provenance:

- GTIN: agree, conflict or unknown. A shared GTIN agrees, with its trust level: the lower trust of the two GTINs; private GTINs are usually explicit, so it is usually the public one. GTINs with nothing in common conflict. No GTIN on one side is unknown, never a conflict: most public products have none. Restricted circulation numbers are ignored, so they neither agree nor conflict ([D-014](decisions.md)).
- brand: agree, conflict or unknown, on the normalised brands. Equal brands agree. A sub-brand is unknown: the shorter brand equals the longer brand's first words, joined (`adidas` and `adidas Performance`, `RIPCURL` and `Rip Curl Australia`). Whole words only, so `ON` and `ONLY` conflict. Unknown, not agree, because the names alone cannot tell a brand line from another company (`Brooks` and `Brooks Brothers`); the alias table turns known cases into agreements ([D-015](decisions.md)). Any other brand conflicts. No brand on one side is unknown: about one public product in five has none.
- title similarity: token Jaccard, which is simple and explainable
- variant: agree, conflict or unknown. A conflict needs two clearly comparable values that differ: two numbers (`47` and `41.5`, or sizes in thirds such as `39 1/3` and `40 2/3`) or two letter sizes (`M` and `XL`). Letter sizes compare as letter size ranges: ranges that cannot overlap conflict (`XS/S` and `L/XL`), overlapping ones are unknown (`M/L` and `L/XL`). Two letter sizes going down are not a range (`XL/S` on leggings is a size and a short leg length), so they are unknown. No variant on one side, or two words with no known alias, is unknown, never a conflict.
- category overlap: token Jaccard over the normalised `CategoryTags`. It only adjusts the score; no rule creates a connection from it, because category labels differ between stores.

Each evidence kind has its own comparator, so a new kind is a new class.

## Decide (component 6)

The decision has three stages. Connection, suggestion and non-match follow the match / possible match / non-match decision of record linkage [1]. All three are valid results, not errors. Each carries a human-readable reason.

**The score.** A pair's score is the weighted average of its known evidence: an agreement counts 1, a conflict 0, title and category their similarity. Unknown evidence is left out, so a missing GTIN neither helps nor hurts. When none of the weighted evidence is known, the score is 0: nothing supports the pair. The weights are configuration: one positive weight per evidence kind. The score ranks suggestions and is compared with the minimum score.

**Per pair: the confidence policy.** An ordered list of rules (Chain of Responsibility); the first rule that applies decides. A new rule is a new class.

1. **Non-match** on a hard contradiction: brand conflict or variant conflict.
2. **GTIN conflict**: suggestion if the score reaches the minimum, otherwise non-match. Never a connection: one product can carry several GTINs, so a conflict is a doubt, not a proof.
3. **Connection** when a GTIN agrees and its trust level is at least the configured minimum (default: source-derived).
4. **Connection** when only a less trusted GTIN agrees (e.g. inferred), provided the brand agrees and the titles are similar. A GTIN derived from a REF never qualifies: it can only support a suggestion.
5. **Suggestion** for the remaining pairs whose score reaches the minimum; otherwise **non-match**.

**Per rival store: the ambiguity guard.** If several public products in the same rival store qualify as a connection, they all stay connections only if they are **equivalent offers** of each other: same GTIN, same brand, no variant conflict, and titles at least as similar as the configured equivalence threshold. The typical case is one product sold by several sellers on a marketplace, which gives the customer every seller's price. Otherwise all of them become suggestions: in the sample, two different Buff neck warmers in one store share one EAN. This is its own policy, not a rule in the chain, because it must see every pair at once.

**Per private product: the suggestion limit.** The suggestions collection ranks by score and keeps the top N across all rival stores.

Weights, thresholds (including the equivalence threshold), K, the frequent-token cutoff and the suggestion limit are injected configuration, not constants. They are hand-set, not learned. That is a deliberate trade-off: there are no labels, the time budget is short, and every decision must be explainable.

## Scope for the time budget

Implemented:

- passes A and B, using in-memory indexes
- evidence per pair, including category overlap
- the confidence policy, the ambiguity guard and the suggestion limit

Designed only:

- the equivalent offers specification: the prototype's ambiguity guard demotes every rival store where several public products qualify ([D-012](decisions.md))
- REF/MPN blocking scoped by brand (the sample's MPNs are often scraped junk)
- weights learned from reviewer decisions (Fellegi–Sunter m/u probabilities [1] or a classifier), possibly bootstrapped with GTINs as weak labels [3]
- embedding-based candidate generation (ANN search) for products with poor titles

## References

1. Fellegi & Sunter, *A Theory for Record Linkage*, JASA, 1969. The foundational model of record linkage, with its three-way decision.
2. Christen, *Data Matching*, Springer, 2012. The standard pipeline: preparation, blocking, comparison, classification, evaluation.
3. Primpeli, Peeters & Bizer, *The WDC Training Dataset and Gold Standard for Large-Scale Product Matching*, WWW 2019. Shows that product identifiers on the web are useful for matching but noisy.
