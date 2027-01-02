<?php
declare(strict_types=1);
namespace Quint\Http;
use PDO;
use Quint\Content\Pages;
use Quint\Content\SiteData;
use Quint\Content\Seo;
use Quint\Core\Http;
use Quint\Core\Locale;
use Quint\Security\Session;
use Quint\Security\FormCaptcha;
use Quint\PublicSite\InquiryService;

final class SiteController
{
    private PDO $db;
    public function __construct(PDO $db){$this->db=$db;}
    public function handle(string $path,string $method):void
    {
        if($path==='/theme.css'){if($method!=='GET'){Http::fail(405);return;}\Quint\Content\Theme::serve($this->db);return;}
        $seo=new Seo($this->db);
        if($method==='GET'){\Quint\Content\FeaturePages::ensure($this->db);}
        if($path==='/robots.txt'||$path==='/sitemap.xml'){
            if($method!=='GET'){Http::fail(405);return;}
            if($path==='/robots.txt'){$seo->robots();}else{$seo->sitemap();}return;
        }
        if($path==='/privacy-preference'){
            if($method!=='POST'){Http::fail(405);return;}
            if(!Session::valid(Http::post('csrf'))){Http::fail(403);return;}
            $now=time();$attempt=$_SESSION['privacy_attempt']??[0,0];
            if($attempt[0]<$now-60){$attempt=[$now,0];}
            if($attempt[1]>=30){Http::fail(429);return;}
            $_SESSION['privacy_attempt']=[$attempt[0],$attempt[1]+1];
            try{
                $result=\Quint\PublicSite\CookieConsent::record($this->db,Http::post('locale'),Http::post('version'),Http::post('external'),Http::post('previous'));
                header('Content-Type: application/json; charset=utf-8');echo json_encode($result,JSON_THROW_ON_ERROR);
            }catch(\InvalidArgumentException $e){Http::fail(400);}catch(\Throwable $e){Http::fail(503);}
            return;
        }
        if($method==='POST'){
            if(!preg_match('#^/(?:((?:fr|de|nl))/)?form-submit/(contact|callback)$#D',$path,$m)){Http::fail(405);return;}
            $locale=$m[1]?:'en';$kind=$m[2];
            $site=new SiteData($this->db,$locale);
            $target=$site->pageUrl('contact');
            if($target===''||empty($site->forms[$kind.'_enabled'])||!$site->formsAvailable()){Http::fail(404);return;}
            if(!Session::valid(Http::post('csrf'))){Http::fail(403);return;}
            if (FormCaptcha::verify($kind, $locale, Http::post('captcha_id'), Http::post('captcha_answer'))) {
                try{(new InquiryService($this->db))->submit($kind,$locale,$_POST,(string)($_SERVER['REMOTE_ADDR']??'unknown'));$_SESSION['form_notice']='success';}
                catch(\InvalidArgumentException $e){$_SESSION['form_notice']='invalid';}
                catch(\OverflowException $e){Http::fail(429);return;}
                catch(\Throwable $e){$_SESSION['form_notice']='error';}
                Http::redirect($target.'#'.$kind);return;
            }
            // Re-render this request only. No contact details are saved in the session.
            http_response_code(422);
            $captchaError = $kind;
            $path = $target;
        }
        [$locale,$slug]=Locale::resolve($path);
        if($slug===null){Http::fail(404);return;}
        if ($slug === '') { \Quint\Content\HomepageUpgrade::ensure($this->db); }
        $pages=new Pages($this->db);
        $site=new SiteData($this->db,$locale);
        $article=null;
        if(strpos($slug,'news/')===0){
            $article=$site->article(substr($slug,5));
            if(!$article){Http::fail(404);return;}
            $text=$article['text'];$page=['id'=>$article['id'],'page_key'=>'news-article','slug'=>$slug,'title'=>$text['title'],'body'=>$text['body'],'seo_title'=>$text['seo_title'],'seo_description'=>$text['seo_description']];
        }else{$page=$pages->published($locale,$slug);}
        if(!$page){
            $q=$this->db->prepare('SELECT t.slug FROM page_redirects r JOIN pages p ON p.id=r.page_id AND p.published=1 JOIN page_translations t ON t.page_id=p.id AND t.locale=r.locale WHERE r.locale=? AND r.old_slug=?');
            $q->execute([$locale,$slug]);$next=$q->fetchColumn();
            if($next!==false&&$next!==$slug){header('Location: '.Locale::url($locale,$next),true,301);return;}
            Http::fail(404);return;
        }
        if($path==='/en'||strpos($path,'/en/')===0){header('Location: '.Locale::url('en',$slug),true,301);return;}
        $alternatives=$article?$site->articleAlternatives($article['id']):$pages->alternatives((int)$page['id']);
        $notice=$_SESSION['form_notice']??'';unset($_SESSION['form_notice']);
        $csrf=Session::token();$e=[Http::class,'escape'];$language=Locale::HTML[$locale];
        header('Content-Type: text/html; charset=utf-8');
        if(!$seo->indexable){header('X-Robots-Tag: noindex, nofollow');}
        Http::headers();
        require dirname(__DIR__).'/Views/site/layout.php';
        $prioritySymbol = $page['page_key'] === 'stock-analysis' && is_string($_GET['symbol'] ?? null) ? strtoupper(trim($_GET['symbol'])) : null;
        \Quint\Automation\GleifIssuerDirectoryRunner::afterPage($this->db, $prioritySymbol);
        if(in_array($page['page_key'],['home','news'],true)){\Quint\Automation\NewsRunner::afterPage($this->db);}
    }
}
