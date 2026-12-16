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
            'bis'=>['name'=>'Bank for International Settlements','url'=>'https://www.bis.org/doclist/all_pressrels.rss','scope'=>'https://www.bis.org/','directory'=>'https://www.bis.org/rss','policy'=>'https://www.bis.org/about/legal/permission-request','review'=>'Obtain applicable written reuse and translation permission. Review all grant conditions; the provisional 10% cap is not permission.','percent'=>10],
            'sec'=>['name'=>'Securities and Exchange Commission','url'=>'https://www.sec.gov/news/pressreleases.rss','scope'=>'https://www.sec.gov/newsroom/press-releases/','directory'=>'https://www.sec.gov/newsroom/press-releases','policy'=>'https://www.sec.gov/newsroom/press-releases','review'=>'Verify rights for the particular SEC-authored material and obtain any required permission. The directory is not a license.','percent'=>0],
        ];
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
            $titles=[];foreach(Locale::ALL as $locale){$titles[$locale]=['title'=>$entry['name']];}
            $id=$records->save('rss',0,['record_key'=>$key,'enabled'=>'0','data'=>[
                'url'=>$entry['url'],'language'=>'en','category'=>$records->byKey('categories','markets')?'markets':'',
                'rights'=>'0','article_rights'=>'0','article_scope'=>$entry['scope'],'license_url'=>$entry['policy'],
                'license_notes'=>'','excerpt_chars'=>'600','excerpt_words'=>'0','excerpt_percent'=>(string)$entry['percent']
            ],'t'=>$titles],true);
            $db->commit();return $id;
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
