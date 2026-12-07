# Separate MPP login

- Profile Completion: GET/POST /login, POST /logout (existing redirects restored).
- MPP: GET/POST /mpp/login, POST /mpp/logout.
- Unauthenticated MPP routes redirect to /mpp/login; Profile Completion routes redirect to /login.
- Both screens share the existing login Blade and LoginRequest, reCAPTCHA action login, throttling, active employee checks and web guard. There is no second password or separate session. Logout in either application logs out both.
- MPP login accepts HROD or HOD only. HROD takes priority if both roles exist. Other MPP roles are reserved for later phases. No automatic grants. Existing office.network is still enforced on protected MPP pages, not the login page.
- The optional portal at / remains for dual-access users, but login redirects directly to the respective application.
- Run AuthenticationTest only in a disposable dedicated testing database with RefreshDatabase. No migrations added.
