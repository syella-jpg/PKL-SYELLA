-- Run once for an existing Pharma account; no report data is changed.
UPDATE portal_users
SET permissions = JSON_ARRAY_APPEND(permissions, '$', 'action:download'),
    revision = revision + 1
WHERE username = 'pharma'
  AND deleted_at IS NULL
  AND JSON_CONTAINS(permissions, JSON_QUOTE('action:download')) = 0;
