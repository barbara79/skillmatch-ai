<?php

namespace App\Contracts;

interface DocumentTextExtractor
{
    public function extract(string $path): string;
}