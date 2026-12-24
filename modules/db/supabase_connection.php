<?php
final class SupabaseConnection {
    public const PROJECT = 'colcfewjennzsgmeavzd';
    public static function open(): PDO {
        $password = getenv('REVIQX_SUPABASE_PASSWORD');
        if ($password === false || $password === '') {
            $file = getenv('REVIQX_SUPABASE_PASSWORD_FILE');
            if (!$file && getenv('LOCALAPPDATA')) $file = getenv('LOCALAPPDATA').'/ReviqxAI/supabase.password';
            if (!$file || !is_readable($file)) throw new RuntimeException('Supabase password unavailable.');
            $password = rtrim(file_get_contents($file), "\r\n");
        }
        if (!$password) throw new RuntimeException('Empty Supabase password.');
        $host = 'aws-0-eu-west-1.pooler.supabase.com';
        $user = getenv('REVIQX_SUPABASE_USER') ?: 'postgres.'.self::PROJECT;
        if (!str_ends_with($user,'.'.self::PROJECT)) throw new RuntimeException('Unexpected project.');
        $dsn = "pgsql:host=$host;port=5432;dbname=postgres;sslmode=verify-full;connect_timeout=10";
        $ca = getenv('REVIQX_SUPABASE_CA');
        if ($ca) {
            if (!is_readable($ca) || str_contains($ca,';')) throw new RuntimeException('Invalid CA file.');
            $dsn .= ';sslrootcert='.str_replace('\\','/',$ca);
        }
        require_once __DIR__.'/PostgresPDO.php';
        $pdo = new PostgresPDO($dsn,$user,$password,[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false
        ]);
        $pdo->exec("SET search_path = reviqx, pg_catalog");
        $pdo->exec("SET TIME ZONE 'UTC'");
        return $pdo;
    }
}
