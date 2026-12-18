<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Automation\{FeedParser,HttpClient,SourceHealth,SourceCatalog,FinanceFilter,NewsQuality};
// Operator-only, read-only diagnostics. Never translates, publishes, changes rights or modifies sources.
try{
    $db=Database::connect(Storage::config());
    $feeds=[];
    foreach($db->query("SELECT id,payload FROM admin_records WHERE section='rss' ORDER BY id")->fetchAll() as $row){
        $source=json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR);
        $feeds['saved:'.$row['id']]=[$source['url']??'',false];
    }
    foreach(SourceCatalog::entries() as $key=>$entry){$feeds['catalog:'.$key]=[$entry['url'],true];}
    $checked=[];$failed=0;
    foreach($feeds as $key=>[$url,$catalog]){
        if(!isset($checked[$url])){
            $start=microtime(true);
            try{
                $items=FeedParser::parse((new HttpClient(microtime(true)+20))->request($url));
                $financial=0;$usable=0;
                foreach($items as $item){
                    if(FinanceFilter::matches($item['title'],$item['summary'])){
                        $financial++;if(NewsQuality::meaningful($item['title'],$item['summary'])){$usable++;}
                    }
                }
                $checked[$url]=['status'=>$items?'ok':'no_recent_items','recent'=>count($items),'financial'=>$financial,'meaningful_financial'=>$usable];
            }catch(Throwable $e){$checked[$url]=['status'=>'failed','diagnostic'=>SourceHealth::diagnostic($e)];}
            $checked[$url]['elapsed_ms']=(int)round((microtime(true)-$start)*1000);
        }
        $result=$checked[$url];if($result['status']==='failed'){$failed++;}
        // Do not expose configured query strings, raw content or provider errors.
        echo json_encode(['source'=>$key,'host'=>parse_url($url,PHP_URL_HOST),'utc'=>gmdate('c')]+$result,JSON_THROW_ON_ERROR).PHP_EOL;
    }
    exit($failed?1:0);
}catch(Throwable $e){fwrite(STDERR,"RSS audit unavailable. Check database configuration.\n");exit(2);}
