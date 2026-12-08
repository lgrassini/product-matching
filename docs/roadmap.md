# Roadmap

How the prototype is built. Each module is one branch and one pull request, built test by test (red, green, refactor). Modules go from the inside out: the domain first, the adapters last. Component numbers refer to the [design](design.md).

Modules not done when the time budget ends are what we would implement next.

- [x] **0. Setup**: Composer, PHPUnit, PHPStan at max level, Deptrac with the layer rules, and GitHub Actions running all three. A small fixture of real rows from the sample files.
- [x] **1. Product model** (component 2, domain part): product identity, GTIN with its trust level, brand, title tokens, variant and category tags. Value objects throw on invalid input.
- [x] **2. Pairwise comparison** (component 5): one comparator per evidence kind (GTIN, brand, title, variant, category), the private and public product types, and the pair evidence collection. The product types are created here because the pair evidence is the first code that compares a private product with a public one. A variant or brand that cannot be compared is unknown, never a conflict.
- [x] **3. Confidence policy** (component 6): the scorer, the ordered rules, the ambiguity guard, the connections and suggestions collections, and the matching outcome. The equivalent offers specification was designed only here, and is built in module 7.
- [x] **4. Indexing and candidate generation** (components 3 and 4): the product index port, the in-memory index, passes A and B, the K limit and the candidates collection. A test proves the candidate set stays bounded. The split of the index port into writing and lookup sides, and re-indexing changed products, are designed only. The frequent-token cutoff was designed only here, and is built in module 7.
- [x] **5. Match a private product** (application): the use case with in-memory adapters. It takes the private product and the rival store IDs, and reports "no candidates" apart from "all non-matches". The ports for existing connections, the private catalogue, rival stores and the clock are designed only: the input files hold no connections, and the command line passes the product and the stores. Module 8 builds the rival stores and clock ports.
- [x] **6. Ingestion and standardisation adapters** (components 1 and 2): the CSV reader, the `Attributes` parser, the key mapping, the translator, set-aside rows, the candidate eligibility rule the loader asks (active products only), and the alias table for variants and brands, read from configuration.
- [x] **7. Candidate quality** (components 4 and 6): the frequent-token cutoff, from the token counts the index keeps, and the equivalent offers specification in the ambiguity guard, so marketplace sellers of one product all become connections.
- [ ] **8. Complete matches** (components 6 and 7): each connection and suggestion carries both identities, the method, the reason, the source (pass and GTIN key), a timestamp from a clock port, and the public data a reviewer needs. Rival stores come per private store through a port, so each customer keeps its own.
- [ ] **9. Command line**: `bin/match` on the private and public files given as arguments, streaming the public file once. Inactive private products are not matched. The rival stores of each private store come from a configuration file, defaulting to every public store in the input. An acceptance test on the fixture, then a run on the sample with measurements (time, memory, candidates per product).
- [ ] **10. Documentation**: README (setup, execution, known limitations, what comes next) and a shorter design document.
- [ ] **11. Private product's matches** (component 7, if time allows): the aggregate that records a matching outcome and carries out accept, reject and expire, with their rules.

Designed only, not on this roadmap: persistence of the match registry, match review, quality monitoring and incremental re-matching. See the design for why.
