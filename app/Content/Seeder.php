<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Admin\Records;
use Quint\Admin\PageEditor;
use Quint\Admin\Settings;
final class Seeder
{
    public static function run(PDO $db,?string $origin=null,bool $withinTransaction=false):void
    {
        $data=json_decode((string)file_get_contents(dirname(__DIR__,2).'/database/site-content.json'),true,512,JSON_THROW_ON_ERROR);
        $q=$db->prepare('SELECT id,published FROM pages WHERE page_key=?');
        $pages=new PageEditor($db);$records=new Records($db);$settings=new Settings($db);
        foreach($data['pages'] as $p){
            $q->execute([$p['key']]);$old=$q->fetch();
            if($old){
                if($p['key']!=='home'||(int)$old['published']){continue;}
                $home=$pages->get((int)$old['id']);
                foreach($home['translations'] as $translation){if($translation['title']!==''||$translation['body']!==''){continue 2;}}
            }
            $pages->save($old?(int)$old['id']:0,['record_key'=>$p['key'],'enabled'=>'1','t'=>$p['t']],$withinTransaction);
        }
        foreach($data['records'] as $r){
            if($records->byKey($r['section'],$r['key'])){continue;}
            $records->save($r['section'],0,['record_key'=>$r['key'],'enabled'=>'1','sort_order'=>(string)$r['order'],'data'=>$r['data'],'t'=>$r['t']],$withinTransaction);
        }
        OfficeSeed::run($db,$withinTransaction);
        $identity=$settings->get('identity');if($identity['brand']===''){$settings->save('identity',$data['identity']+($origin===null?[]:['website'=>$origin]),[],$withinTransaction);}
        $seo=$settings->get('seo');if($seo['canonical']===''){$settings->save('seo',$origin===null?$data['seo']:['canonical'=>$origin,'indexable'=>0],[],$withinTransaction);}
        $db->exec("INSERT IGNORE INTO scheduled_jobs(job_key,interval_seconds,next_run) VALUES ('inquiries.notify',60,UTC_TIMESTAMP())");
    }
}
