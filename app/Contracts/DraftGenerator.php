<?php

namespace App\Contracts;

interface DraftGenerator
{
    public function generate(string $workType, string $message): GeneratedDraft;
}
