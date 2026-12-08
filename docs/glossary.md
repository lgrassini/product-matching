# Glossary (ubiquitous language)

Terms come from the requirements unless marked *(ours)*. Code uses these names.

## Actors

- **Customer**: owns a private catalogue and chooses the public stores to compare against.
- **Reviewer**: a customer user or operator who accepts, rejects or ignores suggestions, and checks connections in match review.
- **Matching service**: retrieves candidates, collects evidence, scores and classifies them as connections or suggestions.
- **Crawler / import pipeline**: supplies and refreshes public product data.
- **Downstream reporting**: consumes active connections and their history.

## Stores and environments

- **Store**: a source scope identified by `StoreID`, e.g. a customer website, competitor, marketplace or feed.
- **Private environment**: the customer's catalogue. It is the trusted reference.
- **Public environment**: products collected from monitored sources. Less trusted, may be stale or incomplete.
- **Private product**: a product in the private environment.
- **Public product**: a product in the public environment.
- **Rival store**: a public store followed by a customer.

## Product

- **Product identity**: `(StoreID, Code, SubCode)`. It is unique within a store. The same physical product has different identities in different stores.
- **Code**: the product's main identifier within a store. Its meaning is source-specific.
- **SubCode**: distinguishes a variant, child product or offer. It is part of the identity even when empty.
- **Variant**: a purchasable option such as size, colour, capacity or pack quantity. It is never collapsed into its parent without evidence.
- **Letter size range** *(ours)*: a variant covering consecutive letter sizes, written going up (`XS/S`, `L/XL`). A single letter size is a range from itself to itself. Two letter size ranges are compared by overlap: ranges that cannot overlap conflict, overlapping ones are unknown.
- **Parent product**: the product a variant belongs to (`#parent_code#`).
- **Active**: lifecycle state. `1` means active; `0` or a negative value means not found or inactive.
- **Set-aside row** *(ours)*: a raw row that cannot become a product (missing or invalid identity, unreadable row). It is skipped with a reason, and the run continues.

## Product features used for matching

- **Title / SubTitle**: the product name and its secondary text (often the variant, e.g. a size).
- **Title tokens** *(ours)*: the distinct normalised words of a title, compared with token Jaccard ([D-016](decisions.md)).
- **CategoryTags**: delimited category labels.
- **Attributes**: repeated key/value entries (`key=>value[|]…`). A key may be repeated, and one concept may appear under several keys.
- **Brand**: `#brand#`. Strong corroborating evidence.
- **Sub-brand** *(ours)*: a brand written as another brand's words followed by more words, e.g. "adidas Performance" for "adidas", or "Hoka One One" and "Hoka". Compared with that brand, it is unknown, not a conflict, and not an agreement either: different companies can share a first word ("Brooks" and "Brooks Brothers").
- **Key mapping** *(ours)*: the configuration that tells the translator what each attribute key means: the brand key, the trust level of each GTIN key, and the marker that makes every GTIN of a product derived from REF. Unknown keys are ignored.
- **Translator** *(ours)*: the Anti-Corruption Layer adapter that turns a raw row into a private or public product, using the key mapping and the vocabulary.
- **Alias** *(ours)*: a source spelling mapped to the model's value, e.g. "Taille unique" and "One Size" to one size, or "Hoka" to "Hoka One One".
- **Vocabulary** *(ours)*: the aliases for variants, brands and product-type words across languages that standardisation uses, scoped by language. Global for public data, with overrides per customer. A configuration file in the prototype.

## Identifiers

- **Identifier**: an attribute that may indicate product identity: EAN, EAN_DEDUCTED, REF, MPN, ASIN. It is kept separate from descriptive, commercial and diagnostic attributes.
- **EAN / GTIN**: the global trade item number. Strong evidence when valid, but still subject to variant and contradiction checks.
- **GTIN claim** *(ours)*: a GTIN as one attribute of a product states it, with its provenance (the attribute key) and its trust level. A product can have several.
- **Inferred EAN**: `EAN_DEDUCTED`. It is treated as an EAN, but its provenance is kept because it may be wrong.
- **Source-derived EAN**: `GOOGLE_EAN`, `SEARCH_BOX_EAN`, `EAN_`. Promoted to EAN, provenance kept.
- **Invalid EAN**: `EAN_INVALID`. Diagnostic only; never positive evidence.
- **EAN derived from REF**: `EAN_FROM_REF` marks that a product's EAN was built from its REF. Derivation, not independent confirmation, so it never creates a connection.
- **Restricted circulation number**: a GTIN in a range GS1 reserves for internal use, such as in-store labels: EAN-13 starting with 2, 02 or 04 (which includes UPC-12 starting with 2 or 4), and EAN-8 starting with 2 (an EAN-8 starting with 0 has too few significant digits and is rejected as malformed). Valid, but not globally unique, so it is never evidence that two products are the same.
- **REF**: a seller or manufacturer reference. Meaningful only within a store, brand or seller scope.
- **MPN**: Manufacturer Part Number. Strong only together with a compatible brand.
- **ASIN**: an Amazon identifier. Meaningful only in an Amazon context.
- **Normalized identifier**: `REF_NORMALIZED`, `MPN_NORMALIZED`. A comparison aid that never replaces the original.
- **Seller-specific identifier**: an identifier whose meaning depends on the source that wrote it.

## Matching

- **Provenance**: which attribute key and source produced a piece of evidence. Always kept for audit.
- **Evidence** *(ours)*: a single observed fact about a pair, e.g. "same EAN", "brand conflict", "title similarity 0.82".
- **Pair evidence** *(ours)*: all the evidence collected for one pair, searchable by kind.
- **Agreement** *(ours)*: what one piece of evidence says about a pair: agree, conflict or unknown. Unknown means the values cannot be compared (missing on one side, or two words with no known alias); it is never a conflict. A conflict is a contradiction.
- **Comparator** *(ours)*: compares one evidence kind of a pair (GTIN, brand, variant, title, category) and produces its evidence. One comparator per kind, so a new kind is a new comparator.
- **Contradiction** *(ours)*: evidence that two products are different, e.g. a different EAN or brand, or an incompatible variant.
- **Candidate** *(ours)*: a public product worth comparing to a private product.
- **Candidate eligibility** *(ours)*: the domain rule that decides which public products may become candidates. Today: active products only.
- **Matching eligibility** *(ours)*: the domain rule that decides which private products are matched. Today: active products only.
- **Plausible public product** *(ours)*: an eligible public product that shares a GTIN or a brand with at least one private product. Only plausible products are kept in the product index, because no pass could find any other ([D-008](decisions.md)).
- **Candidate generation / blocking** *(ours)*: selecting candidates cheaply instead of comparing every pair.
- **Pass** *(ours)*: one candidate generator, a cheap lookup in the product index. Pass A finds public products with the same GTIN; pass B, the same brand and shared title tokens. Each pass returns at most K candidates per rival store.
- **Candidate source** *(ours)*: the passes that found a candidate, e.g. "same GTIN". A product found by both passes names both.
- **Candidate limit (K)** *(ours)*: the most candidates one pass keeps per rival store, at least 1. Injected configuration.
- **Frequent-token cutoff** *(ours)*: the most public products of one brand in one store a title token may be found in before pass B skips it: a word that most products share, such as the brand name, no longer tells them apart. If every token a product shares is that frequent, the rarest ones are still used. At least 1. Injected configuration.
- **Product index** *(ours)*: a lookup structure over standardised products, e.g. public products by GTIN, or by brand and title token, per store. It holds identities and features, never raw data, and can be rebuilt from the Catalogue.
- **Indexing** *(ours)*: keeping the product indexes up to date as products are added, changed or become inactive. Indexing a product never starts a match.
- **Matching method**: how a match was produced: manual, deterministic rule or automated decision. A deterministic rule decides from identifiers and fixed checks, without the score (e.g. a trusted GTIN agrees, or a brand conflict). An automated decision compares the score with the minimum score. The confidence rule that decides a pair sets its method; manual comes from match review.
- **Reason**: a human-readable justification for a match.
- **Policy version** *(ours)*: identifies the rules, thresholds and translator that produced a decision, so an old decision stays explainable after they change.
- **Score** *(ours)*: how strongly the evidence supports a pair, from 0 to 1. It ranks suggestions and is compared with the minimum score.
- **Scorer** *(ours)*: turns the evidence of a pair into a score.
- **Trust level** *(ours)*: how far a GTIN can be trusted, based on its provenance, from highest to lowest: explicit, source-derived, inferred, derived from REF. The levels are ordered, so rules compare a GTIN's trust with a configured minimum.
- **Confidence policy**: the configured, ordered rules that decide whether a pair becomes a connection automatically, a suggestion, or a non-match.
- **Pair decision** *(ours)*: what the confidence policy decides for one pair: connection, suggestion or non-match, with the reason given by the rule that decided.
- **Decided candidate** *(ours)*: a candidate with its pair decision and score. The ambiguity guard and the suggestion limit work on decided candidates.
- **Non-match** *(ours)*: a pair decision meaning the two products are not the same. A valid result, not an error. Not to be confused with a reviewer's reject.
- **Equivalent offer** *(ours)*: a public product that is the same product as another one in the same store, e.g. sold by another seller on a marketplace: same GTIN, same brand, no variant conflict and near-identical titles. Equivalent offers can all be connected to the same private product.
- **Minimum title similarity** *(ours)*: the least title similarity a less trusted GTIN agreement (e.g. an inferred EAN) needs, with an agreeing brand, to become a connection, from 0 to 1. Injected configuration.
- **Equivalence threshold** *(ours)*: the least title similarity two public products in one store need to count as equivalent offers, from 0 to 1. Injected configuration.
- **Ambiguity guard** *(ours)*: if several public products in the same rival store qualify as a connection and they are not equivalent offers of each other, all of them are demoted to suggestions.

## Outcomes

- **Match**: links two product identities. It never merges their records. Each match carries its match identity, method, reason, candidate source, evidence, score, matched at, policy version and review snapshot. In code, `ProductMatch`, because `match` is a PHP keyword.
- **Match identity**: `(PrivateStoreID, PrivateCode, PrivateSubCode, PublicStoreID, PublicCode, PublicSubCode)`.
- **Connection**: a confirmed match. High precision, very few false positives. Created manually, by a deterministic rule, or by an automated decision that meets the confidence policy.
- **Suggestion**: a plausible, unconfirmed match for review. It carries both identities, method, reason, source, timestamps and enough public data to review it.
- **Matched at** *(ours)*: when the matching service proposed a match, read from a clock, in UTC.
- **Review snapshot** *(ours)*: the public data a reviewer needs to judge a match, as the public store wrote it: title, URL, photo URL, price and currency. Read only for the public products that become matches, never kept in the product index.
- **Suggestion limit**: the maximum number of suggestions per private product across the selected rival stores (normally 5–10).
- **Matching run** *(ours)*: matching one private product once. Every match it proposes carries the private product's identity, the time of the run and the policy version.
- **Matching outcome** *(ours)*: the result of one matching run for one private product: its new connections and its ranked suggestions, each with a reason, and the rival stores where no candidate was found apart from those where every candidate was a non-match. It also counts the decided candidates, the dropped ones included, to measure what each private product costs. A value object: built once, never changed.
- **Private product's matches** *(ours)*: every connection, pending suggestion and rejected pair of one private product, across all runs and reviews. The aggregate that protects the rules on how matches change, saved through the match registry.
- **Match registry** *(ours)*: the record of every connection and suggestion, with their reasons, and the rules that govern them. Saved through a repository.
- **Match review** *(ours)*: reviewers accept or reject pending suggestions, and check connections: the audit sample and doubtful manual connections. Their decisions become labelled data.
- **Quality monitoring** *(ours)*: watches matching quality per store, such as the precision of connections and the suggestion acceptance rate, and alerts an engineer when it drops.
- **Accept**: a suggestion becomes a connection.
- **Reject**: a suggestion is discarded by a reviewer.
- **Expire**: a suggestion is invalidated because a source product changed.
- **Missing connection**: a private product with no connection in a rival store. Automatic matching fills missing connections; next to an existing connection, it only adds equivalent offers.
- **Manual connection** *(ours)*: a connection created by a person. Automatic matching never changes or removes it.
