# MPP database foundation

Laravel 10 module; no changes to Profile Completion routes or tables.
Run migrations on a disposable development database first: `php artisan migrate --pretend`, then `php artisan migrate`. Do not use migrate:fresh on existing data.

Design: one assignment per batch/division; a HOD can own several divisions. HO and STORE share position schema. UUID identifies position across snapshot and working data. December and other months are nullable booleans; null is not counted as Y. VACANT has nullable NIP. Audit records reference UUID instead of a working position foreign key so hard deletion will not delete audit history.

This commit only creates schema and models. Import, publish (atomic baseline creation), authorization policies, transactional audit + delete, submission locking and immutability enforcement must be implemented before exposing MPP routes. The forHod scope only filters data and is not a full authorization layer. Cross-batch relationship consistency must be validated in services. Restrict deletes protect referenced history. No roles are automatically granted.
