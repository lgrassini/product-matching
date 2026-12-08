# Domain model

The concepts and rules of the Matching context, in detail. It knows nothing about storage. The [design](design.md) gives the overview; terms are in the [glossary](glossary.md).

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
- **Suggestion**: an unconfirmed match, with its method, reason, source, score and timestamps. Its lifecycle is designed only ([D-021](decisions.md)): a pending suggestion can be accepted (it becomes a manual connection), rejected or expired, by a reviewer or a product change. In the prototype a suggestion is only part of a matching outcome, with no status to change.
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

## Match lifecycle (designed only)

How connections and suggestions change after the run that created them. The private product's matches aggregate enforces these rules; incremental re-matching (component 10) triggers them.

- **When a connection stops being active:** an automatic connection becomes inactive when its public product becomes inactive or its GTIN now conflicts. A manual connection is never deactivated automatically; it is sent to match review instead.
- **Rejected pairs:** rejections are kept, so a rejected pair is proposed again only after an identity-relevant change to either product. A matching run reads the private product's rejected pairs along with its existing connections, and a regenerated suggestion for a rejected pair is dropped before the suggestion limit, so it never takes a slot. Dropping it is a decision, not an error.

What incremental re-matching does for each kind of change:

- **Not identity-relevant** (e.g. price, stock): nothing.
- **New private product:** match it.
- **Private product changed:** expire its pending suggestions. If a GTIN now conflicts with one of its connections, deactivate it when automatic, or send it to match review when manual. Allow its rejected pairs again, and match it again.
- **New public product:** a reverse lookup finds the private products with the same GTIN or brand, whose customer follows that store. Match each of them: this fills missing connections and adds new equivalent offers.
- **Public product changed:** the same clean-up for the suggestions and connections that involve it. Match the affected private products again, plus those the reverse lookup finds with its new values.
- **Public product becomes inactive:** expire its suggestions, deactivate its automatic connections and send its manual ones to match review. Match those private products again.
- **New policy version:** a backfill matches again every private product with a missing connection.
- **Private product becomes inactive:** its suggestions expire and it is not matched. What happens to its connections is an open question (README).
