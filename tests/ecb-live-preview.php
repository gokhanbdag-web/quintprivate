<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||strpos((string)realpath((string)getenv('QUINT_STORAGE_DIR')),sys_get_temp_dir().DIRECTORY_SEPARATOR)!==0){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Admin\{Settings,FreeMarketSetup};
use Quint\Automation\MarketJob;
use Quint\Content\SiteData;
$db=Database::connect(Storage::config());
FreeMarketSetup::enable($db);
$db->exec('DELETE FROM automation_cache');
MarketJob::refreshEcb($db);
foreach(['en','fr','de','nl'] as $locale){
    $rows=(new SiteData($db,$locale))->markets('overview');
    $rows=array_values(array_filter($rows,static fn(array $row):bool=>$row['data']['kind']==='currency'));
    if(count($rows)!==3){throw new RuntimeException('Expected three currency cards');}
    foreach($rows as $row){
        if(!$row['quote']||$row['quote']['source_name']!=='ECB statistics'||count($row['quote']['values'])<2){throw new RuntimeException('Missing genuine ECB chart data');}
    }
}
echo "Live ECB charts ready in four languages for visual acceptance\n";
