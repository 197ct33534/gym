<?php

namespace App\Services;

use RuntimeException;

class AnalysisFailure extends RuntimeException
{
    public function __construct(string $category, public readonly ?int $retryAfter = null)
    {
        parent::__construct($category);
    }
}
