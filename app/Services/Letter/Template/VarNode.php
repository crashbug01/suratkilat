<?php

declare(strict_types=1);

namespace App\Services\Letter\Template;

final readonly class VarNode implements TemplateNode
{
    public function __construct(public string $key) {}
}
