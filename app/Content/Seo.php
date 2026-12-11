<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;
use Quint\Core\Locale;
use Quint\Admin\Settings;
final class Seo
{
    private PDO $db;
    public string $base;
    public bool $indexable;
    public function __construct(PDO $db)
    {
        $this->db=$db;$s=(new Settings($db))->get('seo');
        $url=rtrim((string)$s['canonical'],'/');
        $p=parse_url($url);
        $this->base=is_array($p)&&($p['scheme']??'')==='https'&&isset($p['host'])&&!isset($p['user'])&&!isset($p['pass'])&&!isset($p['query'])&&!isset($p['fragment'])&&empty($p['path'])?$url:'';
        $this->indexable=$this->base!==''&&(bool)$s['indexable'];
    }
    public function absolute(string $path):string{return $this->base.$path;}
    public function robots():void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo $this->indexable?"User-agent: *\nDisallow: /admin\nDisallow: /install\nDisallow: /form-submit\nSitemap: ".$this->base."/sitemap.xml\n":"User-agent: *\nDisallow: /\n";
    }
    public function sitemap():void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $x=static fn(string $v):string=>htmlspecialchars($v,ENT_XML1|ENT_QUOTES,'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
        if($this->indexable){
            $q=$this->db->query("SELECT p.id,t.locale,t.slug FROM pages p JOIN page_translations t ON p.id=t.page_id WHERE p.published=1 AND t.title<>'' ORDER BY p.id,t.locale");
            $groups=[];foreach($q->fetchAll() as $row){$groups[$row['id']][$row['locale']]=$row['slug'];}
            foreach(Locale::ALL as $locale){
                $site=new SiteData($this->db,$locale);
                foreach($site->news() as $row){$groups['news-'.$row['id']][$locale]='news/'.$row['text']['slug'];}
            }
            foreach($groups as $alts){foreach($alts as $locale=>$slug){
                echo '<url><loc>'.$x($this->absolute(Locale::url($locale,$slug))).'</loc>';
                foreach($alts as $l=>$s){echo '<xhtml:link rel="alternate" hreflang="'.$x(Locale::HTML[$l]).'" href="'.$x($this->absolute(Locale::url($l,$s))).'"/>';}
                if(isset($alts['en'])){echo '<xhtml:link rel="alternate" hreflang="x-default" href="'.$x($this->absolute(Locale::url('en',$alts['en']))).'"/>';}
                echo '</url>';
            }}
        }
        echo '</urlset>';
    }
}
