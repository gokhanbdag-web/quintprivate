<?php
declare(strict_types=1);
namespace Quint\Admin;
use PDO;
use Quint\Content\Seeder;
use Quint\Install\Requirements;
final class SiteMaintenance
{
    public static function changeOrigin(PDO $db,string $origin):void
    {
        $origin=Requirements::origin($origin);
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $settings=new Settings($db);
            $settings->save('identity',['website'=>$origin],[],true);
            $settings->save('seo',['canonical'=>$origin,'indexable'=>0],[],true);
            Audit::log($db,'change','site-origin','canonical');
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
    public static function seed(PDO $db):void
    {
        $db->beginTransaction();
        try{
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            $origin=(new Settings($db))->get('seo')['canonical'];
            if($origin===''){throw new \InvalidArgumentException('Save the site address first.');}
            Seeder::run($db,Requirements::origin($origin),true);
            Audit::log($db,'seed','site','missing-content');$db->commit();
        }catch(\Throwable $e){if($db->inTransaction()){$db->rollBack();}throw $e;}
    }
}
