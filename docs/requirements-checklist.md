# Requirements checklist

The requirements condensed into checks. Every design decision is validated against this list.

## Context

- A **reliable** product-matching workflow.
- For a **large, multi-tenant** price-intelligence platform.
- Private products are the trusted reference. Public products may have missing, incorrect, seller-specific or inferred identifiers.

## Outcomes

- **Connection**: very high precision, very few false positives. Created manually, by a deterministic rule, or by an automated decision that meets the confidence policy.
- **Suggestion**: plausible, for review. At most the configured limit (normally 5–10) per private product, across the selected public stores.
- Favour precision for connections; preserve uncertainty in suggestions.
- A suggestion carries both identities, method, reason, source, timestamps and enough public data to review it. It can be accepted, rejected, or expire when the source product changes.

## Model

- Product identity is `(StoreID, Code, SubCode)`. SubCode is part of the identity even when empty.
- A match links two identities; it never merges records. Match identity is the 6-tuple.
- Variants are never collapsed into their parent without evidence.
- Identifiers are kept separate from descriptive, commercial, control and diagnostic attributes. The original key and its provenance are preserved.
- Focus features: Title, SubTitle, CategoryTags, EAN and brand (from Attributes).

## Scale (data volume snapshot)

- Public: 547M active products (1.18B including inactive), 7,168 stores, median 12k and max 17.5M products per store.
- Private: 32M products, 1,624 stores, a median of 7 and a max of 225 rival stores per private store.
- 775M missing connections; up to 44M missing products for a single private store.
- We must explain how the prototype evolves to these volumes (technologies and strategies). Processing the full dataset, distributed infrastructure and benchmarks are not required.

## Evaluation criteria

- Match quality and avoidance of false-positive connections.
- Correctness and clarity of the data model.
- Scalability reasoning.
- Handling of missing, inferred, conflicting and seller-specific identifiers.
- Test quality and coverage of edge cases.
- Clarity of documentation, assumptions and trade-offs.

## Deliverables and constraints

- GitHub repository: prototype, tests, design document, README.
- At least one code function that can be run and tested.
- README: assumptions, setup, execution, known limitations.
- Respect the time budget. Unfinished parts are fine if what comes next, and why, is explained.
- Evaluation may use a separate held-out dataset.
- Out of scope: production deployment, UI, platform integration, distributed infrastructure, complete image matching.

## Questions for every decision

- Does it weaken the precision of connections?
- Does it hold at snapshot volumes, on both the private and the public side?
- Does it keep tenants isolated?
- Does it survive failure: a crash mid-run, or bad data?
- Does it handle missing, inferred, conflicting and seller-specific identifiers?
- Can it run on a held-out dataset?
- Does it fit the time budget, or is it documented as designed only?
