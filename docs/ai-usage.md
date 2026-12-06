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
