# CLAUDE.md

Design a reliable product-matching workflow (private catalogue → public rival stores) and build one focused, tested code path.

## Context

- Requirements checklist (validate every decision against it): `docs/requirements-checklist.md`
- Validate design decisions with my personal `design-review` skill. It, and the `tdd-step` and `module-review` skills named below, are local skills kept out of the repository.
- Design (entry point): `docs/design.md`
- Domain model and match lifecycle: `docs/domain-model.md`
- Glossary (ubiquitous language): `docs/glossary.md`
- Data quality and sanitization: `docs/data-quality.md`
- Matching strategy: `docs/matching-strategy.md`
- Decisions (with discarded alternatives): `docs/decisions.md`
- Roadmap (modules, one pull request each): `docs/roadmap.md`
- AI usage log: `docs/ai-usage.md`
- Configuration: `config/matching.php` (thresholds, limits, rival stores) and `config/ingestion.php` (attribute keys, aliases)
- Test fixtures: `tests/Fixtures/` (real rows from the sample, each for a case)
- Sample data: `data/` (public CSV is ~3.3 GB — never load it whole; stream or sample)

## How we work

- Do nothing unless explicitly asked. Keep answers short.
- Stay narrow: one useful code path, run and tested end to end, beats broad but unfinished coverage (the requirements' words). Build only what the current roadmap module needs; anything else is designed only. Narrow must not mean unscalable: keep the scale seams (ports, streaming, one private product per run), never compare every pair, and test that candidate sets stay bounded.
- Follow `docs/roadmap.md`. Each module is one branch and one pull request. Work on the module's branch, never on the default branch.
- Strict TDD, one test at a time, one commit per step:
  1. red — one failing test
  2. green — minimal code to pass
  3. refactor — only if needed
  The `tdd-step` skill runs each step.
- The user makes every commit, pushes, and opens every pull request. Never commit, push or open a pull request. At each step, stop and give the commit message; before each pull request, give its title and description.
- When a step changes a rule, update the affected docs in the same commit, so docs never contradict the code.
- Before proposing a pull request, run the `module-review` skill on the module's whole diff and report the findings in the chat. It applies the personal `design-review` skill (value objects, first-class collections, domain exceptions, invariants, SOLID, patterns, complexity and concurrency), then checks that the module stays narrow (every class and test serves the module's code path; nothing speculative, no unused abstraction), the docs match the code, and no private words appear.
- When a module is merged, the next module's branch first ticks it in `docs/roadmap.md`.
- Record every significant decision in `docs/decisions.md`, with the alternatives discarded.
- Before proposing or recording a decision, answer the questions in `docs/requirements-checklist.md`. If it weakens any checklist item, report that in the chat, naming the item, so we rework the decision before recording it. Never copy checklist items into other documents. The priorities of the requirements are reliability, scale (both private and public sides), multi-tenancy and precision, not just "it works".
- When the requirements is ambiguous, list it as an open question in the README instead of silently assuming.

## Tech stack

- PHP 8.4 or later (modern: enums, readonly, final classes).
- Tooling: PHPUnit, PHPStan at max level, Deptrac for layer rules, GitHub Actions CI running all three.

## Domain-Driven Design

We implement DDD: strict, but realistic within the time budget.

- Use the ubiquitous language from `docs/glossary.md` in code, tests and docs. Add any new term to the glossary first.
- The domain layer is pure PHP, with no framework or infrastructure dependencies.
- Use proper building blocks where they earn their place: value objects, entities, aggregates, domain services, policies, repositories as interfaces, domain exceptions.
- If a DDD element doesn't fit the time budget (other bounded contexts, persistence, domain events, review workflow…), don't build it. Record it in the design document as designed but not implemented, with the reason.

## Architecture

A clear architecture is an explicit evaluation criterion. Keep it visible and enforced.

- Hexagonal (ports and adapters) inside the Matching bounded context, with three layers:
  - `Domain`: model, policies, ports (interfaces), domain exceptions. Depends on nothing.
  - `Application`: use cases that orchestrate the domain through ports. Depends only on Domain.
  - `Infrastructure`: adapters (CSV readers, the translator, in-memory indexes, review snapshots, rival stores, configuration loaders, the system clock, the CLI). Depends on Application and Domain.
- The dependency rule points inwards only. Deptrac enforces it in CI.
- The Anti-Corruption Layer (raw CSV and `Attributes` parsing) is an infrastructure adapter. Domain rules such as GTIN validation and trust live in the domain.
- Every new class has an obvious home. If it doesn't, stop and discuss before writing it.
- Tests follow the layers: unit tests (domain), application tests (with in-memory adapters), integration tests (adapters), acceptance tests (the CLI).

## Design rules (checked by the `design-review` skill)

- Value objects validate themselves and throw. No `null` returns for invalid input (e.g. `Gtin` throws on a bad check digit).
- Use first-class collections that own their rules (existence, uniqueness, ranking, limits) instead of arrays inside aggregates.
- Breaking a business rule makes the operation fail with a domain exception. Events describe what happened, never a refusal.
- Decisions are not errors: a non-match, a demotion (ambiguity guard) or dropping suggestions beyond the limit are valid results. Only breaking an invariant throws.
- Aggregates orchestrate; first-class collections own the rules (e.g. `Suggestions` owns ranking and the limit).
- Aggregates protect their invariants on every path.
- SOLID, especially open/closed: adding a new identifier type or rule must not require editing existing code.
- Inject dependencies through interfaces; no `new` of collaborators inside the domain. Time comes from a clock port. Thresholds and limits are injected configuration, never constants.
- Business rules live in the domain, not in infrastructure (CLI, persistence).
- Use patterns where they fit naturally:
  - Strategy: candidate generators, evidence comparators
  - Chain of Responsibility: confidence policy rules
  - Policy: the ambiguity guard
  - Adapter: the Anti-Corruption Layer and indexes
  - Decorator: transactions, if persistence is added
- Review generated code critically: watch for algorithmic complexity (e.g. quadratic pair comparison) and concurrency, and add tests for those cases.

## Code style

- Every regular expression (`preg_match`, `preg_replace`, `preg_split`…) gets a comment right above it saying in plain words what it matches.

## Documentation style

- Markdown documents are short and human readable.
- No markdown tables. Use lists and short paragraphs.
