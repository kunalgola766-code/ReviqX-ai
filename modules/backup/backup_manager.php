<?php
/**
 * backup_manager.php
 * Automated database backup manager for Review Flow AI.
 * Exports SQL schema and data with gzip compression, retention cleaning, and security protection.
 */

class BackupManager {

    const BACKUP_DIR = __DIR__ . '/../../storage/backups';
    const RETENTION_DAYS = 7;

    /**
     * Ensure backup directory exists and is secured from public web access.
     */
    public static function initBackupDirectory() {
        $dir = self::BACKUP_DIR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $htaccess = $dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Deny from all\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n");
        }
        $indexHtml = $dir . '/index.html';
        if (!file_exists($indexHtml)) {
            @file_put_contents($indexHtml, "");
        }
        return $dir;
    }

    /**
     * Create a complete SQL backup of all database tables.
     * 
     * @return array [success => bool, filename => string, size => int, message => string]
     */
    public static function createDatabaseBackup() {
        global $db;
        $dir = self::initBackupDirectory();

        if (!$db) {
            $config = require __DIR__ . '/../../config.php';
            require_once __DIR__ . '/../db/mysql_driver.php';
            $db = new MySQLDriver($config['mysql']);
        }

        $pdo = $db->getPdo();
        if (!$pdo) {
            return ['success' => false, 'message' => 'No database connection available'];
        }

        try {
            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "backup_rf_ai_{$timestamp}.sql";
            $filepath = $dir . '/' . $filename;

            $handle = fopen($filepath, 'w');
            if (!$handle) {
                return ['success' => false, 'message' => 'Cannot create backup file in storage directory'];
            }

            fwrite($handle, "-- ════════════════════════════════════════════════════\n");
            fwrite($handle, "-- Reviqx AI Database Backup\n");
            fwrite($handle, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "-- Tables: " . count($tables) . "\n");
            fwrite($handle, "-- ════════════════════════════════════════════════════\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET NAMES utf8mb4;\n\n");

            foreach ($tables as $rawTable) {
                $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$rawTable);
                if ($table === '') continue;

                // Table structure
                $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
                $createSql = $createStmt['Create Table'] ?? '';
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createSql . ";\n\n");

                // Table data in chunks
                $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                if ($count > 0) {
                    $offset = 0;
                    $batchSize = 250;
                    while ($offset < $count) {
                        $rows = $pdo->query("SELECT * FROM `{$table}` LIMIT {$offset}, {$batchSize}")->fetchAll(PDO::FETCH_ASSOC);
                        if (empty($rows)) break;

                        $columns = array_map(function($c) {
                            return preg_replace('/[^a-zA-Z0-9_]/', '', (string)$c);
                        }, array_keys($rows[0]));
                        $colList = implode('`, `', $columns);
                        fwrite($handle, "INSERT INTO `{$table}` (`{$colList}`) VALUES\n");

                        $valueRows = [];
                        foreach ($rows as $row) {
                            $escapedValues = array_map(function($val) use ($pdo) {
                                if ($val === null) return 'NULL';
                                return $pdo->quote($val);
                            }, array_values($row));
                            $valueRows[] = "(" . implode(', ', $escapedValues) . ")";
                        }
                        fwrite($handle, implode(",\n", $valueRows) . ";\n\n");
                        $offset += $batchSize;
                    }
                }
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);

            // Compress with gzip if supported
            $finalFilename = $filename;
            $finalPath = $filepath;
            if (function_exists('gzopen')) {
                $gzPath = $filepath . '.gz';
                $gz = gzopen($gzPath, 'w9');
                $source = fopen($filepath, 'r');
                while (!feof($source)) {
                    gzwrite($gz, fread($source, 65536));
                }
                fclose($source);
                gzclose($gz);
                @unlink($filepath);
                $finalFilename = $filename . '.gz';
                $finalPath = $gzPath;
            }

            // Encrypt backup at rest using AES-256-CBC + HMAC-SHA256
            require_once __DIR__ . '/../security/security_helper.php';
            $plainBytes = @file_get_contents($finalPath);
            if ($plainBytes !== false) {
                $encBytes = SecurityHelper::encryptBytes($plainBytes);
                if ($encBytes !== false) {
                    $encPath = $finalPath . '.enc';
                    if (@file_put_contents($encPath, $encBytes, LOCK_EX) !== false) {
                        @chmod($encPath, 0600);
                        @unlink($finalPath);
                        $finalPath = $encPath;
                        $finalFilename .= '.enc';
                    }
                }
            } else {
                @chmod($finalPath, 0600);
            }

            $size = @filesize($finalPath);

            // Clean older backups
            self::cleanOldBackups(self::RETENTION_DAYS);

            if (function_exists('write_debug_log')) {
                write_debug_log('Backup Success', "Created automated database backup: {$finalFilename} (" . round($size / 1024, 1) . " KB)");
            }

            return [
                'success' => true,
                'filename' => $finalFilename,
                'path' => $finalPath,
                'size' => $size,
                'tables' => count($tables),
                'message' => "Backup completed successfully ({$finalFilename})"
            ];
        } catch (Throwable $e) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Backup Error', "Database backup failed: " . $e->getMessage());
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Remove backups older than specified retention days.
     */
    public static function cleanOldBackups($days = self::RETENTION_DAYS) {
        $dir = self::BACKUP_DIR;
        if (!is_dir($dir)) return 0;

        $cleaned = 0;
        $cutoff = time() - ($days * 86400);

        foreach (scandir($dir) as $item) {
            if (strpos($item, 'backup_rf_ai_') === 0) {
                $fullPath = $dir . '/' . $item;
                if (is_file($fullPath) && filemtime($fullPath) < $cutoff) {
                    @unlink($fullPath);
                    $cleaned++;
                }
            }
        }
        return $cleaned;
    }

    /**
     * List all existing backups.
     */
    public static function listBackups() {
        $dir = self::BACKUP_DIR;
        if (!is_dir($dir)) return [];

        $backups = [];
        foreach (scandir($dir) as $item) {
            if (strpos($item, 'backup_rf_ai_') === 0) {
                $fullPath = $dir . '/' . $item;
                if (is_file($fullPath)) {
                    $backups[] = [
                        'filename' => $item,
                        'size' => filesize($fullPath),
                        'encrypted' => (substr($item, -4) === '.enc'),
                        'created_at' => date('Y-m-d H:i:s', filemtime($fullPath))
                    ];
                }
            }
        }

        usort($backups, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return $backups;
    }

    /**
     * Decrypt and return plaintext SQL bytes of a stored backup file.
     */
    public static function readDecryptedBackup($filename) {
        $safeName = basename((string)$filename);
        if (strpos($safeName, 'backup_rf_ai_') !== 0) {
            return false;
        }
        $fullPath = self::BACKUP_DIR . '/' . $safeName;
        if (!is_file($fullPath)) {
            return false;
        }
        $raw = @file_get_contents($fullPath);
        if ($raw === false) {
            return false;
        }
        if (substr($safeName, -4) === '.enc') {
            require_once __DIR__ . '/../security/security_helper.php';
            $raw = SecurityHelper::decryptBytes($raw);
            if ($raw === false) {
                return false;
            }
        }
        if (strpos($safeName, '.gz') !== false && function_exists('gzdecode')) {
            $decoded = @gzdecode($raw);
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return $raw;
    }
}

// Allow CLI trigger
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $res = BackupManager::createDatabaseBackup();
    echo json_encode($res, JSON_PRETTY_PRINT) . PHP_EOL;
}
