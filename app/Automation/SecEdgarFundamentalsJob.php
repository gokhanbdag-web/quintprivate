<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;

/** Refreshes only manually verified listing-to-SEC-issuer mappings. */
final class SecEdgarFundamentalsJob
{
    public static function run(PDO $db, ?Transport $transport = null): void
    {
        $rows=$db->query("SELECT payload FROM admin_records WHERE section='sec-issuers' AND enabled=1 ORDER BY id LIMIT 20")->fetchAll();
        if(!$rows){Events::log($db,'sec-edgar','no_enabled_mappings');return;}
        $provider=new SecEdgarCompanyFacts($transport??new HttpClient());$failures=0;$updated=0;
        $catalog=\Quint\Content\EuropeanMarkets::researchCatalog();
        foreach($rows as $index=>$row){
            if($index>0){usleep(120000);}
            $mapping=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);$symbol=(string)($mapping['symbol']??'');$cik=(string)($mapping['cik']??'');
            if(!isset($catalog[$symbol])||!preg_match('/^[0-9]{10}$/D',$cik)||$cik==='0000000000'||trim((string)($mapping['issuer_name']??''))===''||empty($mapping['mapping_source_url'])){Events::log($db,'sec-edgar','invalid_mapping');$failures++;continue;}
            try{
                $facts=$provider->fetch($cik);
                if(strcasecmp(trim($facts['issuer']),trim((string)$mapping['issuer_name']))!==0){Events::log($db,'sec-edgar','issuer_mapping_mismatch');$failures++;continue;}
                if(!is_string($facts['as_of'])||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$facts['as_of'])){Events::log($db,'sec-edgar','no_reported_facts');continue;}
                $prior=$db->prepare('SELECT as_of FROM sec_company_facts WHERE symbol=?');$prior->execute([$symbol]);$old=$prior->fetchColumn();
                if($old!==false&&$old!==null&&$old>$facts['as_of']){Events::log($db,'sec-edgar','older_filing_ignored');continue;}
                $q=$db->prepare('INSERT INTO sec_company_facts(symbol,cik,issuer_name,as_of,fetched_at,source_name,source_url,mapping_source_url,facts_json) VALUES (?,?,?,?,UTC_TIMESTAMP(),?,?,?,?) ON DUPLICATE KEY UPDATE cik=VALUES(cik),issuer_name=VALUES(issuer_name),as_of=VALUES(as_of),fetched_at=VALUES(fetched_at),source_name=VALUES(source_name),source_url=VALUES(source_url),mapping_source_url=VALUES(mapping_source_url),facts_json=VALUES(facts_json)');
                $q->execute([$symbol,$cik,$facts['issuer'],$facts['as_of'],$facts['source_name'],$facts['source_url'],(string)$mapping['mapping_source_url'],json_encode($facts,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION)]);$updated++;
            }catch(\Throwable $error){Events::log($db,'sec-edgar','fetch_failed');$failures++;}
        }
        if($failures>0){Events::log($db,'sec-edgar','refresh_partial_failure');throw new \RuntimeException('sec_fundamentals_refresh_failed');}
        Events::log($db,'sec-edgar',$updated>0?'refresh_completed':'refresh_no_new_facts');
    }
}
