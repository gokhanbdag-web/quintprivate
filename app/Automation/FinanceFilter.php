<?php
declare(strict_types=1);
namespace Quint\Automation;

final class FinanceFilter
{
    // Conservative multilingual topic heuristic; not a classifier or an editorial guarantee.
    public static function matches(string $title,string $body):bool
    {
        $text=NewsQuality::normalize($title.' '.$body);
        return preg_match('/(?:^| )(?:central bank|interest rates?|monetary policy|fiscal policy|financial markets?|stock markets?|stock exchanges?|share prices?|share buybacks?|repurchas\w*|quarterly results?|annual results?|trading updates?|listed compan\w*|corporate actions?|ipo\w*|euronext|bel 20|aex|amx|exchange rates?|consumer prices?|economic growth|economic projections?|credit conditions|private equity|venture capital|capital markets?|gross domestic product|public debt|bond yields?|inflation\w*|deflation\w*|recession\w*|invest(?:ment|or|ing|ments|ors)\w*|banking|finance|financial|econom(?:y|ic|ics|ies)\w*|dividend\w*|securit(?:ies|isation|ization)|mortgage\w*|treasury|liquidity|earnings|banque centrale|taux d intérêt|politique monétaire|marchés? financiers?|marchés? boursiers?|rachat d actions|résultats trimestriels|résultats annuels|dividendes?|cours de bourse|bourse|financ(?:e|es|ier|ière|iers|ières)\w*|économ\w*|investissement\w*|dette publique|zentralbank\w*|not(en)?bank\w*|geldpolitik\w*|zins\w*|finanz\w*|wirtschaft\w*|konjunktur\w*|anleihe\w*|aktien\w*|börsen\w*|quartalsergebnis\w*|dividenden\w*|investition\w*|centrale bank|rentetarief\w*|rentevoet\w*|rentebeleid\w*|monetair\w*|financi\w*|economie\w*|economisch\w*|belegging\w*|obligatie\w*|aandelen\w*|aandeleninkoop\w*|kwartaalcijfers|kwartaalresultaten|jaarresultaten|beursgenoteerd\w*|koersdoel\w*|beurs\w*)(?: |$)/u',$text)===1;
    }
}
