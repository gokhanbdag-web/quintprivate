<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
use Quint\Core\Locale;

final class Records
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db=$db; }
    public function all(string $section,int $offset=0): array
    {
        $q=$this->db->prepare('SELECT id,record_key,enabled,sort_order FROM admin_records WHERE section=? ORDER BY sort_order,id LIMIT 50 OFFSET '.max(0,$offset));
        $q->execute([$section]); return $q->fetchAll();
    }
    public function count(string $section): int
    {
        $q=$this->db->prepare('SELECT COUNT(*) FROM admin_records WHERE section=?');$q->execute([$section]);return (int)$q->fetchColumn();
    }
    public function get(string $section,int $id): ?array
    {
        $q=$this->db->prepare('SELECT * FROM admin_records WHERE section=? AND id=?');
        $q->execute([$section,$id]);$row=$q->fetch();
        if (!$row) { return null; }
        $row['payload']=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        $q=$this->db->prepare('SELECT locale,payload FROM admin_record_translations WHERE record_id=?');
        $q->execute([$id]);$row['translations']=[];
        foreach ($q->fetchAll() as $t) { $row['translations'][$t['locale']]=json_decode($t['payload'],true,512,JSON_THROW_ON_ERROR); }
        return $row;
    }
    public function byKey(string $section,string $key): ?array
    {
        $q=$this->db->prepare('SELECT id FROM admin_records WHERE section=? AND record_key=?');$q->execute([$section,$key]);$id=$q->fetchColumn();
        return $id===false?null:$this->get($section,(int)$id);
    }
    public function save(string $section,int $id,array $input,bool $withinTransaction=false): int
    {
        $def=Registry::records()[$section]??null;
        if (!$def) { throw new \InvalidArgumentException('Unknown section.'); }
        $key=Validation::key($input['record_key']??'');
        $sort=Validation::integer($input['sort_order']??'0',0,100000);
        $enabled=($input['enabled']??'')==='1'?1:0;
        $payload=[];$translations=[];
        foreach ($def[2] as $name=>$field) { $payload[$name]=Validation::field($field,$input['data'][$name]??Registry::defaultValue($field)); }
        if($section==='exchange-logos'&&$enabled){
            if(!$payload['rights']||!preg_match('#^/assets/exchanges/[a-zA-Z0-9_-]+[.](?:svg|png|jpg|webp)$#D',$payload['image'])||!is_file(dirname(__DIR__,2).$payload['image'])){throw new \InvalidArgumentException('An enabled logo requires a real local asset and confirmed display permission.');}
        }
        if($section==='offices'){
            if(strlen($payload['address'])>1000){throw new \InvalidArgumentException('Office address is too long.');}
            if($payload['phone']!==''&&\Quint\Content\OfficePhone::dial($payload['phone'])===''){throw new \InvalidArgumentException('Use an international telephone number starting with +.');}
            if($enabled&&($payload['address']===''||$payload['phone']==='')){throw new \InvalidArgumentException('An enabled office requires an address and telephone.');}
        }
        if($section==='office-phones'){
            if(strlen($payload['phones'])>4000){throw new \InvalidArgumentException('Telephone list is too long.');}
            $phones=\Quint\Content\OfficePhone::lines($payload['phones']);
            if($enabled&&!$phones){throw new \InvalidArgumentException('An enabled telephone group requires a number.');}
            $payload['phones']=implode("\n",$phones);
        }
        if($section==='sec-issuers'&&$enabled){
            $catalog=\Quint\Content\EuropeanMarkets::researchCatalog();$cik=(string)$payload['cik'];$name=trim((string)$payload['issuer_name']);$url=(string)$payload['mapping_source_url'];$parts=parse_url($url);
            if(!isset($catalog[$payload['symbol']])||!preg_match('/^[0-9]{10}$/D',$cik)||$cik==='0000000000'||$name===''||mb_strlen($name,'UTF-8')>255||filter_var($url,FILTER_VALIDATE_URL)===false||!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])){throw new \InvalidArgumentException('SEC mapping requires a catalogue listing, 10-digit CIK, exact issuer name and HTTPS mapping evidence.');}
            $q=$this->db->prepare("SELECT COUNT(*) FROM admin_records WHERE section='sec-issuers' AND id<>? AND JSON_UNQUOTE(JSON_EXTRACT(payload,'$.symbol'))=?");$q->execute([$id,$payload['symbol']]);
            if((int)$q->fetchColumn()>0){throw new \InvalidArgumentException('A SEC issuer mapping already exists for this listing.');}
        }
        foreach (Locale::ALL as $locale) {
            foreach ($def[3] as $name=>$field) { $translations[$locale][$name]=Validation::field($field,$input['t'][$locale][$name]??''); }
            if ($enabled && trim((string)($translations[$locale]['title']??''))==='') { throw new \InvalidArgumentException('All four localized titles are required to enable an item.'); }
            if ($section==='news' && $enabled && (strlen($translations[$locale]['slug'])>180 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$translations[$locale]['slug']) || $translations[$locale]['body']==='')) { throw new \InvalidArgumentException('Published news needs slugs and summaries in every language.'); }
            if ($section==='menus' && $enabled && $translations[$locale]['url']==='') { throw new \InvalidArgumentException('Enabled menu items need all localized links.'); }
        }
        if($section==='issuer-projects'&&$enabled){
            $catalog=\Quint\Content\EuropeanMarkets::researchCatalog();
            $date=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)$payload['announced_on'],new \DateTimeZone('UTC'));
            $url=(string)$payload['source_url'];$parts=parse_url($url);
            if(!isset($catalog[$payload['symbol']])||!in_array($payload['status'],['announced','planned','in-progress','completed','paused','cancelled'],true)||!$date||$date->format('Y-m-d')!==$payload['announced_on']||trim($payload['source_name'])===''||trim($url)===''||filter_var($url,FILTER_VALIDATE_URL)===false||!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https'||empty($parts['host'])||isset($parts['user'])||isset($parts['pass'])){throw new \InvalidArgumentException('An enabled issuer project requires a validated listing, status, announcement date and named HTTPS primary source.');}
            foreach($translations as $t){if(trim($t['title'])===''||trim($t['body'])===''){throw new \InvalidArgumentException('All four languages require a project title and sourced summary.');}}
        }
        if(in_array($section,['research','fundamentals','events','reports'],true)&&$enabled){
            $validDate=static function(string $v):bool{$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v,new \DateTimeZone('UTC'));return $d!==false&&$d->format('Y-m-d')===$v;};
            $validDateTime=static function(string $v):bool{$d=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$v,new \DateTimeZone('UTC'));return $d!==false&&$d->format('Y-m-d H:i:s')===$v;};
            $validSource=static function(array $p):bool{$u=(string)($p['source_url']??'');$parts=parse_url($u);return trim((string)($p['source_name']??''))!==''&&filter_var($u,FILTER_VALIDATE_URL)!==false&&is_array($parts)&&strtolower((string)($parts['scheme']??''))==='https'&&!empty($parts['host'])&&!isset($parts['user'])&&!isset($parts['pass']);};
            $symbol=(string)($payload['symbol']??'');$catalog=\Quint\Content\EuropeanMarkets::researchCatalog();
            if(in_array($section,['research','fundamentals','events','reports'],true)&&($payload['source_date']??'')!==''&&!$validDate((string)$payload['source_date']))throw new \InvalidArgumentException('Evidence publication date must be a valid UTC YYYY-MM-DD date.');
            if(in_array($section,['research','fundamentals'],true)&&!isset($catalog[$symbol]))throw new \InvalidArgumentException('Choose a share from the validated European equity catalogue.');
            if(!$validSource($payload))throw new \InvalidArgumentException('Enabled research and calendar records require a named HTTPS source.');
            if($section==='research'){
                if(!in_array($payload['stance'],['positive','neutral','negative','watch'],true)||!in_array($payload['horizon'],['1-3m','3-6m','6-12m','12m+'],true)||!in_array($payload['risk'],['low','medium','high'],true)||!$validDate($payload['analysis_date'])||!preg_match('/^[A-Z]{3}$/D',$payload['currency']))throw new \InvalidArgumentException('Research stance, horizon, risk, date and ISO currency must be valid.');
                if($payload['target_price']!==''&&(!is_numeric($payload['target_price'])||!is_finite((float)$payload['target_price'])||(float)$payload['target_price']<=0))throw new \InvalidArgumentException('Target price must be positive numeric or blank.');
                foreach($translations as $t)if(trim($t['summary'])===''||trim($t['thesis'])===''||trim($t['risks'])===''||trim($t['conflicts'])==='')throw new \InvalidArgumentException('All four languages require a summary, thesis, risk and conflict disclosure.');
            }elseif($section==='fundamentals'){
                if(!$validDate($payload['as_of'])||!preg_match('/^[A-Z]{3}$/D',$payload['currency']))throw new \InvalidArgumentException('Fundamental data needs a valid observation date and ISO currency.');
                foreach(['market_cap','pe_ratio','dividend_yield','debt_equity','revenue_growth','free_cash_flow'] as $metric){$v=$payload[$metric];if($v!==''&&(!is_numeric($v)||!is_finite((float)$v)))throw new \InvalidArgumentException('Financial metrics must be numeric; leave unavailable metrics blank.');}
                foreach($translations as $t)if(trim($t['summary'])==='')throw new \InvalidArgumentException('All four languages require a metric summary.');
            }elseif($section==='events'){
                if(!$validDate($payload['event_date'])||!in_array($payload['event_type'],['earnings','dividend','ex-date','agm','guidance','macro','other'],true)||($symbol!==''&&!isset($catalog[$symbol])))throw new \InvalidArgumentException('Event date, type or related share is invalid.');
                foreach($translations as $t)if(trim($t['description'])==='')throw new \InvalidArgumentException('All four languages require an event description.');
            }elseif($section==='reports'){
                if(trim($payload['period'])===''||!$validDateTime($payload['published_at']))throw new \InvalidArgumentException('A report period and valid UTC publication date are required.');
                foreach($translations as $t)if(trim($t['summary'])===''||trim($t['body'])==='')throw new \InvalidArgumentException('All four languages require a report summary and full text.');
            }
        }
        if($withinTransaction&&!$this->db->inTransaction()){throw new \LogicException('Missing outer transaction');}
        if(!$withinTransaction){$this->db->beginTransaction();}
        try {
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $existing=$id?$this->get($section,$id):null;
            if ($id&&!$existing) { throw new \InvalidArgumentException('Record not found.'); }
            if ($existing && $key!==$existing['record_key']) { throw new \InvalidArgumentException('Record keys cannot be changed after creation.'); }
            if ($section==='menus') { $this->validateMenu($key,$payload); }
            if (in_array($section,['news','rss'],true) && $payload['category']!=='' && !$this->byKey('categories',$payload['category'])) { throw new \InvalidArgumentException('Unknown category key.'); }
            if ($section==='rss' && $enabled && ($payload['url']===''||!$payload['rights'])) { throw new \InvalidArgumentException('An enabled feed requires a URL and reuse permission.'); }
            if ($section==='rss') {
                try{
                    if($payload['url']!==''){\Quint\Automation\HttpClient::host($payload['url']);}
                    if($payload['article_scope']!==''){\Quint\Automation\ArticleExcerpt::validateScope($payload['article_scope']);}
                }catch(\Throwable $e){throw new \InvalidArgumentException('Use a valid public HTTPS feed and approved article directory.');}
                if($payload['rights']&&array_key_exists($key,\Quint\Automation\SourceCatalog::entries())&&($payload['license_url']===''||trim($payload['license_notes'])==='')){throw new \InvalidArgumentException('Catalog sources require documented permission and a policy reference before reuse.');}
                if($existing&&!empty($existing['payload']['rights'])&&$payload['rights']&&$payload['url']!==$existing['payload']['url']){throw new \InvalidArgumentException('Clear reuse permission before changing the feed URL, then review the new source.');}
                if($existing&&!empty($existing['payload']['article_rights'])&&$payload['article_rights']&&$payload['article_scope']!==($existing['payload']['article_scope']??'')){throw new \InvalidArgumentException('Clear article permission before changing its approved scope, then reconfirm.');}
                $notices=array_column($translations,'license_notice');
                if(count(array_filter($notices,static fn($v)=>trim($v)!==''))!==0&&count(array_filter($notices,static fn($v)=>trim($v)!==''))!==4){throw new \InvalidArgumentException('Provide publisher-specific notices in all four languages or leave all blank.');}
                if($payload['article_rights']&&(!$payload['rights']||$payload['article_scope']==='')){throw new \InvalidArgumentException('Article fetching requires reuse permission and an explicit approved HTTPS scope.');}
            }
            if ($section==='markets' && $enabled && $payload['symbol']==='') { throw new \InvalidArgumentException('A symbol is required.'); }
            if ($section==='news' && $enabled) {
                if($id){$q=$this->db->prepare('SELECT 1 FROM rss_imports WHERE record_id=?');$q->execute([$id]);if($q->fetchColumn()){foreach($translations as $t){if(!\Quint\Automation\NewsQuality::meaningful($t['title'],$t['body'])){throw new \InvalidArgumentException('Imported news requires meaningful content in all four languages.');}}}}
                $date=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$payload['published_at'],new \DateTimeZone('UTC'));
                if (!$date||$date->format('Y-m-d H:i:s')!==$payload['published_at']||$payload['source']===''||$payload['source_url']==='') { throw new \InvalidArgumentException('Source, URL and valid UTC date required.'); }
                $q=$this->db->prepare("SELECT t.locale,t.payload FROM admin_record_translations t JOIN admin_records r ON r.id=t.record_id WHERE r.section='news' AND r.id<>?");
                $q->execute([$id]);foreach($q->fetchAll() as $other){$v=json_decode($other['payload'],true);if(($v['slug']??'')===$translations[$other['locale']]['slug']){throw new \InvalidArgumentException('News slug already used.');}}
            }
            // Preserve internal enrichment and original excerpt metrics; editors cannot erase rights constraints.
            if($section==='news'&&$existing&&!empty($existing['payload']['license_metrics'])){
                $payload['license_metrics']=$existing['payload']['license_metrics'];
                $payload['source_language']=$existing['payload']['source_language']??'en';
                $payload['source_feed_url']=$existing['payload']['source_feed_url']??'';
                $q=$this->db->prepare('SELECT source_id FROM rss_imports WHERE record_id=?');$q->execute([$id]);$sourceId=$q->fetchColumn();
                if($sourceId){
                    $feed=$this->get('rss',(int)$sourceId);$language=$payload['source_language'];
                    $body=$translations[$language]['body']??'';
                    if($feed&&$enabled){
                        $metrics=\Quint\Automation\SourceLicense::metrics($body,(int)$payload['license_metrics']['available']);
                        if(!\Quint\Automation\SourceLicense::permits($feed['payload'],$metrics)){throw new \InvalidArgumentException('Edited source excerpt exceeds approved limits.');}
                        $payload['license_metrics']=$metrics;
                    }else{
                        $payload['license_metrics']=\Quint\Automation\SourceLicense::metrics($body,(int)$payload['license_metrics']['available']);
                    }
                }
            }
            // Preserve internal enrichment provenance; editors cannot erase this rights constraint.
            if($section==='news'&&$existing&&!empty($existing['payload']['enriched_url'])){
                $payload['enriched_url']=$existing['payload']['enriched_url'];
            }
            if($section==='news'&&$id&&\Quint\Automation\NewsDrafts::available($this->db)){
                $q=$this->db->prepare('DELETE FROM rss_translation_drafts WHERE record_id=?');$q->execute([$id]);
            }
            $json=json_encode($payload,JSON_THROW_ON_ERROR);
            if ($id) {
                $q=$this->db->prepare('UPDATE admin_records SET sort_order=?,enabled=?,payload=? WHERE section=? AND id=?');$q->execute([$sort,$enabled,$json,$section,$id]);
            } else {
                $q=$this->db->prepare('INSERT INTO admin_records(section,record_key,sort_order,enabled,payload) VALUES (?,?,?,?,?)');$q->execute([$section,$key,$sort,$enabled,$json]);$id=(int)$this->db->lastInsertId();
            }
            $q=$this->db->prepare('INSERT INTO admin_record_translations(record_id,locale,payload) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)');
            foreach ($translations as $locale=>$data) { $q->execute([$id,$locale,json_encode($data,JSON_THROW_ON_ERROR)]); }
            if($section==='markets'&&$existing&&$existing['payload']['symbol']!==$payload['symbol']){$q=$this->db->prepare('DELETE FROM market_snapshots WHERE record_id=?');$q->execute([$id]);}
            if($section==='strings'){
                $q=$this->db->prepare('INSERT INTO localized_strings(locale,string_key,value) VALUES (?,?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)');
                $d=$this->db->prepare('DELETE FROM localized_strings WHERE locale=? AND string_key=?');
                foreach($translations as $locale=>$data){if($enabled){$q->execute([$locale,$key,$data['body']!==''?$data['body']:$data['title']]);}else{$d->execute([$locale,$key]);}}
            }
            Audit::log($this->db,'save',$section,(string)$id);if(!$withinTransaction){$this->db->commit();}return $id;
        } catch (\Throwable $e) { if(!$withinTransaction&&$this->db->inTransaction()){$this->db->rollBack();}throw $e; }
    }
    private function validateMenu(string $key,array $payload): void
    {
        $parent=$payload['parent'];$seen=[$key=>true];
        while ($parent!=='') {
            if (isset($seen[$parent])) { throw new \InvalidArgumentException('Menu cycle.'); }
            $seen[$parent]=true;$row=$this->byKey('menus',$parent);
            if (!$row||$row['payload']['location']!==$payload['location']) { throw new \InvalidArgumentException('Parent must exist in the same menu.'); }
            $parent=$row['payload']['parent'];
        }
        $q=$this->db->query("SELECT payload FROM admin_records WHERE section='menus'");
        foreach($q->fetchAll() as $row){$v=json_decode($row['payload'],true);if(($v['parent']??'')===$key&&$v['location']!==$payload['location']){throw new \InvalidArgumentException('Move child items first.');}}
    }
    public function delete(string $section,int $id): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $record=$this->get($section,$id);
            if (!$record) { throw new \InvalidArgumentException('Record not found.'); }
            $key=$record['record_key'];
            $q=$this->db->query("SELECT section,payload FROM admin_records WHERE section IN ('menus','news','rss')");
            foreach($q->fetchAll() as $row){$v=json_decode($row['payload'],true);if(($section==='menus'&&$row['section']==='menus'&&($v['parent']??'')===$key)||($section==='categories'&&in_array($row['section'],['news','rss'],true)&&($v['category']??'')===$key)){throw new \InvalidArgumentException('Remove dependent records first.');}}
            $q=$this->db->prepare('DELETE FROM admin_records WHERE section=? AND id=?');$q->execute([$section,$id]);
            if($section==='rss'){\Quint\Automation\SourceHealth::remove($this->db,$id);}
            if($section==='strings'){$q=$this->db->prepare('DELETE FROM localized_strings WHERE string_key=?');$q->execute([$key]);}
            Audit::log($this->db,'delete',$section,(string)$id);$this->db->commit();
        } catch (\Throwable $e) {$this->db->rollBack();throw $e;}
    }
}

