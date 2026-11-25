<?php

declare(strict_types=1);

namespace App\Services\Letter\Template;

final readonly class IfNode implements TemplateNode
{
    /**
     * @param  '=='|'!='|null  $operator  null berarti "bila field terisi"
     * @param  list<TemplateNode>  $then
     * @param  list<TemplateNode>  $else
     */
    public function __construct(
        public string $key,
        public ?string $operator,
        public ?string $literal,
        public array $then,
        public array $else = [],
    ) {}
}
