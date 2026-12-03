# Automated verification

Start MySQL, then run from the project folder:

```powershell
& C:\xampp\php\php.exe tests/run_all.php
```

The suite requires PHP 8 with `curl` and `pdo_mysql`, Node.js on PATH, and a MySQL account with database creation/deletion permissions. Use `GF_DB_HOST`, `GF_DB_PORT`, `GF_DB_USER`, and `GF_DB_PASS` environment variables for a different server. It always chooses a random `grocery_finder_test_...` database; `GF_DB_NAME` is ignored. Production data is never imported, modified, or removed.

The runner imports a fresh schema, checks all PHP and application JavaScript syntax, executes the existing helper suite, and starts a temporary PHP HTTP server. It verifies public routes and filters, role protection, valid/invalid cart operations, real checkout and rollback, receipts, admin CRUD, employee audit records, inactive categories, and disabled staff sessions. It returns a nonzero exit code on failure and removes its database, server, and session files in `finally` cleanup. Results and diagnostic logs are written to `latest-results.txt`, `latest-server.log`, and `latest-legacy.txt` in this directory. Abruptly killing the process can prevent cleanup; any leftover database uses the explicitly printed random test name.

`run_tests.php` performs database writes and deliberately refuses production database names. Run it through `run_all.php`.
