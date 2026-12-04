# Database setup

Use `database.sql` for a new deployment.

The project previously contained several overlapping migration files with different
order-status enums, payment columns, message columns, and even a typo in the old
password-reset database name. Those files are intentionally deprecated so the
application has one authoritative schema.

If you already have production data from an older version, **do not run
`database.sql` blindly**. Back up the database first and migrate the existing
schema carefully to the structure documented in `database.sql`.
