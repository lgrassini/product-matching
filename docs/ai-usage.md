# AI usage

How I used AI (Claude Code) in this project. I reviewed and edited everything it produced.

## Log

- Profiling the sample data: attribute keys, missing or invalid GTINs, SubCode usage.
- Drafting the workflow components, based on documented record-linkage pipelines.
- Drawing a first flow diagram, used as a starting point for my own.
- Drafting `CLAUDE.md`: working rules for the AI agent (TDD, DDD, architecture, documentation style).
- Generating the initial glossary based on the requirements.
- Drafting the data quality and sanitization document.
- Drafting the matching strategy and suggesting references.
- Drafting the design document: architecture, domain model, data model, trade-offs, scaling.
- Drafting the decision log.
- Reviewing the documents for design issues and inconsistencies, and applying corrections based on my personal review guidelines.
- Generating the test fixtures: finding real rows for each edge case in the sample data files and extracting them unchanged.
- Profiling GTIN and brand edge cases in the sample data (malformed values, placeholders, restricted circulation numbers, brand spellings, sub-brands) to choose the test cases.
- Guarding each step with project skills, a hook and automated checks, so the AI follows the same review rules every time:
  - a TDD skill: one test at a time (red, green, refactor), real sample values, a test must be seen failing for the right reason, and the three checks run on every green step;
  - a module review skill: before each pull request, the module's whole diff is checked against my review points (value objects throw, first-class collections own the rules, domain exceptions for broken rules, invariants, SOLID, patterns only where they fit, complexity and concurrency, staying narrow), plus docs against code, glossary terms and code style;
  - a hook that, whenever a decision is recorded, makes the AI check it against the requirements (precision, scale, tenant isolation, failure, identifiers) and report any weakening before I accept it;
  - PHPUnit, PHPStan at max level and Deptrac for the layer rules, run locally at each step and in CI.

## Where I overruled the AI

- The AI proposed hard-coding the spellings of one size ("One Size", "Unique", "Taille unique") in the `Variant` value object. I rejected it: it ties the domain to French and English, and every new language would mean editing domain code. Words now go through an alias table in the Anti-Corruption Layer, and a full Vocabulary component is designed for production ([D-015](decisions.md)).
- The AI wrote the `Variant` normalisation as four regular expressions in a row inside the constructor, and judged extracting them a nice-to-have. I asked for each step to become a named private method, so the constructor reads as the rule itself (lower-case, decimal comma, fractions, ranges, separators) and each step can be reviewed on its own.
