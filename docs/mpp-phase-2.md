# MPP application foundation

Deploy migrations before the new login flow. No role is automatically granted. Existing admin/od and employee accounts retain their usual login redirects unless an MPP role is explicitly assigned. Existing employee active-status validation remains unchanged. MPP uses the existing office.network middleware; ensure OFFICE_ALLOWED_IPS configuration is appropriate.

To grant a role in local development using php artisan tinker:
```php
$user = \App\Models\User::where('employee_id', 'YOUR_NIP')->firstOrFail();
\App\Models\Mpp\UserRole::firstOrCreate(['user_id' => $user->id, 'role' => 'hrod']);
```
Use 'hod' for a HOD. Only trusted operators should grant these roles. HOD access additionally requires a batch-specific division assignment; no assignment UI yet.

Routes: / (portal for dual-access accounts), /mpp, /mpp/batches, /mpp/batches/create, /mpp/batches/{batch}, /mpp/hod. Batch creation creates HROD_PREPARATION and does not publish. Multiple batches for a year are supported. Date fields are descriptive only at this stage.

Run feature tests only against a dedicated disposable test database (RefreshDatabase). The existing phpunit.xml does not force a test DB. Configure DB_CONNECTION and DB_DATABASE in .env.testing before running php artisan test --filter=FoundationTest; never use production data. Existing migrations may require MySQL.

Still pending: Excel import, assignment UI, publish transaction, baseline immutability, actual HOD editing, audit and submission. C&B/Finance roles do not grant access yet.
