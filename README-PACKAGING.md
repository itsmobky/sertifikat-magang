# Deployment packaging notes

`database.sql` is the preserved business-data export from the source package. It contains the exported application tables and is not a replacement for Laravel runtime tables that were already marked as migrated.

The source migrations define these runtime tables omitted from the export: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs`. Restore their schemas by running the corresponding migrations against the target database (after reviewing migration state) before selecting database-backed sessions, cache, or queues.

The sanitized `.env.example` intentionally defaults to `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync`; do not switch those to database-backed drivers until the runtime schemas are restored. No credentials, tokens, environment values, QA screenshots, temporary files, or unreferenced signature fixtures are included.
