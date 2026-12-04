-- Incremental MySQL update for an existing WIMS database.
-- Apply this OR the 2026_09_15_000001_add_gcash_payment_review migration, not both.
ALTER TABLE tbl_monthly_fee
    ADD COLUMN gcash_reference VARCHAR(64) NULL,
    ADD COLUMN payment_submitted_at TIMESTAMP NULL,
    ADD COLUMN payment_approved_by BIGINT UNSIGNED NULL,
    ADD COLUMN payment_approved_at TIMESTAMP NULL,
    ADD UNIQUE KEY tbl_monthly_fee_gcash_reference_unique (gcash_reference);

-- Relationships: tbl_monthly_fee.user_id -> users.id (homeowner, existing FK).
-- tbl_monthly_fee.payment_approved_by -> users.id (President audit ID; logical link).
-- Submission retains unpaid/overdue status. President approval sets paid and paid_at.
