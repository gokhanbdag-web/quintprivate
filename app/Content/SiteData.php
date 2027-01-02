<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\Settings;
use Quint\Core\Locale;

final class SiteData
{
    private PDO $db;
    private string $locale;
    public array $identity;
    public array $appearance;
    public array $forms;
    public array $seo;
    public array $marketSettings;
    public array $privacyPreferences;
    private array $strings=[];
    private array $recordCache=[];
    public function __construct(PDO $db,string $locale)
    {
        $this->db=$db;$this->locale=$locale;
        $settings=new Settings($db);
        $this->identity=$settings->get('identity');$this->appearance=$settings->get('appearance');
        $this->forms=$settings->get('forms');$this->seo=$settings->get('seo');$this->marketSettings=$settings->get('market-settings');$this->privacyPreferences=$settings->get('privacy-preferences');
        $q=$db->prepare('SELECT string_key,value FROM localized_strings WHERE locale=?');$q->execute([$locale]);$this->strings=$q->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($this->records('form-labels') as $row){$this->strings['form.'.$row['key']]=$row['text']['body']?:$row['text']['title'];}
    }
    public function label(string $key): string{return (string)($this->strings[$key]??'');}
    public function records(string $section): array
    {
        if(isset($this->recordCache[$section])){return $this->recordCache[$section];}
        $q=$this->db->prepare('SELECT r.id,r.record_key,r.payload,t.payload AS translation FROM admin_records r JOIN admin_record_translations t ON t.record_id=r.id WHERE r.section=? AND r.enabled=1 AND t.locale=? ORDER BY r.sort_order,r.id');
        $q->execute([$section,$this->locale]);$out=[];
        foreach($q->fetchAll() as $row){$out[]=['id'=>(int)$row['id'],'key'=>$row['record_key'],'data'=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR),'text'=>json_decode($row['translation'],true,512,JSON_THROW_ON_ERROR)];}
        return $this->recordCache[$section]=$out;
    }
    public function contactOffices():array
    {
        $groups=array_column($this->records('office-phones'),null,'key');
        $offices=$this->records('offices');
        foreach($offices as &$office){
            $primary=(string)($office['data']['phone']??'');
            $numbers=$primary===''?[]:[OfficePhone::dial($primary)=>$primary];
            $group=$groups[$office['key']]??null;
            if($group){$numbers+=OfficePhone::lines($group['data']['phones']);unset($groups[$office['key']]);}
            $office['data']['phones']=array_values($numbers);
        }unset($office);
        // A telephone-only country does not imply a physical address. Do not revive a disabled office.
        $known=new \Quint\Admin\Records($this->db);
        foreach($groups as $group){
            if(empty($group['data']['standalone'])||$known->byKey('offices',$group['key'])){continue;}
            $group['data']['address']='';
            $group['data']['phones']=array_values(OfficePhone::lines($group['data']['phones']));
            $offices[]=$group;
        }
        return $offices;
    }
    public function group(string $section,string $field,string $value):array{return array_values(array_filter($this->records($section),static fn(array $r):bool=>($r['data'][$field]??'')===$value));}
    public function page(string $key): ?array
    {
        $q=$this->db->prepare('SELECT p.id,p.page_key,t.* FROM pages p JOIN page_translations t ON p.id=t.page_id WHERE p.page_key=? AND p.published=1 AND t.locale=?');$q->execute([$key,$this->locale]);return $q->fetch()?:null;
    }
    public function pageUrl(string $key): string
    {
        $p=$this->page($key);return $p?Locale::url($this->locale,$p['slug']):'';
    }
    public function formsAvailable():bool
    {
        $privacy=$this->page('privacy');
        return !empty($this->forms['privacy_confirmed'])&&$privacy!==null&&trim($privacy['body'])!==''&&$this->page('contact')!==null;
    }
    public function asset(string $slot):string
    {
        $path=(string)($this->identity[$slot]??'');
        return preg_match('#^/(?:assets/[a-zA-Z0-9_/-]+[.](?:png|svg)|media/(?:logo|favicon)/(?:png|jpg|webp))$#D',$path)&&strpos($path,'//')===false?$path:'';
    }
    public function news():array
    {
        $imports=$this->db->query("SELECT i.record_id,i.source_id,r.enabled,r.payload,n.payload AS news_payload FROM rss_imports i LEFT JOIN admin_records r ON r.id=i.source_id AND r.section='rss' LEFT JOIN admin_records n ON n.id=i.record_id AND n.section='news' WHERE i.record_id IS NOT NULL")->fetchAll();
        $blocked=array_fill_keys(\Quint\Automation\NewsQuality::importedReviewIds($this->db),true);
        $imported=[];$notices=[];$sourceRepo=new \Quint\Admin\Records($this->db);foreach($imports as $import){
            $p=json_decode($import['payload']??'{}',true);$n=json_decode($import['news_payload']??'{}',true);
            $imported[(int)$import['record_id']]=true;
            if(!empty($p['rights'])&&$import['source_id']!==null&&!isset($notices[(int)$import['source_id']])){
                $source=$sourceRepo->get('rss',(int)$import['source_id']);
                $notices[(int)$import['source_id']]=(string)($source['translations'][$this->locale]['license_notice']??'');
            }
            $imported[(int)$import['record_id']]=$notices[(int)($import['source_id']??0)]??'';
            if(empty($import['enabled'])||empty($p['rights'])||(!empty($n['source_feed_url'])&&$n['source_feed_url']!==($p['url']??''))||!\Quint\Automation\SourceLicense::permits($p,$n['license_metrics']??[])||(!empty($n['enriched_url'])&&(empty($p['article_rights'])||empty($p['article_scope'])||!\Quint\Automation\ArticleExcerpt::allowed($p['article_scope'],$n['enriched_url'])))){
                $blocked[(int)$import['record_id']]=true;
            }
        }
        $rows=array_filter($this->records('news'),static fn(array $r):bool=>!isset($blocked[$r['id']])&&($r['data']['published_at']??'')<=gmdate('Y-m-d H:i:s'));
        foreach($rows as &$row){if(isset($imported[$row['id']])){$row['data']['imported_excerpt']=true;$row['data']['publisher_notice']=$imported[$row['id']];}}unset($row);
        usort($rows,static fn(array $a,array $b):int=>strcmp($b['data']['published_at'],$a['data']['published_at']));
        return array_values($rows);
    }
    public function article(string $slug):?array
    {
        foreach($this->news() as $item){if(($item['text']['slug']??'')===$slug){return $item;}}return null;
    }
    public function articleAlternatives(int $id):array
    {
        $q=$this->db->prepare('SELECT locale,payload FROM admin_record_translations WHERE record_id=?');$q->execute([$id]);$out=[];
        foreach($q->fetchAll() as $row){$t=json_decode($row['payload'],true);if(!empty($t['slug'])&&preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$t['slug'])){$out[]=['locale'=>$row['locale'],'slug'=>'news/'.$t['slug']];}}
        return $out;
    }
    public function gleifEntity(string $symbol):?array
    {
        \Quint\Automation\GleifIssuerDirectoryJob::ensureSchema($this->db);
        $q=$this->db->prepare("SELECT * FROM issuer_legal_entities WHERE symbol=? AND match_status='matched' AND entity_status='ACTIVE' AND registration_status='ISSUED' LIMIT 1");
        $q->execute([$symbol]);$row=$q->fetch();
        if(!$row||!preg_match('/^[A-Z0-9]{20}$/D',(string)$row['lei'])||$row['source_url']!==\Quint\Automation\GleifIssuerDirectoryJob::RECORD_URL.$row['lei']||trim((string)$row['legal_name'])===''){return null;}
        return $row;
    }

    public function secFundamentals(string $symbol):?array
    {
        $mapping=null;foreach($this->records('sec-issuers') as $record){if(($record['data']['symbol']??'')===$symbol){$mapping=$record['data'];break;}}
        if($mapping===null||!preg_match('/^[0-9]{10}$/D',(string)($mapping['cik']??''))){return null;}
        $q=$this->db->prepare('SELECT cik,issuer_name,fetched_at,source_name,source_url,facts_json FROM sec_company_facts WHERE symbol=? AND cik=? LIMIT 1');$q->execute([$symbol,$mapping['cik']]);$row=$q->fetch();if(!$row){return null;}
        $facts=json_decode($row['facts_json'],true);
        if(!is_array($facts)||($facts['cik']??'')!==$row['cik']||($facts['issuer']??'')!==$row['issuer_name']||strcasecmp(trim((string)($facts['issuer']??'')),trim((string)($mapping['issuer_name']??'')))!==0||($facts['source_name']??'')!==$row['source_name']||($facts['source_url']??'')!==$row['source_url']||$row['source_name']!=='SEC EDGAR XBRL Company Facts'||$row['source_url']!==\Quint\Automation\SecEdgarCompanyFacts::FACTS_URL.$row['cik'].'.json'||!filter_var($row['source_url'],FILTER_VALIDATE_URL)||parse_url($row['source_url'],PHP_URL_SCHEME)!=='https'){return null;}
        return ['facts'=>$facts,'fetched_at'=>$row['fetched_at'],'mapping_source_url'=>$mapping['mapping_source_url']??''];
    }

    public function markets(string $region):array
    {
        $rows=$this->group('markets','region',$region);
        foreach($rows as &$row){
            $row['quote']=null;
            if(!$this->marketSettings['enabled']||$this->marketSettings['provider']!=='ecb'||!\Quint\Automation\EcbMarketProvider::supported($row['data']['symbol'])){continue;}
            $q=$this->db->prepare('SELECT * FROM market_snapshots WHERE record_id=? AND observed_at<=UTC_TIMESTAMP() AND observed_at>=UTC_TIMESTAMP() - INTERVAL 7 DAY');$q->execute([$row['id']]);$quote=$q->fetch();
            if(!$quote||$quote['source_name']!==\Quint\Automation\EcbMarketProvider::SOURCE||!filter_var($quote['source_url'],FILTER_VALIDATE_URL)||parse_url($quote['source_url'],PHP_URL_SCHEME)!=='https'||trim($quote['source_name'])===''||!preg_match('/^[A-Z]{3,12}$/D',$quote['currency'])){continue;}
            $series=json_decode($quote['series_json'],true);
            if(!is_array($series)||count($series)<2||count($series)>1000){continue;}
            $last=0;$values=[];$valid=true;
            foreach($series as $point){
                if(!is_array($point)||!isset($point['time'],$point['value'])||!is_int($point['time'])||$point['time']<=$last||$point['time']>strtotime($quote['observed_at'].' UTC')||!is_numeric($point['value'])||!is_finite((float)$point['value'])){$valid=false;break;}
                $last=$point['time'];$values[]=(float)$point['value'];
            }
            if(!$valid){continue;}
            if($quote['currency']!==substr($row['data']['symbol'],4)||$quote['source_url']!==\Quint\Automation\EcbMarketProvider::URL){continue;}
            $quote['date_only']=true;$quote['values']=$values;$row['quote']=$quote;
        }
        unset($row);return $rows;
    }
}
