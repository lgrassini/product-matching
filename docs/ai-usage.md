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
- The spot check: drawing the random sample, building a sheet with both product photos side by side, and proposing a label for each pair, which I then checked.
- Profiling GTIN and brand edge cases in the sample data (malformed values, placeholders, restricted circulation numbers, brand spellings, sub-brands) to choose the test cases.
- Pushing the AI past its first, minimal test cases into deeper scenarios: as many corrupted EAN values as the sample data shows, more brand spellings before settling the brand rules, and accents on top of case in the brand comparison (`BOLLE` against `Bollé`, written with an accent by 386 public products). Each new case is first looked up in the sample data, so the tests use real values and say how often each case occurs.
- Asking the AI for clarification before accepting a choice: what a term means (the candidate limit K, the key mapping, an integration test) and which exact part of the requirements each decision answers (why category overlap is compared, why a brand or variant conflict wins over an explicit EAN, which requirement asks for the key mapping). A decision that could not be traced back to the requirements was challenged, and reworked or recorded as a trade-off.
- Guarding every step with my own skills, a hook and automated checks, so the AI follows the same rules every time instead of depending on the prompt. I keep improving the skills from real review feedback and from what goes wrong, and reuse them across projects:
  - `design-review`, a personal skill: the design lessons from past code reviews turned into checks (value objects throw, first-class collections own the rules, broken rules throw domain exceptions, aggregates protect invariants on every path, SOLID, patterns only where they fit, complexity and concurrency each covered by a test);
  - `tdd-step`, for this project: one test at a time (red, green, refactor), real sample values, a test must be seen failing for the right reason, and the three checks run on every green step. Some ideas come from the `test-driven-development` skill in obra/superpowers (MIT);
  - `module-review`, for this project: before each pull request it applies `design-review` to the module's whole diff, then checks that the module stays narrow, the docs match the code and the glossary has every new term;
  - a hook that, whenever a decision is recorded, makes the AI check it against the requirements (precision, scale, tenant isolation, failure, identifiers) and report any weakening before I accept it;
  - PHPUnit, PHPStan at max level and Deptrac for the layer rules, run locally at each step and in CI.

## Where I overruled the AI

- The AI proposed hard-coding the spellings of one size ("One Size", "Unique", "Taille unique") in the `Variant` value object. I rejected it: it ties the domain to French and English, and every new language would mean editing domain code. Words now go through an alias table in the Anti-Corruption Layer, and a full Vocabulary component is designed for production ([D-015](decisions.md)).
- The AI wrote the `Variant` normalisation as four regular expressions in a row inside the constructor, and judged extracting them a nice-to-have. I asked for each step to become a named private method, so the constructor reads as the rule itself (lower-case, decimal comma, fractions, ranges, separators) and each step can be reviewed on its own.
