<?php
declare(strict_types=1);
namespace Quint\Admin;

final class NewsNotice
{
    public static function message(array $notice):string
    {
        $result=$notice['status']??'';
        $errors=[
            'no_sources'=>'No enabled RSS source has confirmed publication rights.',
            'feed_failed'=>'No RSS feed could be read. Check RSS sources.',
            'translation_disabled'=>'Translation is disabled. Check translation settings.',
            'mymemory_response_failed'=>'MyMemory did not return a usable translation.',
            'rate_limit'=>'The translation service is limiting requests. Try again later.',
            'provider_timeout'=>'The translation service timed out.',
            'transport'=>'The translation service request failed.',
            'translation_incomplete'=>'The translation service returned incomplete text.',
            'f0_not_verified'=>'Azure F0 verification failed.',
            'f0_verification_unconfigured'=>'Azure F0 verification is not configured.'
        ];
        $messages=[
            'success'=>'News import finished. Check News articles and pending translation drafts.',
            'continuing'=>'Progress saved. Keep this page open to continue automatically.',
            'time_limit'=>'Time limit reached without translation progress. Check RSS sources and retry manually.',
            'partial'=>'Scan finished with RSS errors. Check RSS sources for details.',
            'quota'=>'Translation capacity reached. Pending drafts will resume on a run after capacity returns.',
            'failed'=>$errors[$notice['reason']??'']??'News import stopped. Check the latest automation events.',
            'disabled'=>'Enable automatic news in News automation settings first.',
            'busy'=>'Another news import is already running.'
        ];
        return $messages[$result]??'News import did not run.';
    }
}
