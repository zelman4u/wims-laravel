# Email notifications

WIMS queues a separate email to the users-table address of each complaint requester, each Job Order technician and linked complaint requester, and each billed homeowner. No broadcast to unrelated users is performed. Identical addresses within an event are deduplicated; empty or invalid addresses are skipped.

Saving a new record and changing its status trigger notifications. Re-saving the same status does not. Job Order creation/completion also notifies the requester about the linked Maintenance Complaint status change. President bulk billing sends one notification per new bill; existing bills are skipped.

Messages use a green WIMS header and document details based on the supplied visual reference. Each queued message captures the event status, previous status, actor and timestamp so subsequent changes do not rewrite an earlier notification.

## Delivery setup

Inventory also emails active users with the `inventory` role when an active item's stock drops strictly below Minimum (`reorder_level`). The message includes SKU, item, current stock, minimum, unit, location, actor, and time. It sends once per crossing; further reductions and partial replenishment below Minimum do not resend. Replenishing to Minimum or above allows a later drop to notify again. Creating a new item with zero stock and a positive Minimum also alerts personnel. Existing low-stock items are not retroactively emailed. These alerts use the same after-commit queue and recipient email validation/deduplication as other notifications.

Configure the deployment environment with `MAIL_MAILER=smtp`, the provider's `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and a verified `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME`. Do not commit credentials. The default `log` mailer only writes messages to logs and does not deliver email.

Use `QUEUE_CONNECTION=database`, run `php artisan migrate` to ensure the standard jobs/failed_jobs tables exist, clear cached configuration with `php artisan config:clear`, and supervise `php artisan queue:work --tries=3`. Restart workers after deployment with `php artisan queue:restart`. Notifications dispatch after transaction commit and retry up to three times, with a 60-second backoff. Monitor `php artisan queue:failed`; retry resolved failures with `php artisan queue:retry <id>`. A sync queue runs delivery in the web request and is unsuitable for production bulk billing.

Verify delivery with a controlled record using a test account email before rollout. Automated tests use fake mail; they do not prove SMTP delivery. Queue submission failures after commit can surface an error even though the business record was saved; investigate the queue before repeating the save. Delivery retries provide at-least-once delivery, so rare duplicates remain possible after an ambiguous SMTP response.
