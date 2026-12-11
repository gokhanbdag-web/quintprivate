<?php
declare(strict_types=1);
namespace Quint\Automation;
use PDO;
final class Events
{
    public static function log(PDO $db,string $component,string $code):void
    {
        $q=$db->prepare('INSERT INTO automation_events(component,event_code) VALUES (?,?)');
        $q->execute([$component,$code]);
    }
}
