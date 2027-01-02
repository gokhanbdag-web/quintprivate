<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('QUINT_ALLOW_HTTP')!=='1'||!getenv('QUINT_STORAGE_DIR')){exit(1);}
require dirname(__DIR__).'/bootstrap.php';

use Quint\Automation\GleifIssuerDirectoryJob;
use Quint\Automation\Transport;
use Quint\Content\EuropeanMarkets;
use Quint\Content\SiteData;
use Quint\Core\Database;
use Quint\Core\Storage;

function gleifCheck(bool $ok,string $message):void
{
    if(!$ok){throw new RuntimeException($message);}
}

function gleifFixture(string $name,string $lei,string $entityStatus='ACTIVE',string $registrationStatus='ISSUED'):string
{
    return json_encode(['data'=>[[
        'id'=>$lei,
        'attributes'=>[
            'lei'=>$lei,
            'entity'=>[
                'legalName'=>['name'=>$name,'language'=>'en'],
                'legalAddress'=>['addressLines'=>['Beursplein 37','21e etage'],'city'=>'Rotterdam','postalCode'=>'3011 AA','country'=>'NL'],
                'headquartersAddress'=>['addressLines'=>['Beursplein 37'],'city'=>'Rotterdam','postalCode'=>'3011 AA','country'=>'NL'],
                'registeredAt'=>['id'=>'RA000463','other'=>'The Netherlands Chamber of Commerce'],
                'registeredAs'=>'24191858',
                'legalForm'=>['id'=>'B5PM','other'=>'naamloze vennootschap'],
                'legalJurisdiction'=>['id'=>'NL'],
                'status'=>$entityStatus,
                'creationDate'=>'1908-01-09T00:00:00Z'
            ],
            'registration'=>[
                'initialRegistrationDate'=>'2014-02-04T00:00:00Z',
                'lastUpdateDate'=>'2026-02-04T06:12:20Z',
                'status'=>$registrationStatus,
                'managingLou'=>'724500A93Z8V1MJK5349'
            ]
        ]
    ]]],JSON_THROW_ON_ERROR);
}

$lei='7245001M40ANG7IIS437'; // Published ACOMO N.V. LEI, checksum-valid.
$parsed=GleifIssuerDirectoryJob::parseSearchResponse(gleifFixture('ACOMO N.V.',$lei),'Acomo N.V.');
gleifCheck($parsed['status']==='matched'&&$parsed['count']===1,'Case-insensitive exact legal-name match failed.');
$record=$parsed['record'];
gleifCheck($record['lei']===$lei&&$record['legal_name']==='ACOMO N.V.','LEI or registered legal name missing.');
gleifCheck($record['registration_id']==='24191858'&&$record['registration_authority_id']==='RA000463','Company registry identity was not parsed.');
gleifCheck($record['legal_form_code']==='B5PM'&&$record['legal_jurisdiction']==='NL','Legal form or jurisdiction was not parsed.');
gleifCheck($record['legal_address']==='Beursplein 37, 21e etage, Rotterdam, 3011 AA, NL','Registered address was not normalized.');
gleifCheck($record['entity_created']==='1908-01-09'&&$record['record_updated']==='2026-02-04','GLEIF source dates were not preserved.');
gleifCheck($record['source_url']===GleifIssuerDirectoryJob::RECORD_URL.$lei,'Official GLEIF record URL missing.');


$badLei=GleifIssuerDirectoryJob::parseSearchResponse(gleifFixture('ACOMO N.V.','11111111111111111111'),'Acomo N.V.');
gleifCheck($badLei['status']==='not_found','An LEI with an invalid ISO 17442 check digit was accepted.');

$similar=GleifIssuerDirectoryJob::parseSearchResponse(gleifFixture('Acomo Group N.V.',$lei),'Acomo N.V.');
gleifCheck($similar['status']==='not_found','A similar but non-identical legal name was accepted.');

$lapsed=GleifIssuerDirectoryJob::parseSearchResponse(gleifFixture('ACOMO N.V.',$lei,'ACTIVE','LAPSED'),'Acomo N.V.');
gleifCheck($lapsed['status']==='not_current'&&$lapsed['record']===null,'A lapsed LEI registration was exposed as current.');

$ambiguousJson=json_encode(['data'=>[
    json_decode(gleifFixture('ACOMO N.V.',$lei),true)['data'][0],
    json_decode(gleifFixture('ACOMO N.V.','54930000000000000002'),true)['data'][0]
]],JSON_THROW_ON_ERROR);
$ambiguous=GleifIssuerDirectoryJob::parseSearchResponse($ambiguousJson,'Acomo N.V.');
gleifCheck($ambiguous['status']==='ambiguous'&&$ambiguous['record']===null,'Ambiguous exact-name matches were automatically linked.');

gleifCheck(str_contains(GleifIssuerDirectoryJob::searchUrl('Acomo N.V.'),'filter%5Bentity.legalName%5D=Acomo%20N.V.'),'GLEIF exact-name query was not encoded as documented.');

$db=Database::connect(Storage::config());
GleifIssuerDirectoryJob::ensureSchema($db);
$catalog=EuropeanMarkets::researchCatalog();
$symbol=(string)array_key_first($catalog);
$name=(string)$catalog[$symbol];
$fixture=gleifFixture($name,'54930000000000000002');
$db->prepare('DELETE FROM issuer_legal_entities WHERE symbol=?')->execute([$symbol]);
$transport=new class($name,$fixture) implements Transport{
    private string $expectedName;
    private string $fixture;
    public function __construct(string $expectedName,string $fixture){$this->expectedName=$expectedName;$this->fixture=$fixture;}
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string{
        if(!str_starts_with($url,GleifIssuerDirectoryJob::SEARCH_URL.'?')
            ||!str_contains($url,rawurlencode($this->expectedName))
            ||$body!==null||$maxBytes!==2097152
            ||!in_array('Accept: application/vnd.api+json',$headers,true)){
            throw new RuntimeException('Unexpected GLEIF test request.');
        }
        return $this->fixture;
    }
};
try{
    $state=GleifIssuerDirectoryJob::run($db,$transport,1);
    gleifCheck($state==='continuing','Initial GLEIF batch should leave the remaining catalogue queued.');
    $stored=(new SiteData($db,'en'))->gleifEntity($symbol);
    gleifCheck($stored!==null&&$stored['lei']==='54930000000000000002'&&$stored['registration_status']==='ISSUED','Verified GLEIF entity was not made available to the stock page.');
}finally{
    $db->prepare('DELETE FROM issuer_legal_entities WHERE symbol=?')->execute([$symbol]);
}

echo "GLEIF issuer directory acceptance passed: exact names, valid LEIs, current registrations, provenance and internal scheduler persistence.\n";
