<?php
declare(strict_types=1);
namespace Quint\Automation;

use PDO;
use Quint\Admin\Records;
use Quint\Core\Locale;

final class SourceCatalog
{
    // Official feed directory links checked 2026-12-16. Candidates only, never permission grants.
    public static function entries():array
    {
        return [
            'federal-reserve'=>['name'=>'Federal Reserve','url'=>'https://www.federalreserve.gov/feeds/press_all.xml','scope'=>'https://www.federalreserve.gov/newsevents/pressreleases/','directory'=>'https://www.federalreserve.gov/feeds/feeds.htm','policy'=>'https://www.federalreserve.gov/disclaimer.htm','review'=>'Review Board-authored text and third-party exclusions.','percent'=>0],
            'ecb'=>['name'=>'European Central Bank','url'=>'https://www.ecb.europa.eu/rss/press.html','scope'=>'https://www.ecb.europa.eu/press/','directory'=>'https://www.ecb.europa.eu/home/html/rss.en.html','policy'=>'https://www.ecb.europa.eu/services/using-our-site/disclaimer/html/index.en.html','review'=>'Review attribution, reproduction and translation conditions and exceptions.','percent'=>0],
            'bls'=>['name'=>'Bureau of Labor Statistics','url'=>'https://www.bls.gov/feed/bls_latest.rss','scope'=>'https://www.bls.gov/news.release/','directory'=>'https://www.bls.gov/help/hlp_rss.htm','policy'=>'https://www.bls.gov/opub/copyright-information.htm','review'=>'Review public-domain text, attribution and third-party exclusions.','percent'=>0],
            'bis'=>['name'=>'Bank for International Settlements','url'=>'https://www.bis.org/doclist/all_pressrels.rss','scope'=>'https://www.bis.org/','directory'=>'https://www.bis.org/rss','policy'=>'https://www.bis.org/about/terms-conditions','review'=>'Limited extracts: attribution, original link and unofficial translation notice. Other uses may need written permission.','percent'=>10],
            'sec'=>['name'=>'Securities and Exchange Commission','url'=>'https://www.sec.gov/news/pressreleases.rss','scope'=>'https://www.sec.gov/newsroom/press-releases/','directory'=>'https://www.sec.gov/newsroom/press-releases','policy'=>'https://www.sec.gov/about/webmaster-frequently-asked-questions','review'=>'Government-created text may be reused; review exclusions and automated access rules.','percent'=>0],
        ];
    }
    // Policy research, not an operator attestation or an individual publisher grant.
    public const REVIEW_DATE='2026-12-16';
    public static function preset(string $key):array
    {
        $entry=self::entries()[$key]??null;
        if(!$entry){throw new \InvalidArgumentException('Unknown catalog source.');}
        $notes=[
            'federal-reserve'=>'Board-authored public-domain text only unless otherwise marked. Credit the Board; exclude third-party material, seals and logos. No framing or implied affiliation.',
            'ecb'=>'Use only eligible ECB institutional text; attribute accurately, disclose excerpts and translations, and exclude signed works without express authorization and third-party material. Sold documents require free-source disclosure before payment and at access. No framing.',
            'bls'=>'BLS publications are public domain apart from previously copyrighted images. Credit BLS; exclude third-party material and preserve statistical meaning and corrections.',
            'bis'=>'Limited text extracts only: at most 400 words and 10% of the relevant publication, credit BIS and link to the original. Unofficial translations must disclose that BIS does not guarantee accuracy or completeness. Exclude third-party materials and Data Portal statistics (separate terms). Other uses require applicable permission. The observed-text percentage is a conservative technical cap, not a legal determination.',
            'sec'=>'SEC government-created text only; exclude third-party material and protected marks. Attribute SEC, avoid implied endorsement and respect automated access restrictions. Review translation and any item-specific restrictions before approval.'
        ];
        $notice=[
            'en'=>'Source: '.$entry['name'].'. Excerpt from the linked original; any translation is unofficial.',
            'fr'=>'Source : '.$entry['name'].'. Extrait de l’original accessible par le lien ; toute traduction est non officielle.',
            'de'=>'Quelle: '.$entry['name'].'. Auszug aus dem verlinkten Original; jede Übersetzung ist inoffiziell.',
            'nl'=>'Bron: '.$entry['name'].'. Fragment uit het gelinkte origineel; elke vertaling is onofficieel.'
        ];
        if($key==='bis'){
            $notice=[
                'en'=>'Source: BIS. The original content is available via the source link. This is not an official BIS translation; BIS does not guarantee accuracy or completeness.',
                'fr'=>'Source : BRI (BIS). Le contenu original est accessible par le lien source. Cette traduction n’est pas officielle ; la BRI ne garantit ni son exactitude ni son exhaustivité.',
                'de'=>'Quelle: BIZ (BIS). Der Originalinhalt ist über den Quellenlink verfügbar. Diese Übersetzung ist nicht offiziell; die BIZ übernimmt keine Gewähr für Richtigkeit oder Vollständigkeit.',
                'nl'=>'Bron: BIB (BIS). De oorspronkelijke inhoud is beschikbaar via de bronlink. Dit is geen officiële BIS-vertaling; BIS garandeert de juistheid of volledigheid niet.'
            ];
        }
        return ['policy'=>$entry['policy'],'notes'=>'Publisher policy reviewed '.self::REVIEW_DATE.'. '.$notes[$key].' Policy: '.$entry['policy'].'. Operator must review actual intended use and confirm permission; this preset is not an approval.','chars'=>600,'words'=>$key==='bis'?400:0,'percent'=>$entry['percent'],'notices'=>$notice];
    }
    public static function matchingKey(array $record):?string
    {
        foreach(self::entries() as $key=>$entry){
            if(($record['payload']['url']??'')===$entry['url']){return $key;}
        }
        return null;
    }
    private static function append(string $old,string $preset):string
    {
        return trim($old)===''?$preset:(strpos($old,$preset)!==false?$old:$old."\n\n".$preset);
    }
    private static function tighter(int $old,int $limit):int
    {
        return $old>0&&$limit>0?min($old,$limit):max($old,$limit);
    }
    // Explicit action; preserve identity, custom evidence and tighter limits. Never grant rights.
    public static function apply(PDO $db,int $id):int
    {
        $records=new Records($db);$db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $record=$records->get('rss',$id);
            $key=$record?self::matchingKey($record):null;
            if($key===null){throw new \InvalidArgumentException('Preset requires an exact official catalog feed URL.');}
            $preset=self::preset($key);$payload=$record['payload'];$translations=$record['translations'];
            $oldPolicy=$payload['license_url']??'';
            if($oldPolicy!==''&&$oldPolicy!==$preset['policy']){
                $payload['license_notes']=self::append($payload['license_notes']??'','Previous permission reference: '.$oldPolicy);
            }
            $payload['license_url']=$preset['policy'];
            $payload['license_notes']=self::append($payload['license_notes']??'',$preset['notes']);
            $payload['excerpt_chars']=(string)min((int)($payload['excerpt_chars']??600),$preset['chars']);
            $payload['excerpt_words']=(string)self::tighter((int)($payload['excerpt_words']??0),$preset['words']);
            $payload['excerpt_percent']=(string)self::tighter((int)($payload['excerpt_percent']??0),$preset['percent']);
            $payload['rights']='0';$payload['article_rights']='0';
            foreach(Locale::ALL as $locale){
                $translations[$locale]['license_notice']=self::append($translations[$locale]['license_notice']??'',$preset['notices'][$locale]);
            }
            $records->save('rss',$id,['record_key'=>$record['record_key'],'sort_order'=>(string)$record['sort_order'],'enabled'=>'0','data'=>$payload,'t'=>$translations],true);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
    public static function add(PDO $db,string $key):int
    {
        $entry=self::entries()[$key]??null;
        if(!$entry){throw new \InvalidArgumentException('Unknown catalog source.');}
        $records=new Records($db);
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $existing=$records->byKey('rss',$key);
            if($existing){
                if(($existing['payload']['url']??'')!==$entry['url']){throw new \InvalidArgumentException('Catalog key already exists with a different URL.');}
                $db->commit();return (int)$existing['id'];
            }
            foreach($db->query("SELECT id,payload FROM admin_records WHERE section='rss'")->fetchAll() as $row){
                $payload=json_decode($row['payload'],true);
                if(($payload['url']??'')===$entry['url']){$db->commit();return (int)$row['id'];}
            }
            $preset=self::preset($key);$titles=[];foreach(Locale::ALL as $locale){$titles[$locale]=['title'=>$entry['name'],'license_notice'=>$preset['notices'][$locale]];}
            $id=$records->save('rss',0,['record_key'=>$key,'enabled'=>'0','data'=>[
                'url'=>$entry['url'],'language'=>'en','category'=>$records->byKey('categories','markets')?'markets':'',
                'rights'=>'0','article_rights'=>'0','article_scope'=>$entry['scope'],'license_url'=>$entry['policy'],
                'license_notes'=>$preset['notes'],'excerpt_chars'=>(string)$preset['chars'],'excerpt_words'=>(string)$preset['words'],'excerpt_percent'=>(string)$preset['percent']
            ],'t'=>$titles],true);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
