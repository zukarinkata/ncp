# NCP Rebuild

The application remains compatible with existing pages and AJAX action names.

## Deployment

1. Back up the application directory and existing database, if any.
2. Open `install.php` once and enter the database credentials. It creates the database, tables, indexes, and the initial `ncp` administrator without requiring `database.sql`. For a local MariaDB socket installation, leave the socket field blank for automatic detection or provide its path.
3. For an older installation, use `migrations/001_rebuild_schema.sql` instead of a fresh install.
4. Set `NCP_LICENSE_SECRET` in the server environment before production deployment. The legacy default remains only for compatibility.
5. Generate licenses from the command line only: `php gl.php 2030-01-01`.

## Rebuilt Guarantees

- Existing visitor, phone directory, carwash, Excel, dashboard, and plate-history actions still route through `index.php`.
- Authenticated requests receive a 14-hour sliding session timeout.
- State-changing form and AJAX requests require a CSRF token.
- Visitor card assignment remains exclusive while the visitor is active.
- Carwash columns are now part of the official schema instead of being implicit runtime requirements.
