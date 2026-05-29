# Laravel Architecture Rules

Follow Laravel best practices while respecting the existing project architecture.

## Preserve architecture

- Preserve Service / Repository / Input / Request patterns.
- Avoid moving validation into Controllers if Requests or Converter classes are already used.
- Keep tenant-aware logic isolated and safe.
- Avoid broad refactors unless necessary.
- Preserve existing behavior unless the request explicitly changes behavior.

## Blade + Alpine.js

- Avoid invalid expressions that can evaluate to undefined.
- Keep x-data, x-show, x-if, x-model, x-bind, and x-on syntactically correct.
- Do not mix Blade interpolation into JavaScript in unsafe ways.
- Prefer JSON-safe data passing where needed.
- Preserve modal toggles, array bindings, and multi-select behavior.

## PostgreSQL

- Generate valid PostgreSQL syntax, not MySQL syntax.
- Use schema-qualified names when appropriate.
- Be careful with foreign keys, sequences, ON CONFLICT, transactions, and constraints.
- Prefer reversible migration-safe approaches when possible.

## Docker / Linux shell commands

- Provide commands exactly as runnable.
- Avoid placeholder-only commands when a concrete command is possible.
- Respect Alpine vs Debian vs Amazon Linux differences.
- Distinguish host commands from commands run inside a container.