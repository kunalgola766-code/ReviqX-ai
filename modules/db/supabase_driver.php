<?php
require_once __DIR__.'/mysql_driver.php';
require_once __DIR__.'/supabase_connection.php';

// Reuse the existing data methods. Schema changes are installed separately.
final class SupabaseDriver extends MySQLDriver {
    public function __construct(array $config = []) {
        $this->pdo = SupabaseConnection::open();
        if ($this->pdo->query("SELECT current_schema()")->fetchColumn() !== 'reviqx')
            throw new RuntimeException('ReviqX schema unavailable.');
    }
    public function ensureSelectedReviewsColumns() { return true; }
    public function ensureOtpLoginsTableExists() { return true; }
    public function ensurePaymentsTableExists() { return true; }
    public function ensureDebugLogsTableExists() { return true; }
    public function ensureIndexExists($table, $indexName, $columns, $isUnique = false) { return false; }
}
