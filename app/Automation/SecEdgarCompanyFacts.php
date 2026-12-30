<?php
declare(strict_types=1);
namespace Quint\Automation;

/**
 * Public SEC EDGAR XBRL company facts. This is issuer fundamentals, not a
 * quote feed: it deliberately never returns a market price or order book.
 */
final class SecEdgarCompanyFacts
{
    public const TICKERS_URL='https://www.sec.gov/files/company_tickers_exchange.json';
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
        $document=json_decode($json,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($document)){throw new \RuntimeException('sec_ticker_index_invalid');}
        if(isset($document['fields'],$document['data'])&&is_array($document['fields'])&&is_array($document['data'])){
            $fields=array_map(static fn($v)=>strtolower(trim((string)$v)),$document['fields']);
            $positions=[];
            foreach(['cik','name','ticker','exchange'] as $required){
                $position=array_search($required,$fields,true);
                if($position===false){throw new \RuntimeException('sec_ticker_index_invalid');}
                $positions[$required]=$position;
            }
            $rows=[];
            foreach($document['data'] as $values){
                if(!is_array($values)||count($values)!==count($fields)){continue;}
                $rows[]=['cik'=>$values[$positions['cik']],'name'=>$values[$positions['name']],
                    'ticker'=>$values[$positions['ticker']],'exchange'=>$values[$positions['exchange']]];
            }
        }else{$rows=$document;}
        if(!is_array($rows)||count($rows)<1||count($rows)>50000){throw new \RuntimeException('sec_ticker_index_invalid');}
        $out=[];$ambiguous=[];
        foreach($rows as $row){
            if(!is_array($row)||!isset($row['ticker'])||(!isset($row['cik_str'])&&!isset($row['cik']))||
                !is_string($row['ticker'])||!preg_match('/^[A-Z0-9][A-Z0-9.\-]{0,14}$/D',strtoupper($row['ticker']))){continue;}
            $rawCik=$row['cik_str']??$row['cik'];$name=$row['title']??$row['name']??null;
            $exchange=trim((string)($row['exchange']??''));
            if((!is_int($rawCik)&&(!is_string($rawCik)||!ctype_digit($rawCik)))||(int)$rawCik<1||
                !is_string($name)||trim($name)===''||strlen($exchange)>100||preg_match('/[\x00-\x1F\x7F]/',$exchange)){continue;}
            $ticker=strtoupper($row['ticker']);$key=$exchange!==''?strtoupper($exchange).'|'.$ticker:$ticker;
            if(isset($ambiguous[$key])){continue;}
            $entry=['ticker'=>$ticker,'cik'=>sprintf('%010d',(int)$rawCik),'name'=>trim($name),'exchange'=>$exchange];
            if(isset($out[$key])&&$out[$key]['cik']!==$entry['cik']){unset($out[$key]);$ambiguous[$key]=true;continue;}
            $out[$key]=$entry;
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
        if(!is_array($doc)||!isset($doc['entityName'],$doc['facts'])||!is_string($doc['entityName'])||trim($doc['entityName'])===''){throw new \RuntimeException('sec_company_facts_invalid');}
        $taxonomies=[];foreach(['us-gaap','ifrs-full'] as $taxonomy){if(isset($doc['facts'][$taxonomy])&&is_array($doc['facts'][$taxonomy])){$taxonomies[$taxonomy]=$doc['facts'][$taxonomy];}}
        if(!$taxonomies){throw new \RuntimeException('sec_company_facts_invalid');}
        $pick=static function(array $names,bool $duration)use($taxonomies):?array{
            foreach($taxonomies as $taxonomy=>$facts){foreach($names as $name){if(isset($facts[$name])){foreach(($facts[$name]['units']??[]) as $unit=>$unused){$v=self::latest($facts[$name],(string)$unit,$duration);if($v!==null){$v['taxonomy']=$taxonomy;return $v;}}}}}
            return null;
        };
        $revenue=$pick(['RevenueFromContractWithCustomerExcludingAssessedTax','Revenue','RevenueFromContractsWithCustomers','Revenues','SalesRevenueNet','SalesRevenueGoodsNet'],true);
        $income=$pick(['NetIncomeLoss','ProfitLoss','ProfitLossFromContinuingOperations'],true);
        $eps=$pick(['EarningsPerShareDiluted','DilutedEarningsPerShare','EarningsPerShareBasic'],true);
        $assets=$pick(['Assets'],false);
        $equity=$pick(['StockholdersEquity','StockholdersEquityIncludingPortionAttributableToNoncontrollingInterest','Equity','EquityAttributableToOwnersOfParent'],false);
        $sharesOutstanding=$pick(['EntityCommonStockSharesOutstanding','CommonStockSharesOutstanding'],false);
        $sharesIssued=$pick(['CommonStockSharesIssued'],false);
        $cashflow=$pick(['NetCashProvidedByUsedInOperatingActivities','CashFlowsFromUsedInOperatingActivities'],true);
        $capex=$pick(['PaymentsToAcquirePropertyPlantAndEquipment','PurchaseOfPropertyPlantAndEquipmentClassifiedAsInvestingActivities'],true);
        $freeCashFlow=null;
        if($cashflow!==null&&$capex!==null&&$cashflow['unit']===$capex['unit']&&$cashflow['period_start']===$capex['period_start']&&$cashflow['period_end']===$capex['period_end']){
            $freeCashFlow=['value'=>$cashflow['value']-abs($capex['value']),'unit'=>$cashflow['unit'],'period_start'=>$cashflow['period_start'],'period_end'=>$cashflow['period_end'],'filed'=>$cashflow['filed'],'form'=>$cashflow['form']];
        }
        $asOf=null;foreach([$revenue,$income,$eps,$assets,$equity,$sharesOutstanding,$sharesIssued,$cashflow,$capex] as $fact){if($fact!==null&&($asOf===null||$fact['filed']>$asOf)){$asOf=$fact['filed'];}}
        return ['issuer'=>$doc['entityName'],'cik'=>$cik,'as_of'=>$asOf,'source_name'=>'SEC EDGAR XBRL Company Facts',
            'source_url'=>self::FACTS_URL.$cik.'.json','revenue'=>$revenue,'net_income'=>$income,'diluted_eps'=>$eps,
            'total_assets'=>$assets,'stockholders_equity'=>$equity,'shares_outstanding'=>$sharesOutstanding,'shares_issued'=>$sharesIssued,'operating_cash_flow'=>$cashflow,'capital_expenditure'=>$capex,'free_cash_flow'=>$freeCashFlow];
    }

    public function fetchTickerIndex():array
    {
        if($this->contactEmail===null){throw new \RuntimeException('sec_contact_email_required');}
        $json=$this->http->request(self::TICKERS_URL,['Accept: application/json','User-Agent: QuintPrivate Equity Research ('.$this->contactEmail.')'],null,2097152);
        return self::tickerIndex($json);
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
