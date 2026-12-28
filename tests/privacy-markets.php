<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Quint\Core\{Database,Storage};
use Quint\Content\{SiteData,PrivacyMarketSeed,EuropeanMarkets};
use Quint\Admin\Records;
$db=Database::connect(Storage::config());$repo=new Records($db);
function privacyCheck(bool $ok,string $message):void{if(!$ok){throw new RuntimeException($message);}}
foreach(['en','fr','de','nl'] as $locale){
    $site=new SiteData($db,$locale);
    privacyCheck(count(EuropeanMarkets::tickerStocks($site))===40,'Stock catalogue '.$locale);
    privacyCheck(count($site->records('legal'))>=7,'Legal sections '.$locale);
    foreach(['title','intro','reject','accept','preferences','necessary','external','external-info','save','notice'] as $key){privacyCheck($site->label('form.privacy-'.$key)!=='','Missing '.$key.' '.$locale);}
    privacyCheck($site->records('exchange-logos')===[],'Unapproved logo must not appear');
}
privacyCheck($repo->count('exchange-logos')===14,'Exchange entries');
$row=$repo->byKey('stock-ticker','euronext-asml');
privacyCheck($row!==null,'Stock seed missing');
$repo->save('stock-ticker',(int)$row['id'],['record_key'=>$row['record_key'],'enabled'=>'0','sort_order'=>'73','data'=>$row['payload'],'t'=>$row['translations']]);
PrivacyMarketSeed::ensure($db);
$saved=$repo->byKey('stock-ticker','euronext-asml');
privacyCheck((int)$saved['enabled']===0&&(int)$saved['sort_order']===73,'Existing stock edit overwritten');
privacyCheck(count(EuropeanMarkets::tickerStocks(new SiteData($db,'en')))===39,'Disabled stock visible');
$repo->delete('stock-ticker',(int)$row['id']);
PrivacyMarketSeed::ensure($db);
privacyCheck($repo->byKey('stock-ticker','euronext-asml')===null,'Deleted stock restored');
// Restore only the isolated test fixture for later browser coverage.
$repo->save('stock-ticker',0,['record_key'=>$row['record_key'],'enabled'=>'1','sort_order'=>'0','data'=>$row['payload'],'t'=>$row['translations']]);
$bad=false;try{$repo->save('exchange-logos',0,['record_key'=>'invalid-logo','enabled'=>'1','data'=>['image'=>'https://example.test/logo.svg','rights'=>'1'],'t'=>array_fill_keys(['en','fr','de','nl'],['title'=>'Invalid'])]);}catch(InvalidArgumentException $e){$bad=true;}
privacyCheck($bad,'Remote logo should be rejected');
\Quint\PublicSite\CookieConsent::ensureSchema($db);
$previous='';$version=(string)(new SiteData($db,'en'))->privacyPreferences['version'];
privacyCheck((int)$version>=2,'Privacy policy version not upgraded');
foreach(['en','fr','de','nl'] as $locale){
    $decision=\Quint\PublicSite\CookieConsent::record($db,$locale,$version,'1',$previous);
    privacyCheck($decision['external']&&strlen($decision['receipt'])===64,'Accepted receipt');
    $withdraw=\Quint\PublicSite\CookieConsent::record($db,$locale,$version,'0',$decision['receipt']);
    privacyCheck(!$withdraw['external'],'Withdrawal receipt');
    $q=$db->prepare('SELECT previous_receipt_id,locale,external_allowed,choice_scope,notice_sha256 FROM cookie_consent_receipts WHERE receipt_id=?');$q->execute([$withdraw['receipt']]);$saved=$q->fetch();
    privacyCheck($saved['previous_receipt_id']===$decision['receipt']&&$saved['locale']===$locale&&$saved['choice_scope']==='optional_cookies'&&(int)$saved['external_allowed']===0&&strlen($saved['notice_sha256'])===64,'Central receipt link and policy snapshot');
    $previous=$withdraw['receipt'];
}
$bad=false;try{\Quint\PublicSite\CookieConsent::record($db,'en','999','1','');}catch(InvalidArgumentException $e){$bad=true;}
privacyCheck($bad,'Old or forged policy version accepted');
echo "Central cookie receipt acceptance passed: four languages, accept, reject, withdrawal, policy version, linked records.\n";
echo "Privacy and market seed acceptance passed: four languages, 40 stocks, existing edits, no resurrection, no unapproved logos.\n";
