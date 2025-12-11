# wapanelpro Admin Auth Fix

## What was the issue?

1. **Admin pages accessible without proper role validation**  
   Most backend/admin pages (like `dashboard.php`, `campaign.php`, `report.php`, etc.) only checked for a loose `$_SESSION['admin_logged_in']` flag, or redirected to `dashboard.php` instead of the login page. In some flows, this allowed navigation and redirection loops that did not reliably enforce that the current user is an authenticated admin.

2. **No centralized access control**  
   Each protected page implemented its own `session_start()` and manual checks. This was easy to get wrong or forget, and it did not consistently verify the actual user role (admin vs other roles).

3. **Inconsistent redirects and paths**  
   - Some files redirected unauthenticated users to `/dashboard.php` instead of the login page.  
   - `dashboard.php` redirected to a non‑existent `admin_login.html`.  
   - `logout.php` redirected to `/admin_login.php` with a leading slash, which can be incorrect when the app is deployed in a subfolder.

4. **Root URL behavior depended only on a legacy flag**  
   `index.php` only looked at `$_SESSION['admin_logged_in']`, not at the actual role (`user_role`). That meant any session that happened to set `admin_logged_in` could be treated as a full admin and land on `dashboard.php`.

## What changes were made to fix it?

1. **Added a centralized admin auth guard: `auth_check.php`**

   New file: `auth_check.php`

   - Starts the session if needed.
   - Checks that:
     - `$_SESSION['user_logged_in']` is set, and
     - `$_SESSION['user_role'] === 4` (admin role).
   - If the check fails, it redirects to `admin_login.php` and exits.
   - For backward compatibility, it also ensures `$_SESSION['admin_logged_in']` is populated when an admin is valid, so any older code that still reads `admin_logged_in` continues to work.

2. **Wired `auth_check.php` into all admin‑only pages**

   At the top of the following files, the old `session_start()` / `if (!isset($_SESSION['admin_logged_in']))` blocks were removed and replaced with a single include:

   - `dashboard.php`
   - `campaign.php`
   - `report.php`
   - `run_campaign.php`
   - `process_campaign.php`
   - `campaign_done.php`
   - `user_list.php`
   - `admin_credit.php`
   - `credit_manage.php`
   - `credit_history.php`

   Each of these pages now begins with:

   ```php
   <?php
   require_once __DIR__ . '/auth_check.php';
   ```

   This guarantees that only a properly logged‑in admin (role 4) can access any of these URLs directly.

3. **Fixed the root routing in `index.php`**

   - `index.php` now checks the actual role instead of only `admin_logged_in`:
     - If `user_logged_in` is set **and** `user_role === 4`, the user is sent to `dashboard.php`.
     - Otherwise, the user is always redirected to `admin_login.php`.

   This prevents non‑admin sessions (other user types) or unauthenticated visitors from landing on the admin dashboard when visiting the root.

4. **Corrected logout redirection in `logout.php`**

   - The logout script still fully clears and destroys the session.  
   - The redirect target was changed from `"/admin_login.php"` (absolute path from the domain root) to `"admin_login.php"` (relative to the current folder), so it works correctly even when the panel is installed in a subdirectory.

5. **Cleaned up inconsistent redirect in `dashboard.php`**

   - The old redirect to `admin_login.html` (which does not exist) was removed.  
   - `dashboard.php` now relies entirely on `auth_check.php` for access control and never tries to send users to a non‑existent login page.

6. **Tightened session flags in `admin_login.php`**

   - `admin_login.php` still sets common session keys for all roles: `user_logged_in`, `user_id`, `user_parent_id`, and `user_role`.
   - The legacy flags `admin_logged_in` and `admin_username` are now set **only** when `user_role === 4` (real admin).
   - This prevents non‑admin users from ever getting an `admin_logged_in` flag in their session, which could be misused by older code paths.

7. **Role‑based routing at the root `index.php`**

   - `index.php` is now a generic router that sends any already logged‑in user to the correct dashboard based on `user_role`:
     - `4` → `dashboard.php` (Admin panel)
     - `1` → `reseller_panel/reseller_dashboard.php` (Reseller)
     - `2` or `3` → `miniadmin_panel/miniadmin_run_campaign.php` (Miniadmin)
     - anything else (typically `0`) → `user_client/Dashboard.php` (End user)
   - If no one is logged in, it still sends visitors to `admin_login.php`.
   - This fixes the issue where a normal user visiting the homepage could be incorrectly routed toward the admin area; now everyone goes to **their own** dashboard.

## Result

- All admin URLs under this panel (dashboard, campaign, report, credit pages, etc.) are now protected by a **single, consistent** authentication and role check.
- Visiting `wapanelpro` (the root) without a valid admin session always leads to `admin_login.php`, never directly to the dashboard.
- After logout, the session is destroyed and the user is returned to the admin login screen; direct access to any admin page again will trigger the centralized `auth_check.php` guard.
