# Data quality and sanitization

Public products are observed data, not trusted data. Matching is only as reliable as its inputs, so every product is sanitized before it reaches the [matching strategy](matching-strategy.md).

In DDD terms, sanitization is an **Anti-Corruption Layer** [3]. It translates raw crawler and import records into the Matching model's own language (validated identifiers with provenance, normalised brand, title and variant). Source quirks never leak into the matching rules, and adding a new source only means adding a new translation.

## Risks

These come from the requirements and from inspecting the sample data:

- **Missing identifiers**: about 86% of public products have no usable GTIN.
- **Invalid identifiers**: `EAN_INVALID` appears in about 55% of public products.
- **Inferred or source-derived identifiers**: `EAN_DEDUCTED` (about 13%), `GOOGLE_EAN` and `SEARCH_BOX_EAN` may be wrong.
- **EANs made from a REF**: some private products carry `EAN_FROM_REF`, and their EAN is the REF's digits padded with zeros (e.g. `00000025061000` from REF `25061000FY`). It is not a real barcode, but it can pass the check digit by chance.
- **Placeholder GTINs**: 51 public products carry `00000000000000` under the explicit `EAN` key, and some values have only a few significant digits (e.g. `0000000805759`). They pass the check digit.
- **Restricted circulation numbers**: GS1 reserves some ranges for internal codes, e.g. in-store labels (EAN-13 starting with 2). They are valid, but not globally unique: two stores can give the same number to different products. The sample has 115 private and about 1,970 public explicit EANs in these ranges.
- **Scraped junk**: many public `MPN` values are HTML fragments, not part numbers.
- **Seller-specific identifiers**: `Code` and `REF` are meaningful only within their store, brand or seller.
- **Non-identity attributes**: `#crawl_date#`, `#score#`, price and stock must never count as identity evidence.
- **Inconsistent text**: brand casing differs ("HARBINGER", "Patagonia").
- **Broken character encoding**: some public text was saved with the wrong encoding, and an accented letter became `?` (`randonn?e`, `v?tements` in store 28349). The letter is lost, so the word never equals its correct spelling, which costs recall on title and category overlap, never precision. The right fix is a model that infers the lost letter from the words seen correctly elsewhere; it is designed only, not built, because of the time budget.
- **Sub-brands**: public products often carry a sub-brand of a private brand, e.g. `adidas performance` or `Hoka` for `Hoka One One` (about 90,000 public products in the sample). Different companies can share a first word (`Brooks` and `Brooks Brothers`), so normalising cannot merge them. The brand comparison treats a sub-brand as unknown, never as a conflict (see the matching strategy).
- **Size systems**: about 7,500 public products give the size in another system, mostly US (`8,5 US`, or `30 US` for a trouser waist) and a few UK, while private sizes are EU. The two sizes are never converted, so the variant is unknown, never a conflict: this costs recall on variants, never precision. A configurable equivalence table is a future improvement (see the design).
- **Variant mismatch**: private products carry the variant in SubTitle with an empty SubCode, while public products use SubCode.
- **Repeated or overlapping keys**: the same concept can appear under several attribute keys.
- **Stale products**: inactive public products (`Active` ≤ 0) can still be in the data.
- **Packed photo field**: `PhotoURL` joins the photo's hash, URL, width, height and size with `=>`. The review snapshot keeps only the URL, and nothing if the field has another shape. The title, URL, price and currency are kept as written for the reviewer; matching never reads them.

## Sanitization

Raw product data is inconsistent across stores: the same brand is spelled differently, and identifiers can be invalid or inferred. Each product is first turned into clean, comparable features that keep track of where each value came from. The raw value is always kept.

- **Streaming**: rows are read from the data source one at a time and never loaded whole (the sample public file alone is about 3.3 GB).
- **Attribute classification**: each attribute key is classified as an identifier, descriptive or ignored. Unknown keys are ignored by default. The key-to-role mapping is configuration, so a new source key needs no code change.
- **GTIN**: the barcode number. EAN-8, UPC-12, EAN-13 and GTIN-14 are all GTIN formats, issued by GS1, the standards body behind barcodes. Each value is validated with the GS1 check digit [1] and left-padded to 14 digits, so all formats compare equal. A value is also invalid when it is not digits only, has more than 14 digits, or has fewer than 8 significant digits (leading zeros do not count), which rejects placeholders such as all zeros. A restricted circulation number is valid, but never counts as GTIN evidence (D-014). The GTIN value object throws on an invalid value. The Anti-Corruption Layer catches that and keeps the value only as diagnostic data. Nothing returns `null`.
- **GTIN trust level**, by provenance. Identifiers found on the web are useful but noisy [2]. The key-to-trust mapping is configuration too.
  - explicit: `EAN`, `UPC` (an alias of EAN)
  - source-derived: `EAN_`, `GOOGLE_EAN`, `SEARCH_BOX_EAN`
  - inferred: `EAN_DEDUCTED`
  - derived from REF: any EAN of a product that also carries `EAN_FROM_REF`. The lowest level: it never creates a connection.
  - `EAN_INVALID` is never used.
  - `EAN-FROM-HTML` is ignored until it can be decoded (designed only).
- **Brand**: lower-cased, with accents, spaces and punctuation removed, and "&" or the word "and" dropped, so `Levi's`, `On-Running` and `Only & Sons` equal their other spellings (`levis`, `ON RUNNING`, `Only and Sons`). A brand with no letters or digits (e.g. `-`) is invalid, and the product has no brand.
- **Title**: the distinct words of Title, lower-cased and without accents, split on anything that is not a letter or digit. A size such as `700X32C` stays one word. There is no stop-word list: very frequent words are skipped when looking for candidates (the frequent-token cutoff).
- **Category tags**: the distinct normalised words of every tag in `CategoryTags`, not whole tags, because stores label the same category differently (`pneus et roues` and `pneus, roues, chambres à air` share `pneus` and `roues`). Splitting on any character that is not a letter or digit means no source delimiter is hard-coded.
- **Variant**: normalised SubTitle (e.g. size). Private products carry the variant there; public products also have a SubCode. It is lower-cased, a decimal comma becomes a point (`42,5` and `42.5`), a fraction joins its whole size (`40 2/3`, `40.2/3` and `402/3`), and other separators are dropped (`T U`, `T.U` and `TU`). Unlike the brand, separators between digits keep their meaning, so `4.5` never equals `45` and the range `4 - 6` never equals `46`. A slash between letter sizes is kept too, so the range `XS/S` stays a range instead of becoming the word `xss`. Two letter sizes joined by a dash are the same range (`M-L` becomes `m/l`). A SubTitle with no letters or digits (`-`, `| | |`) is rejected as a variant: the product has no variant, which is unknown evidence. Words, such as the many spellings of one size, are translated by the alias table, not by the domain (D-015).
- **Active status**: carried into the domain as active (`Active` above 0) or inactive. Excluding inactive products is a matching rule, not a sanitization one: the candidate eligibility rule in the domain, which the reader asks.
- **Set-aside rows**: a row is set aside only when it cannot become a product: its identity is missing or invalid, or the row cannot be read (wrong number of fields, unreadable encoding). Bad content does not set a row aside: an invalid GTIN, a malformed attribute or a missing brand is dropped, and the product continues without it. Set-aside rows are counted by reason. A file without a column the translator reads is not set aside row by row: the whole file is wrong, so the run stops with an error instead of producing wrong products. In production they are also kept with their reason, so they can be inspected and replayed once the cause is fixed (designed only).

## Vocabulary (designed only)

In production, the alias table of the prototype (`config/ingestion.php`) becomes the Vocabulary component.

- **Languages:** every alias belongs to a language, because the same letters mean different things. Spanish and Portuguese write letter sizes as `P` (pequeño), `M`, `G` (grande) and `GG` or `XG`, aliases of `S`, `M`, `L` and `XL`; but `P` can mean "petite" in English, and `G` means nothing in French. The translator picks the language from the store (its `CountryCode`, or the language detected in its titles) and applies only that language's aliases, plus the ones that hold in every language. A spelling with no alias in its language stays unknown, never a conflict.
- **Title words across languages:** product-type and material words ("chaqueta", "veste" and "Jacke" mean jacket; "cuero" and "cuir" mean leather) are mapped to one canonical word before titles are compared, so "Chaqueta de Cuero" and "Leather Jacket" share words. Only this bounded set: a table of every title word would be too large to review, and ambiguous words ("basket" is a sneaker in French) would create false title agreements. Everything a table cannot cover is left to a multilingual title comparator (embeddings), added later as one more comparator ([D-017](decisions.md)).
- **Scope:** a global table for public data, shared by every customer, with one section per language, and overrides per customer for private catalogues.
- **Versioned:** the vocabulary version is part of the policy version, so an old decision stays explainable.
- **Filled automatically:** two stores that list the same explicit GTIN with different spellings propose an alias. The same pairs with titles in two languages propose translations of title words: over many pairs, "chaqueta" keeps lining up with "jacket". An LLM can also normalise each distinct spelling once, offline (the sample has about 72,000 distinct public SubTitles for 1.7 million rows). Match review approves the proposals.
- **Monitored:** quality monitoring tracks the share of unknown variants and brands, and of cross-language pairs left as suggestions, per store and language, which shows where aliases are missing.

## Scope for the time budget

Implemented:

- GTIN validation and trust levels
- brand, title, category tag and variant normalisation
- ignoring non-identity attributes

Designed only:

- repairing broken encoding (for now it only lowers title similarity)
- detecting junk identifiers (e.g. an MPN that looks like HTML or a URL)
- data-quality metrics per store (share of invalid GTINs, junk MPNs, missing brands), used to flag unreliable sources

## References

1. GS1 General Specifications, check digit calculation. GS1 is the global standards body that issues barcodes (GTIN/EAN/UPC).
2. Primpeli, Peeters & Bizer, *The WDC Training Dataset and Gold Standard for Large-Scale Product Matching*, WWW 2019. Shows that product identifiers on the web are useful for matching but noisy.
3. Evans, *Domain-Driven Design*, Addison-Wesley, 2003. Defines the Anti-Corruption Layer pattern.
