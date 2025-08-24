<?php
class Welcome extends Trongate {

	/**
	 * Display the default welcome page.
	 *
	 * @return void
	 */
	public function index(): void {
	    $this->view('welcome');
	}

	/**
	 * Display the optional database setup instructions page.
	 *
	 * @return void
	 */
    public function database_setup(): void {
        $data = [];

        if (defined('DB_TYPE') && DB_TYPE === 'sqlite') {
            $status = $this->ensure_sqlite_database_initialized();
            if ($status['ok']) {
                $data['notice'] = $status['message'];
                $data['notice_type'] = 'success';
            } elseif (!empty($status['skip'])) {
                $data['notice'] = 'Database initialization skipped.';
                $data['notice_type'] = 'info';
            } else {
                $data['notice'] = $status['message'] ?: 'Database initialization encountered a problem.';
                $data['notice_type'] = 'danger';
            }
        } else {
            // MySQL/MariaDB path: attempt a connection; Model dies on failure.
            $model = new Model();
            $data['notice'] = 'Database connection successful.';
            $data['notice_type'] = 'success';
        }

        $this->view('database_setup', $data);
    }


    private function ensure_sqlite_database_initialized(): array {
        // Return shape by default
        $status = [
            'ok' => false,        // overall success
            'created' => false,   // created/seeded fresh schema this run
            'initialized' => false, // all core tables exist after running
            'skip' => false,      // initialization not applicable (e.g., not sqlite)
            'message' => ''       // human-friendly summary
        ];

        // Only run for SQLite with a configured path
        if (!defined('DB_TYPE') || DB_TYPE !== 'sqlite') {
            $status['skip'] = true;
            $status['message'] = 'Initialization skipped (DB_TYPE is not sqlite).';
            return $status;
        }
        if (!defined('DATABASE') || DATABASE === '') {
            $status['message'] = 'Initialization skipped (no DATABASE path configured).';
            return $status;
        }

        // 1) Ensure the SQLite file directory exists
        $dbPath = DATABASE;
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true); // Adjust perms for your environment
        }

        // 2) Connect via Model (constructor is driver-aware)
        $model = new Model(); // Model::__construct() dies on connection errors

        // 3) Determine whether all core tables already exist (partial init safe)
        $coreTables = [
            'trongate_users',
            'trongate_user_levels',
            'trongate_administrators',
            'trongate_tokens',
            'trongate_comments',
        ];

        $existsMap = [];
        foreach ($coreTables as $tbl) {
            try {
                $existsMap[$tbl] = $model->table_exists($tbl);
            } catch (Throwable $e) {
                // Treat errors as non-existent and continue; schema is idempotent
                $existsMap[$tbl] = false;
            }
        }
        $allExist = count(array_filter($existsMap)) === count($coreTables);

        if ($allExist) {
            // Already initialized—nothing to do
            $status['ok'] = true;
            $status['initialized'] = true;
            $status['message'] = 'Database connection successful. Existing SQLite database detected.';
            return $status;
        }

        // 4) SQLite schema (idempotent via IF NOT EXISTS)
        $schema = [
            // user levels
            "CREATE TABLE IF NOT EXISTS trongate_user_levels (\n".
            "  id INTEGER PRIMARY KEY AUTOINCREMENT,\n".
            "  level_title TEXT DEFAULT ''\n".
            ")",

            // users
            "CREATE TABLE IF NOT EXISTS trongate_users (\n".
            "  id INTEGER PRIMARY KEY AUTOINCREMENT,\n".
            "  code TEXT,\n".
            "  user_level_id INTEGER DEFAULT 0\n".
            ")",

            // administrators
            "CREATE TABLE IF NOT EXISTS trongate_administrators (\n".
            "  id INTEGER PRIMARY KEY AUTOINCREMENT,\n".
            "  username TEXT,\n".
            "  password TEXT,\n".
            "  trongate_user_id INTEGER\n".
            ")",

            // tokens
            "CREATE TABLE IF NOT EXISTS trongate_tokens (\n".
            "  id INTEGER PRIMARY KEY AUTOINCREMENT,\n".
            "  token TEXT,\n".
            "  user_id INTEGER DEFAULT 0,\n".
            "  expiry_date INTEGER,\n".
            "  code TEXT DEFAULT '0'\n".
            ")",

            // comments
            "CREATE TABLE IF NOT EXISTS trongate_comments (\n".
            "  id INTEGER PRIMARY KEY AUTOINCREMENT,\n".
            "  comment TEXT,\n".
            "  date_created INTEGER DEFAULT 0,\n".
            "  user_id INTEGER,\n".
            "  target_table TEXT,\n".
            "  update_id INTEGER,\n".
            "  code TEXT\n".
            ")",
        ];

        // 5) Apply schema + seeds inside a transaction for atomicity
        try {
            // Begin transaction explicitly (SQLite understands BEGIN / COMMIT / ROLLBACK)
            $model->query('BEGIN');

            // Enforce foreign keys (harmless if none are defined)
            $model->query('PRAGMA foreign_keys = ON');

            // Create tables idempotently
            foreach ($schema as $sql) {
                $model->query($sql);
            }

            // Seed simple rows idempotently (INSERT OR IGNORE is SQLite-specific)
            $model->query("INSERT OR IGNORE INTO trongate_user_levels (id, level_title) VALUES (1, 'admin')");
            $model->query(
                "INSERT OR IGNORE INTO trongate_users (id, code, user_level_id)\n" .
                "VALUES (1, 'rSGf3dn6UeDZzJ9spCWCrTmxzp6zc5w6', 1)"
            );

            // Seed administrators with bound params
            $adminSql = "INSERT OR IGNORE INTO trongate_administrators (id, username, password, trongate_user_id)\n" .
                "VALUES (1, :username, :password, 1)";
            $model->query_bind($adminSql, [
                'username' => 'admin',
                'password' => '$2y$11$SoHZDvbfLSRHAi3WiKIBiu.tAoi/GCBBO4HRxVX1I3qQkq3wCWfXi',
            ]);

            // Commit if everything succeeded
            $model->query('COMMIT');

            $status['ok'] = true;
            $status['created'] = true;      // we ran creation/seed logic
            $status['initialized'] = true;  // after running, schema is present
            $status['message'] = 'SQLite database created/seeded and connection successful.';
        } catch (Throwable $e) {
            // Roll back on any failure to keep DB consistent
            try { $model->query('ROLLBACK'); } catch (Throwable $ignored) {}
            $status['ok'] = false;
            $status['message'] = 'SQLite initialization failed.'; // Optionally log details
            // error_log('SQLite init failed: ' . $e->getMessage());
        }

        return $status;
    }

}