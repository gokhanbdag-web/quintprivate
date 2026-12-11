<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap.php';
try{
    $db=\Quint\Core\Database::connect(\Quint\Core\Storage::config());
    $lock='quint-seed-'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,40);
    $q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1){throw new RuntimeException('Seed locked.');}
    try{\Quint\Content\Seeder::run($db);}finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
    echo "Site content import finished. Existing edited records were preserved.\n";
}catch(Throwable $e){fwrite(STDERR,"Site content import failed. Check schema and existing content keys.\n");exit(1);}
