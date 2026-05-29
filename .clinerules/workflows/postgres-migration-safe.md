# PostgreSQL Migration Safe

## Step 1: Read the schema context
Inspect the related migration, model, and query code.

## Step 2: Assess risk
Identify destructive or irreversible operations.

## Step 3: Prefer safe PostgreSQL syntax
Use schema-qualified names where appropriate and keep syntax PostgreSQL-correct.

## Step 4: Produce the final migration or SQL
Return the final SQL or migration code with warnings if needed.