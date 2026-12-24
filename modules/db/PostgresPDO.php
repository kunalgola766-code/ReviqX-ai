<?php
/** SQL compatibility for the application's existing PDO callers. Bind values separately. */
final class PostgresPDO extends PDO {
    private const KEYS = [
        'users'=>'email','businesses'=>'place_id','agency_businesses'=>'place_id',
        'agency_settings'=>'owner_id','api_usage_stats'=>'api_name',
        'gmb_account_usage'=>'account_identifier','app_settings'=>'setting_key',
        'remember_tokens'=>'token','payments'=>'order_id','onboarding_drafts'=>'user_id',
        'referral_payout_details'=>'user_id','referral_partner_payout_details'=>'partner_id',
        'export_leads'=>'user_id,business_id'
    ];

    public static function sql(string $sql): string {
        $sql = str_replace('`','"',$sql);
        $sql = preg_replace('/\bUTC_TIMESTAMP\(\)|\bNOW\(\)/i','LOCALTIMESTAMP',$sql);
        $sql = preg_replace('/\b(?:CURDATE|CURRENT_DATE)\(\)/i','CURRENT_DATE',$sql);
        $sql = preg_replace_callback('/DATE_(SUB|ADD)\((LOCALTIMESTAMP|CURRENT_DATE),\s*INTERVAL\s+(\d+|:\w+|\?)\s+(DAY|HOUR|MINUTE|SECOND)\)/i',
            static fn($m)=>'('.$m[2].($m[1]==='SUB'?' - ':' + ').$m[3]." * INTERVAL '1 ".$m[4]."')",$sql);
        $sql = preg_replace('/INTERVAL\s+(\d+|\?|:\w+)\s+(DAY|HOUR|MINUTE|SECOND)\b/i',"$1 * INTERVAL '1 $2'",$sql);
        $sql = preg_replace("/DATE_FORMAT\((?:CURRENT_DATE|LOCALTIMESTAMP),\s*'%Y-%m-01(?: 00:00:00)?'\)/i","date_trunc('month',LOCALTIMESTAMP)",$sql);
        $sql = str_replace("DATE_FORMAT(created_at, '%Y-%m')","to_char(created_at, 'YYYY-MM')",$sql);
        $sql = preg_replace('/\b(MONTH|YEAR)\((created_at|CURRENT_DATE)\)/i','EXTRACT($1 FROM $2)',$sql);
        $sql = preg_replace('/\bIFNULL\(/i','COALESCE(',$sql);
        $sql = preg_replace('/\bIF\((:\w+) IS NOT NULL AND \1 != \'\', \1, (\w+)\)/i',"COALESCE(NULLIF($1,''),$2)",$sql);
        $sql = str_replace("IF(rc.partner_id IS NOT NULL, 'Partner', 'User')","CASE WHEN rc.partner_id IS NOT NULL THEN 'Partner' ELSE 'User' END",$sql);
        $sql = preg_replace('/SUM\((status=\'active\' AND [^()]+|archived_at IS NULL AND [^()]+|user_id = \?|created_at >= date_trunc\(\'month\',LOCALTIMESTAMP\))\)/i','SUM(CASE WHEN $1 THEN 1 ELSE 0 END)',$sql);
        $sql = preg_replace('/\bCAST\(([^()]+) AS CHAR\)/i','CAST($1 AS text)',$sql);
        $sql = str_replace('CAST(COALESCE(s.store_id,s.owner_id) AS CHAR)','CAST(COALESCE(s.store_id,s.owner_id) AS text)',$sql);
        $sql = preg_replace('/\bLIMIT\s+(\d+|\?)\s*,\s*(\d+|\?)/i','LIMIT $2 OFFSET $1',$sql);
        $sql = preg_replace('/(DELETE FROM payments WHERE order_id = :order_id) LIMIT 1/i','$1',$sql);
        $sql = preg_replace('/UPDATE coupon_redemptions r LEFT JOIN payments p ON p.order_id = r.order_id\s+SET r.status/i','UPDATE coupon_redemptions r SET status',$sql);
        $sql = str_replace('AND p.id IS NULL','AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.order_id=r.order_id)',$sql);
        if (preg_match('/^\s*INSERT IGNORE INTO /i',$sql)) {
            $sql = preg_replace('/INSERT IGNORE INTO /i','INSERT INTO ',trim($sql)).' ON CONFLICT DO NOTHING';
        }
        if (stripos($sql,'ON DUPLICATE KEY UPDATE')!==false) {
            preg_match('/INSERT INTO\s+(\w+)/i',$sql,$match);
            $table=$match[1]??'';
            if (!isset(self::KEYS[$table])) throw new LogicException('Unmapped conflict key.');
            $sql = str_ireplace('ON DUPLICATE KEY UPDATE','ON CONFLICT ('.self::KEYS[$table].') DO UPDATE SET',$sql);
            $sql = preg_replace('/\bVALUES\((\w+)\)/i','EXCLUDED.$1',$sql);
            $parts=explode('DO UPDATE SET',$sql,2);
            $parts[1]=preg_replace('/(=\s*)(request_count|success_count|failed_count|total_calls)\s*\+/i','$1'.$table.'.$2 +',$parts[1]);
            $parts[1]=preg_replace('/(EXCLUDED\.\w+,\s*|NULLIF\(:\w+,\'\'\),\s*)(\w+)\)/i','$1'.$table.'.$2)',$parts[1]);
            $sql=implode('DO UPDATE SET',$parts);
        }
        return $sql;
    }

    public function prepare(string $query, array $options=[]): PDOStatement|false {
        return parent::prepare(self::sql($query),$options);
    }
    public function query(string $query, ?int $fetchMode=null, mixed ...$fetchModeArgs): PDOStatement|false {
        return parent::query(self::sql($query),$fetchMode,...$fetchModeArgs);
    }
    public function exec(string $statement): int|false {
        return parent::exec(self::sql($statement));
    }
}
