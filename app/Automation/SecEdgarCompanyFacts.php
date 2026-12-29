<?php
declare(strict_types=1);
namespace Quint\Automation;

/**
 * Public SEC EDGAR XBRL company facts. This is issuer fundamentals, not a
 * quote feed: it deliberately never returns a market price or order book.
 */
final class SecEdgarCompanyFacts
{
    public const TICKERS_URL='https://www.sec.gov/files/company_tickers.json';
    public const FACTS_URL='https://data.sec.gov/api/xbrl/companyfacts/CIK';
    public const DEFAULT_CONTACT_EMAIL='quintprivateequity@gmail.com';
    private Transport $http;
    private ?string $contactEmail;

    public function __construct(?Transport $http=null,?string $contactEmail=null)
    {
        $this->http=$http??new HttpClient();
        $email=$contactEmail??(getenv('QUINT_SEC_CONTACT_EMAIL')?:self::DEFAULT_CONTACT_EMAIL);
        $this->contactEmail=is_string($email)&&filter_var($email,FILTER_VALIDATE_EMAIL)?$email:null;
    }

    public static function tickerIndex(string $json):array
    {
        if(strlen($json)>2097152){throw new \RuntimeException('sec_ticker_index_too_large');}
        $rows=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($rows)||count($rows)<1||count($rows)>50000){throw new \RuntimeException('sec_ticker_index_invalid');}
        $out=[];
        foreach($rows as $row){
            if(!is_array($row)||!isset($row['cik_str'],$row['ticker'],$row['title'])||
                !is_int($row['cik_str'])||$row['cik_str']<1||
                !is_string($row['ticker'])||!preg_match('/^[A-Z][A-Z0-9.\-]{0,14}$/D',strtoupper($row['ticker']))||
                !is_string($row['title'])||trim($row['title'])===''){continue;}
            $ticker=strtoupper($row['ticker']);
            if(isset($out[$ticker])&&$out[$ticker]['cik']!==sprintf('%010d',$row['cik_str'])){continue;}
            $out[$ticker]=['ticker'=>$ticker,'cik'=>sprintf('%010d',$row['cik_str']),'name'=>trim($row['title'])];
        }
        if(!$out){throw new \RuntimeException('sec_ticker_index_empty');}
        return $out;
    }

    private static function latest(array $facts,string $unit,bool $duration):?array
    {
        $rows=$facts['units'][$unit]??[];
        if(!is_array($rows)){return null;}
        $valid=[];
        foreach($rows as $row){
            if(!is_array($row)||!isset($row['val'],$row['end'],$row['filed'],$row['form'])||
                !is_numeric($row['val'])||!is_finite((float)$row['val'])||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)$row['end'])||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)$row['filed'])||
                !in_array($row['form'],['10-K','10-Q','20-F','40-F'],true)){continue;}
            $hasStart=isset($row['start'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',(string)$row['start']);
            if($duration&&!$hasStart){continue;}
            if(!$duration&&$hasStart){continue;}
            $days=$hasStart?(int)((strtotime($row['end'].' UTC')-strtotime($row['start'].' UTC'))/86400):0;
            if($duration&&($days<70||$days>400)){continue;}
            $valid[]=['value'=>(float)$row['val'],'unit'=>$unit,'period_start'=>$hasStart?$row['start']:null,
                'period_end'=>$row['end'],'filed'=>$row['filed'],'form'=>$row['form']];
        }
        if(!$valid){return null;}
        usort($valid,static function(array $a,array $b)use($duration):int{
            $annualA=$duration&&in_array($a['form'],['10-K','20-F','40-F'],true)?1:0;
            $annualB=$duration&&in_array($b['form'],['10-K','20-F','40-F'],true)?1:0;
            return ($annualB<=>$annualA)?:strcmp($b['filed'],$a['filed'])?:strcmp($b['period_end'],$a['period_end']);
        });
        return $valid[0];
    }

    public static function parse(string $json,string $cik):array
    {
        if(!preg_match('/^\d{10}$/D',$cik)||strlen($json)>12582912){throw new \InvalidArgumentException('Invalid SEC company facts input.');}
        $doc=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($doc)||!isset($doc['entityName'],$doc['facts']['us-gaap'])||!is_string($doc['entityName'])||trim($doc['entityName'])===''){throw new \RuntimeException('sec_company_facts_invalid');}
        $gaap=$doc['facts']['us-gaap'];$pick=static function(array $names,bool $duration)use($gaap):?array{
            foreach($names as $name){if(isset($gaap[$name])){foreach(($gaap[$name]['units']??[]) as $unit=>$unused){$v=self::latest($gaap[$name],(string)$unit,$duration);if($v!==null){return $v;}}}}
            return null;
        };
        $revenue=$pick(['RevenueFromContractWithCustomerExcludingAssessedTax','Revenues','SalesRevenueNet','SalesRevenueGoodsNet'],true);
        $income=$pick(['NetIncomeLoss','ProfitLoss'],true);
        $eps=$pick(['EarningsPerShareDiluted','EarningsPerShareBasic'],true);
        $assets=$pick(['Assets'],false);
        $equity=$pick(['StockholdersEquity','StockholdersEquityIncludingPortionAttributableToNoncontrollingInterest'],false);
        $cashflow=$pick(['NetCashProvidedByUsedInOperatingActivities'],true);
        $capex=$pick(['PaymentsToAcquirePropertyPlantAndEquipment'],true);
        $freeCashFlow=null;
        if($cashflow!==null&&$capex!==null&&$cashflow['period_start']===$capex['period_start']&&$cashflow['period_end']===$capex['period_end']){
            $freeCashFlow=['value'=>$cashflow['value']-abs($capex['value']),'unit'=>$cashflow['unit'],'period_start'=>$cashflow['period_start'],'period_end'=>$cashflow['period_end'],'filed'=>$cashflow['filed'],'form'=>$cashflow['form']];
        }
        $asOf=null;foreach([$revenue,$income,$eps,$assets,$equity,$cashflow,$capex] as $fact){if($fact!==null&&($asOf===null||$fact['filed']>$asOf)){$asOf=$fact['filed'];}}
        return ['issuer'=>$doc['entityName'],'cik'=>$cik,'as_of'=>$asOf,'source_name'=>'SEC EDGAR XBRL Company Facts',
            'source_url'=>self::FACTS_URL.$cik.'.json','revenue'=>$revenue,'net_income'=>$income,'diluted_eps'=>$eps,
            'total_assets'=>$assets,'stockholders_equity'=>$equity,'operating_cash_flow'=>$cashflow,'capital_expenditure'=>$capex,'free_cash_flow'=>$freeCashFlow];
    }

    public function fetch(string $cik):array
    {
        if(!preg_match('/^\d{10}$/D',$cik)||$cik==='0000000000'){throw new \InvalidArgumentException('Invalid SEC CIK.');}
        if($this->contactEmail===null){throw new \RuntimeException('sec_contact_email_required');}
        $url=self::FACTS_URL.$cik.'.json';
        $json=$this->http->request($url,['Accept: application/json','User-Agent: QuintPrivate Equity Research ('.$this->contactEmail.')'],null,12582912);
        return self::parse($json,$cik);
    }
}
