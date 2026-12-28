<?php
declare(strict_types=1);
namespace Quint\Automation;
interface ParallelTransport extends Transport
{
    // Results are returned in input order; any failed request rejects the batch.
    public function requestBatch(array $urls):array;
}
