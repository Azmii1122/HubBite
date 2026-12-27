---
name: dbml-diagrams
description: "Generate, update, and maintain DBML (Database Markup Language) ERD schemas for dbdiagram.io from Laravel migrations, Eloquent models, and live database schemas. Use whenever the user asks to create or update an ERD, database diagram, `schema.dbml`, dbdiagram.io export, or after adding/modifying migrations."
license: MIT
metadata:
  author: hubbite
---

# DBML Diagrams (dbdiagram.io)

Maintain `database/schema.dbml` as the single source of truth for HubBite's Entity-Relationship Diagram (ERD) on [dbdiagram.io](https://dbdiagram.io).

## When to Use

- Generating or refreshing `database/schema.dbml` after creating or modifying migrations or Eloquent models.
- Designing new database tables in DBML before writing Laravel migrations.
- Exporting or syncing the ERD to dbdiagram.io via web import or the `dbdiagram` CLI.

## Workflow

### 1. Gather Schema Sources

Always cross-check all available sources so no column, constraint, or logical relation is missed:

1. **Live database (if migrated):** Call the Laravel Boost `database-schema` MCP tool with `include_column_details: true`.
2. **Migrations (authoritative for structure):** Read all files in `database/migrations/` in chronological order. If the live database is empty or unmigrated, migrations are the primary source.
3. **Eloquent models (authoritative for domain semantics):** Read `app/Models/*.php` to capture:
   - Custom primary keys (e.g. `users.user_id`) and disabled timestamps (`$timestamps = false`).
   - Compatibility alias models (e.g. `Merchant` -> `stores`, `Product` -> `menus`).
   - Allowed enum/status values defined as constants or comments.
   - Eloquent relationships (`HasOne`, `HasMany`, `BelongsTo`, `BelongsToMany`) and soft deletes (`SoftDeletes`).

### 2. Scope Rules

- **Include:** All domain tables (`users`, `stores`, `categories`, `menus`, `store_visits`, `cart_items`, `orders`, `order_items`, `payments`, and any future domain tables).
- **Exclude by default:** Laravel infrastructure/framework tables (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `personal_access_tokens`), unless the user explicitly asks for a full-infrastructure diagram.

### 3. DBML Authoring Conventions

- **Project header:** Always include a `Project` block with `database_type: 'MySQL'` and a concise `Note`.
- **Type mapping (Laravel Blueprint -> DBML):**
  - `$table->id()` -> `bigint [pk, increment]`
  - `$table->foreignId('x')` -> `bigint` (`[not null]` unless `->nullable()`)
  - `$table->string('x')` -> `varchar(255)` (or `varchar(N)` when length is specified)
  - `$table->text('x')` -> `text`
  - `$table->integer('x')` -> `int`
  - `$table->boolean('x')` -> `boolean`
  - `$table->decimal('x', p, s)` -> `decimal(p,s)`
  - `$table->timestamp('x')` / `$table->timestamps()` / `$table->softDeletes()` -> `timestamp`
- **Constraints & defaults:**
  - Include `pk`, `increment`, `unique`, `not null`, `default: ...`, and `note: '...'` inside column brackets `[...]`.
  - Quote string defaults with single quotes (`default: 'open'`), keep booleans/numbers unquoted (`default: false`, `default: 0`).
  - Document allowed status/role values in `note:` (or use DBML `Enum` blocks if the project adopts native DB enums).
- **Indexes:** Add an `indexes { ... }` block whenever a migration defines composite or explicit secondary indexes (e.g. `(store_id, order_status)`).
- **Relationships (`Ref:`):**
  - Place standalone `Ref:` statements in a dedicated section at the bottom of `database/schema.dbml` for readability.
  - Specify referential actions matching migrations: `[delete: cascade]` or `[delete: set null]`.
  - Use `>` (many-to-one) when the child foreign key is not `unique`, and `-` (one-to-one) only when the child foreign key has a `unique` constraint.
- **Visual grouping (`TableGroup`):**
  - Group tables by domain using `TableGroup` with distinct hex `color` headers:
    - `auth_users` (`#2563EB`)
    - `merchant_catalog` (`#059669`)
    - `orders_checkout` (`#D97706`)
  - Add new `TableGroup` blocks as new modules are introduced.

### 4. Validate & Sync

- Double-check that every `Ref:` references exact table and column names (especially `users.user_id`).
- Ensure every table in a `TableGroup` is defined in the file.
- If the user has `dbdiagram` CLI configured (`dbdiagram.json` exists), remind them to run `dbdiagram push` (or run it if asked).
