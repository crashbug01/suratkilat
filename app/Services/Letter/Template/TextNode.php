<?php

declare(strict_types=1);

namespace App\Services\Letter\Template;

final readonly class TextNode implements TemplateNode
{
    public function __construct(public string $text) {}
}
