<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
use Quint\Automation\NewsDrafts;
use Quint\Core\Http;
use Quint\Security\Auth;
use Quint\Security\Session;

final class Panel
{
    private PDO $db;
    private Auth $auth;
    public function __construct(PDO $db,Auth $auth){$this->db=$db;$this->auth=$auth;}
    public function handle(string $path,string $method): void
    {
        if(!preg_match('#^/admin(?:/([a-z-]+)(?:/(new|[1-9][0-9]{0,17}))?)?$#D',$path,$m)){Http::fail(404);return;}
        $section=$m[1]??'dashboard';$target=$m[2]??'';$id=ctype_digit($target)?(int)$target:0;
        $records=Registry::records();$settings=Registry::settings();
        $permissions=['dashboard'=>'admin.access','pages'=>'content.manage','users'=>'users.manage','roles'=>'users.manage','callback'=>'inquiries.manage','contact'=>'inquiries.manage','audit'=>'audit.view','automation'=>'settings.manage','site-maintenance'=>'settings.manage'];
        foreach($records+$settings as $key=>$def){$permissions[$key]=$def[1];}
        if(!isset($permissions[$section])){Http::fail(404);return;}
        if(!$this->auth->can($permissions[$section])){Http::fail(403);return;}
        if(($section==='dashboard'||$section==='audit'||$section==='automation'||$section==='site-maintenance'||isset($settings[$section]))&&$target!==''){Http::fail(404);return;}
        if(in_array($section,['callback','contact'],true)&&$target==='new'){Http::fail(404);return;}
        $error='';$notice='';
        if($method==='POST'){
            if(!Session::valid(Http::post('csrf'))){Http::fail(403);return;}
            try{
                $result=$this->mutate($section,$target,$id);
                if($result===null){return;}
                Http::redirect($result);return;
            }catch(\InvalidArgumentException $e){http_response_code(400);$error=$e->getMessage();}
            catch(\PDOException $e){http_response_code(409);$error='The change could not be saved. Check duplicate keys, links and concurrent updates.';}
            catch(\Throwable $e){error_log('Admin operation failed: '.get_class($e).' at '.basename($e->getFile()).':'.$e->getLine());http_response_code(500);$error='The operation could not be completed. Check the configuration.';}
        }
        $this->render($section,$target,$id,$permissions,$error,$notice);
    }
    private function mutate(string $section,string $target,int $id): ?string
    {
        $action=Http::post('action');$path='/admin/'.$section;
        if(in_array($section,['research','fundamentals'],true)&&$action==='find-evidence'){
            $input=is_array($_POST['data']??null)?$_POST['data']:[];
            $symbol=is_string($input['symbol']??null)?$input['symbol']:'';
            if(!$this->auth->consume('research-evidence',(string)$_SESSION['uid'],8)){throw new \InvalidArgumentException('Evidence discovery rate limit reached.');}
            $items=ResearchEvidence::findDocuments($symbol);
            $evidenceKey=$section.':'.($id?:'new');
            $definition=Registry::records()[$section];
            $draft=['payload'=>[],'translations'=>[],'record_key'=>is_string($_POST['record_key']??null)?$_POST['record_key']:'','sort_order'=>is_string($_POST['sort_order']??null)?$_POST['sort_order']:'0','enabled'=>is_string($_POST['enabled']??null)?$_POST['enabled']:'0'];
            foreach($definition[2] as $name=>$field){if(is_scalar($input[$name]??null)){$draft['payload'][$name]=(string)$input[$name];}}
            $submittedTranslations=is_array($_POST['t']??null)?$_POST['t']:[];
            foreach(\Quint\Core\Locale::ALL as $locale){foreach($definition[3] as $name=>$field){if(is_string($submittedTranslations[$locale][$name]??null)){$draft['translations'][$locale][$name]=$submittedTranslations[$locale][$name];}}}
            $_SESSION['research_evidence_draft'][$evidenceKey]=$draft;
            $_SESSION['research_evidence'][$evidenceKey]=['symbol'=>$symbol,'items'=>$items];
            return $path.'/'.($target!==''?$target:'new').'?evidence=found';
        }
        if($section==='offices'&&$target===''&&$action==='import-offices'){
            \Quint\Content\OfficeSeed::run($this->db);
            return $path.'?saved=1';
        }
        if($section==='rss'&&$target===''&&$action==='catalog-add'){
            $newId=\Quint\Automation\SourceCatalog::add($this->db,Http::post('catalog_key'));
            return $path.'/'.$newId.'?saved=1';
        }
        if($section==='rss'&&$id&&$action==='catalog-preset'){
            if(Http::post('confirm_reset')!=='1'){throw new \InvalidArgumentException('Confirm that applying a preset disables this source and clears both permissions.');}
            \Quint\Automation\SourceCatalog::apply($this->db,$id);
            unset($_SESSION['rss_probe']);
            return $path.'/'.$id.'?saved=1';
        }
        if($section==='rss'&&$id&&$action==='probe'){
            if(!$this->auth->consume('rss-probe',(string)$_SESSION['uid'],5)){throw new \InvalidArgumentException('Feed test rate limit reached.');}
            $result=\Quint\Automation\SourceHealth::probe($this->db,$id);
            Audit::log($this->db,'test','rss',(string)$id);
            $_SESSION['rss_probe']=['id'=>$id,'result'=>$result];
            return $path.'/'.$id;
        }
        if($section==='automation'&&$action==='install-news-drafts'){
            try{NewsDrafts::installMissing($this->db);}
            catch(\Throwable $e){throw new \InvalidArgumentException('Draft storage could not be prepared. Ask the server administrator to run php bin/migrate-admin.php.');}
            Audit::log($this->db,'install','automation','rss_translation_drafts');
            return $path.'?saved=1';
        }
        if($section==='automation'&&$action==='run-news'&&!NewsDrafts::available($this->db)){
            throw new \InvalidArgumentException('Prepare translation draft storage before importing news.');
        }
        if($section==='automation'&&$action==='reset-news-quota'){
            throw new \InvalidArgumentException('The daily article limit has been removed; translation quotas are not resettable.');
        }
        if($section==='automation'&&$action==='review-news'){
            $_SESSION['news_review_count']=\Quint\Automation\NewsQuality::review($this->db);
            return $path;
        }
        if($section==='automation'&&$action==='run-news'){
            Audit::log($this->db,'run','automation','rss.import');
            $uid=$_SESSION['uid']??null;$csrf=Http::post('csrf');$sid=session_id();
            if((!is_int($uid)&&!is_string($uid))||$sid===''||!session_write_close()){throw new \RuntimeException('Cannot release session');}
            try{
                $before=(new \Quint\Automation\NewsImporter($this->db))->countToday();
                $result=\Quint\Automation\NewsRunner::manual($this->db,null,$reason);
                $after=(new \Quint\Automation\NewsImporter($this->db))->countToday();
                $notice=['status'=>$result,'reason'=>$reason,'count'=>max(0,$after-$before)];
                if(Http::post('mode')==='background'){
                    $stats=\Quint\Automation\NewsDailyQuota::stats($this->db);
                    $provider=(new Settings($this->db))->get('translation')['provider'];
                    $usage=$provider==='mymemory'?\Quint\Automation\MyMemoryTranslator::usage($this->db):
                        (int)$this->db->query("SELECT reserved_chars FROM translation_usage WHERE month_key=DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m')")->fetchColumn();
                    $background=['status'=>$result,'message'=>NewsNotice::message($notice),'count'=>$notice['count'],
                        'used'=>$stats['used'],'pending'=>$stats['pending'],'usage'=>number_format($usage)];
                }
            }finally{
                // Reload current state; never overwrite a concurrent logout or login with a stale session snapshot.
                if(!session_start(['use_cookies'=>false])||session_id()!==$sid||($_SESSION['uid']??null)!==$uid||!Session::valid($csrf)){
                    if(session_status()===PHP_SESSION_ACTIVE){session_write_close();}
                    Http::fail(403);return null;
                }
            }
            if(isset($background)){
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
                echo json_encode($background,JSON_THROW_ON_ERROR);
                return null;
            }
            $_SESSION['news_run_notice']=$notice;
            return $path;
        }
        if($section==='site-maintenance'){
            if($action==='origin'){SiteMaintenance::changeOrigin($this->db,Http::post('origin'));return $path.'?saved=1';}
            if($action==='seed'){SiteMaintenance::seed($this->db);return $path.'?saved=1';}
            Http::fail(405);return null;
        }
        if($section==='market-settings'&&$action==='enable-ecb'){FreeMarketSetup::enable($this->db);return $path.'?saved=1';}
        if($section==='market-settings'&&$action==='refresh-ecb'){
            $settings=(new Settings($this->db))->get('market-settings');
            if(!$settings['enabled']||$settings['provider']!=='ecb'){throw new \InvalidArgumentException('Enable ECB first.');}
            if(!$this->auth->consume('market-refresh',(string)$_SESSION['uid'],5)){throw new \InvalidArgumentException('Refresh rate limit reached.');}
            \Quint\Automation\MarketJob::refreshEcb($this->db);return $path.'?saved=1';
        }
        if(isset(Registry::settings()[$section])){
            if($section==='equity-data-settings'&&$action==='refresh-equity'){
                $settings=(new Settings($this->db))->get('equity-data-settings',true);
                if(!$settings['enabled']||!$settings['external_display_authorized']||$settings['provider']!=='twelve_data'||trim((string)$settings['api_key'])===''){
                    throw new \InvalidArgumentException('Save the provider API key, enable the data adapter and confirm external display rights before refreshing.');
                }
                $symbol=strtoupper(trim(Http::post('symbol')));
                if(!\Quint\Content\EuropeanSecurityMaster::listingByCatalogSymbol($symbol)){
                    throw new \InvalidArgumentException('Enter an exchange-qualified symbol from the 796-share catalogue, for example EURONEXT:ACOMO.');
                }
                if(!$this->auth->consume('equity-data-refresh',(string)$_SESSION['uid'],5)){
                    throw new \InvalidArgumentException('Manual equity refresh rate limit reached. Try again later.');
                }
                $result=\Quint\Automation\EquityDataJob::run($this->db,null,$symbol,true);
                Audit::log($this->db,'refresh','equity-data',$symbol.':'.$result);
                return $path.'?refresh='.rawurlencode($result);
            }
            if($action==='save'){
                $input=is_array($_POST['data']??null)?$_POST['data']:[];$clear=is_array($_POST['clear']??null)?$_POST['clear']:[];
                if(in_array($section,['news-settings','equity-data-settings'],true)){
                    $this->db->beginTransaction();
                    try{(new Settings($this->db))->save($section,$input,$clear,true);\Quint\Automation\Setup::sync($this->db);$this->db->commit();}
                    catch(\Throwable $e){$this->db->rollBack();throw $e;}
                }else{(new Settings($this->db))->save($section,$input,$clear);}
                return $path.'?saved=1';
            }
            if($section==='identity'&&$action==='upload'){Media::upload($this->db,Http::post('slot'),is_array($_FILES['image']??null)?$_FILES['image']:[]);return $path.'?saved=1';}
            if($section==='smtp'&&$action==='test'){
                if(!$this->auth->consume('smtp-test',(string)$_SESSION['uid'],5)){throw new \InvalidArgumentException('Test email rate limit reached.');}
                Mail::send((new Settings($this->db))->get('smtp',true),Http::post('recipient'),'Quint SMTP connection test','The SMTP test message was sent using your saved settings.');
                Audit::log($this->db,'test','smtp','connection');return $path.'?saved=1';
            }
            Http::fail(405);return null;
        }
        if($section==='dashboard'||$section==='audit'||$section==='automation'||$section==='site-maintenance'||$target===''){Http::fail(405);return null;}
        if(in_array($section,['callback','contact'],true)){
            if(!$id){Http::fail(404);return null;}
            (new Inquiries($this->db))->change($section,$id,$action,Http::post('status'));
            return $action==='delete'?$path.'?saved=1':$path.'/'.$id.'?saved=1';
        }
        if(!in_array($action,['save','delete'],true)||($action==='delete'&&!$id)){Http::fail(405);return null;}
        $repo=$section==='pages'?new PageEditor($this->db):($section==='users'?new Accounts($this->db):($section==='roles'?new Roles($this->db):new Records($this->db)));
        if($action==='delete'){
            if($repo instanceof Records){$repo->delete($section,$id);}else{$repo->delete($id);}
            return $path.'?saved=1';
        }
        $id=$repo instanceof Records?$repo->save($section,$id,$_POST):$repo->save($id,$_POST);
        if(in_array($section,['research','fundamentals'],true)){unset($_SESSION['research_evidence'][$section.':'.($target?:'new')],$_SESSION['research_evidence_draft'][$section.':'.($target?:'new')]);}
        return $path.'/'.$id.'?saved=1';
    }
    private function render(string $section,string $target,int $id,array $permissions,string $error,string $notice): void
    {
        $defs=Registry::records()+Registry::settings();
        $labels=['dashboard'=>'Dashboard','pages'=>'Pages','users'=>'Users','roles'=>'Roles & permissions','callback'=>'Callback requests','contact'=>'Contact messages','audit'=>'Audit log','automation'=>'Automation status','site-maintenance'=>'Site setup & migration'];
        foreach($defs as $key=>$def){$labels[$key]=$def[0];}
        $nav=[];foreach($labels as $key=>$label){if($this->auth->can($permissions[$key])){$nav[$key]=$label;}}
        $p=filter_var($_GET['p']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        $page=$p===false?1:$p;$offset=($page-1)*50;
        $data=['title'=>$labels[$section],'section'=>$section,'nav'=>$nav,'error'=>$error,'notice'=>($_GET['saved']??'')==='1'&&$error===''?'Saved successfully.':$notice,'page'=>$page,'target'=>$target,'id'=>$id];
        if(in_array($section,['rss','automation','news-settings','news'],true)){
            $data['draft_storage_missing']=!NewsDrafts::available($this->db);
        }
        if($section==='dashboard'){$data['screen']='dashboard';$data['cards']=Dashboard::data($this->db,$this->auth);}
        elseif(isset(Registry::settings()[$section])){$data['screen']='settings';$data['fields']=$defs[$section][2];$data['values']=(new Settings($this->db))->get($section);if($section==='privacy-preferences'){$data['receipts']=\Quint\PublicSite\CookieConsent::recent($this->db);}}
        elseif($section==='site-maintenance'){
            $data['screen']='site-maintenance';$data['origin']=(new Settings($this->db))->get('seo')['canonical'];
            $data['detected']=\Quint\Install\Requirements::detectedOrigin();$data['checks']=\Quint\Install\Requirements::checks();
            $data['cron_path']=dirname(__DIR__,2).'/bin/scheduler.php';
        }
        elseif($section==='automation'){
            $data['screen']='automation';
            $data['news_review_count']=$_SESSION['news_review_count']??null;unset($_SESSION['news_review_count']);
            $data['news_settings']=(new Settings($this->db))->get('news-settings');
            $data['news_run_notice']=$_SESSION['news_run_notice']??null;unset($_SESSION['news_run_notice']);
            $data['news_runs']=$this->db->query("SELECT started_at,finished_at,status FROM job_runs WHERE job_key='rss.import' ORDER BY id DESC LIMIT 10")->fetchAll();
            $data['last_news_success']=$this->db->query("SELECT MAX(finished_at) FROM job_runs WHERE job_key='rss.import' AND status='success'")->fetchColumn();
            $data['jobs']=$this->db->query('SELECT job_key,enabled,interval_seconds,next_run,last_status FROM scheduled_jobs ORDER BY job_key')->fetchAll();
            $data['events']=$this->db->query('SELECT component,event_code,created_at FROM automation_events ORDER BY id DESC LIMIT 50')->fetchAll();
            $q=$this->db->prepare('SELECT reserved_chars FROM translation_usage WHERE month_key=?');$q->execute([gmdate('Y-m')]);$data['usage']=(int)$q->fetchColumn();
            $translation=(new Settings($this->db))->get('translation');$data['quota']=$translation['monthly_limit'];$data['translation_provider']=$translation['provider'];
            if($translation['provider']==='mymemory'){$data['usage']=\Quint\Automation\MyMemoryTranslator::usage($this->db);$data['quota']=\Quint\Automation\MyMemoryTranslator::dailyLimit($translation);}
            $data['news_quota']=\Quint\Automation\NewsDailyQuota::stats($this->db,!$data['draft_storage_missing']);$data['imports']=$data['news_quota']['used'];
            $data['notifications']=$this->db->query('SELECT status,COUNT(*) AS total FROM inquiry_notifications GROUP BY status')->fetchAll();
        }
        elseif($section==='audit'){
            $data['screen']='audit';$data['rows']=$this->db->query('SELECT id,actor_id,action,resource,resource_id,created_at FROM audit_log ORDER BY id DESC LIMIT 50 OFFSET '.$offset)->fetchAll();$data['total']=(int)$this->db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
        }
        elseif(in_array($section,['callback','contact'],true)){
            $repo=new Inquiries($this->db);
            $data['screen']=$target===''?'inquiries':'inquiry';
            if($target===''){$data['rows']=$repo->all($section,$offset);$data['total']=$repo->count($section);}else{$data['record']=$repo->get($section,$id);if(!$data['record']){Http::fail(404);return;}}
        }
        else{
            $repo=$section==='pages'?new PageEditor($this->db):($section==='users'?new Accounts($this->db):($section==='roles'?new Roles($this->db):new Records($this->db)));
            $data['screen']=$target===''?'list':($section==='users'?'user':($section==='roles'?'role':'editor'));
            if($target===''){$data['rows']=$repo instanceof Records?$repo->all($section,$offset):$repo->all($offset);$data['total']=$repo instanceof Records?$repo->count($section):$repo->count();}
            else{
                $data['record']=$id?($repo instanceof Records?$repo->get($section,$id):$repo->get($id)):[];
                if($id&&!$data['record']){Http::fail(404);return;}
                if($section==='users'){$data['roles']=$repo->roles();}
                elseif($section==='roles'){} 
                elseif($section==='pages'){$data['common']=[];$data['localized']=['slug'=>['Localized URL slug','text'],'title'=>['Page title','text'],'body'=>['Page content (plain text)','textarea'],'seo_title'=>['SEO title','text'],'seo_description'=>['SEO description','textarea']];}
                else{$data['common']=$defs[$section][2];$data['localized']=$defs[$section][3];}
            }
            if($section==='news'){
                $data['translation_drafts']=$data['draft_storage_missing']?[]:array_fill_keys((new \Quint\Automation\NewsDrafts($this->db))->pending(),true);
            }
            if($section==='offices'&&$target===''){$data['offices_seeded']=\Quint\Content\OfficeSeed::imported($this->db);}
            if($section==='rss'){
                if($target===''){
                    $data['catalog']=\Quint\Automation\SourceCatalog::entries();
                    $data['source_health']=[];
                    foreach($data['rows'] as $row){$source=$repo->get('rss',(int)$row['id']);if($source){$data['source_health'][(int)$row['id']]=\Quint\Automation\SourceHealth::status($this->db,(int)$row['id'],$source['payload'],!$data['draft_storage_missing']);}}
                }elseif($id){
                    $data['preset_key']=\Quint\Automation\SourceCatalog::matchingKey($data['record']);
                    $data['source_health']=\Quint\Automation\SourceHealth::status($this->db,$id,$data['record']['payload'],!$data['draft_storage_missing']);
                    $probe=$_SESSION['rss_probe']??[];unset($_SESSION['rss_probe']);
                    if(($probe['id']??0)===$id&&($probe['result']['fingerprint']??'')===\Quint\Automation\SourceHealth::fingerprint($data['record']['payload'])){$data['probe']=$probe['result'];}
                }
            }
            // Restore only known scalar RSS fields from the failed request, never persist them or
            // use unsaved values for health checks or preset matching.
            if($section==='rss'&&$target!==''&&$error!==''&&Http::post('action')==='save'){
                $draft=$data['record'];$draft['payload']=$draft['payload']??[];$draft['translations']=$draft['translations']??[];
                foreach(['record_key','sort_order','enabled'] as $name){
                    if(is_string($_POST[$name]??null)&&($name!=='record_key'||!$id)){$draft[$name]=$_POST[$name];}
                }
                foreach($data['common'] as $name=>$field){
                    if(is_string($_POST['data'][$name]??null)){$draft['payload'][$name]=$_POST['data'][$name];}
                }
                foreach(\Quint\Core\Locale::ALL as $locale){
                    foreach($data['localized'] as $name=>$field){
                        if(is_string($_POST['t'][$locale][$name]??null)){$draft['translations'][$locale][$name]=$_POST['t'][$locale][$name];}
                    }
                }
                $data['record']=$draft;$data['unsaved_rss']=true;unset($data['probe']);
            }
            if($section==='users'&&$target===''){$data['roles_matrix']=$repo->permissions();}
        }
        if(in_array($section,['research','fundamentals'],true)){
            $evidenceKey=$section.':'.($id?:'new');
            $stored=$_SESSION['research_evidence'][$evidenceKey]??[];
            $draft=$_SESSION['research_evidence_draft'][$evidenceKey]??[];
            if($target!==''&&$draft){
                $current=$data['record']??[];
                $current['payload']=array_merge($current['payload']??[],$draft['payload']??[]);
                $current['translations']=array_replace_recursive($current['translations']??[],$draft['translations']??[]);
                foreach(['record_key','sort_order','enabled'] as $field){if(array_key_exists($field,$draft)){$current[$field]=$draft[$field];}}
                $data['record']=$current;
            }
            $selectedSymbol=(string)($data['record']['payload']['symbol']??($_POST['data']['symbol']??($stored['symbol']??'')));
            if($selectedSymbol!==''&&$selectedSymbol===($stored['symbol']??'')){$data['evidence_candidates']=$stored['items']??[];$data['evidence_symbol']=$selectedSymbol;}
            elseif(($_GET['evidence']??'')==='found'){$data['evidence_candidates']=[];$data['evidence_symbol']=$stored['symbol']??'';}
        }
        PanelView::render($data);
    }
}

