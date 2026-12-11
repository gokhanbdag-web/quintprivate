<?php
declare(strict_types=1);
namespace Quint\Automation;
interface Transport
{
    public function request(string $url,array $headers=[],?string $body=null,int $maxBytes=1048576):string;
}
