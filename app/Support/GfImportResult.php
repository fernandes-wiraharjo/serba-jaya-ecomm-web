<?php

namespace App\Support;

readonly class GfImportResult
{
    public function __construct(
        public int $created,
        public int $updated,
    ) {}
}
