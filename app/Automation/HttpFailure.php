<?php
declare(strict_types=1);
namespace Quint\Automation;

// Numeric metadata only; never expose response bodies, credentials, IPs or raw cURL errors.
final class HttpFailure extends \RuntimeException
{
    public int $status;
    public int $curlCode;
    public string $kind;
    public function __construct(int $status,int $curlCode)
    {
        parent::__construct('http_failed');
        $this->status=$status;$this->curlCode=$curlCode;
        $this->kind=$curlCode===28?'timeout':(in_array($curlCode,[35,51,58,59,60,77,83,90,91],true)?'tls_failed':($curlCode===6?'dns_failed':($curlCode===7?'connect_failed':($curlCode!==0?'transport_failed':($status>=300&&$status<400?'redirect_blocked':'http_status')))));
    }
}
