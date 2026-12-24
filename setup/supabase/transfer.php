<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../../modules/db/supabase_connection.php';
$config = require __DIR__.'/../../config.php';
$source = $config['mysql'];
$host = explode(':',$source['host'],2);
$mode = $argv[1] ?? '--check';
if (!in_array($mode,['--check','--transfer','--verify'],true)) exit(2);
$schema = file_get_contents(__DIR__.'/schema.sql');
$phase = 'source connection';
try {
    $mysql = new PDO("mysql:host=$host[0];port=".($host[1]??3306).";dbname=".$source['dbname'].";charset=utf8mb4",
        $source['username'],$source['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $mysql->exec("SET time_zone='+00:00'");
    $mysql->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $mysql->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $tables = $mysql->query("SELECT TABLE_NAME, AUTO_INCREMENT FROM information_schema.tables WHERE table_schema=DATABASE() AND table_type='BASE TABLE' ORDER BY table_name")->fetchAll(PDO::FETCH_KEY_PAIR);
    preg_match_all('/^CREATE TABLE "(\w+)" \((.*?)^\);/ms',$schema,$matches,PREG_SET_ORDER);
    $definitions = [];
    foreach ($matches as $def) $definitions[$def[1]]=$def[2];
    ksort($tables); ksort($definitions);
    if (array_keys($tables)!==array_keys($definitions)) throw new RuntimeException('Table mismatch.');
    $columns=[]; $keys=[]; $counts=[];
    foreach ($tables as $table=>$next) {
        $phase = 'schema check '.$table;
        $meta=$mysql->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        $columns[$table]=array_column($meta,'Field');
        $keys[$table]=array_column(array_filter($meta,fn($col)=>$col['Key']==='PRI'),'Field');
        preg_match_all('/^    "(\w+)" /m',$definitions[$table],$cols);
        if ($cols[1]!==$columns[$table] || !$keys[$table]) throw new RuntimeException('Column or key mismatch.');
        $counts[$table]=(int)$mysql->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
    }
    echo count($tables)." tables, ".array_sum($counts)." rows. Source columns match.\n";
    if ($mode==='--check') { $mysql->exec('ROLLBACK'); exit; }
    $phase='Supabase connection';
    $pg=SupabaseConnection::open();
    if (!$pg->query("SELECT current_database()='postgres' AND current_schema()='reviqx'")->fetchColumn())
        throw new RuntimeException('Unexpected database or schema.');
    $pg->beginTransaction();
    $pg->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    if ($mode==='--transfer') {
        $phase='schema creation';
        if (!$pg->query("SELECT to_regnamespace('reviqx') IS NOT NULL")->fetchColumn()) {
            $pg->exec(preg_replace('/^BEGIN;|^COMMIT;$/m','',$schema));
        }
        $pg->exec("SET LOCAL search_path=reviqx,pg_catalog");
        $pg->exec("LOCK TABLE ".implode(',',array_keys($tables))." IN SHARE ROW EXCLUSIVE MODE");
        foreach ($tables as $table=>$next) {
            if ($pg->query("SELECT EXISTS(SELECT 1 FROM \"$table\")")->fetchColumn())
                throw new RuntimeException('Target already contains records.');
        }
        $pg->exec('SET CONSTRAINTS ALL DEFERRED');
    }
    $order=array_keys($tables);
    foreach (['users','businesses','referral_partners'] as $parent) {
        $order=array_values(array_diff($order,[$parent]));
    }
    $order=array_merge(['users','businesses','referral_partners'],$order);
    foreach ($order as $table) {
        $phase='transfer '.$table;
        $fields=implode(',',array_map(fn($name)=>'"'.$name.'"',$columns[$table]));
        $primary=implode(',',array_map(fn($name)=>'"'.$name.'"',$keys[$table]));
        $query=$mysql->query("SELECT * FROM `$table`");
        $sourceRows=[];
        if ($mode==='--transfer') {
            $values=implode(',',array_fill(0,count($columns[$table]),'?'));
            $insert=$pg->prepare("INSERT INTO \"$table\" ($fields) VALUES ($values)");
        }
        while ($row=$query->fetch(PDO::FETCH_ASSOC)) {
            if ($mode==='--transfer') $insert->execute(array_values($row));
            $key=serialize(array_map(fn($k)=>(string)$row[$k],$keys[$table]));
            $sourceRows[$key]=hash('sha256',serialize(array_map(fn($v)=>$v===null?null:(string)$v,$row)));
        }
        $phase='verification '.$table;
        $target=$pg->query("SELECT $fields FROM \"$table\" ORDER BY $primary");
        $matched=0;
        while ($row=$target->fetch()) {
            $key=serialize(array_map(fn($k)=>(string)$row[$k],$keys[$table]));
            $digest=hash('sha256',serialize(array_map(fn($v)=>$v===null?null:(string)$v,$row)));
            if (($sourceRows[$key]??null)!==$digest) throw new RuntimeException('Row mismatch.');
            unset($sourceRows[$key]);
            $matched++;
        }
        if ($sourceRows || $matched!==$counts[$table]) throw new RuntimeException('Count mismatch.');
        if ($mode==='--transfer' && $tables[$table]!==null) {
            $seq=$pg->prepare("SELECT setval(pg_get_serial_sequence(?,?),?,false)");
            $seq->execute(['reviqx.'.$table,$keys[$table][0],$tables[$table]]);
        }
        echo "$table $matched verified\n";
    }
    if ($mode==='--transfer') {
        $phase='category import';
        $insert=$pg->prepare('INSERT INTO business_categories(name) VALUES (?) ON CONFLICT DO NOTHING');
        foreach (require __DIR__.'/../../modules/business/categories.php' as $category) $insert->execute([$category]);
    }
    $phase='security checks';
    $blocked=$pg->query("SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='reviqx' AND c.relkind='r' AND (NOT c.relrowsecurity OR has_table_privilege('anon',c.oid,'SELECT') OR has_table_privilege('authenticated',c.oid,'SELECT'))")->fetchColumn();
    if ($blocked) throw new RuntimeException('Access policy mismatch.');
    $mysql->exec('ROLLBACK');
    $phase='commit';
    $pg->commit();
    echo "All source records verified.\n";
} catch (Throwable $error) {
    if (isset($pg) && $pg->inTransaction()) $pg->rollBack();
    if (isset($mysql)) $mysql->exec('ROLLBACK');
    fwrite(STDERR,"Stopped at $phase. Line ".$error->getLine()." ".get_class($error)." Code ".$error->getCode()."\n");
    exit(1);
}
