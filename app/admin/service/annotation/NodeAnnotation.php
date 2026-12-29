<?php

namespace app\admin\service\annotation;

use Attribute;

#[Attribute(Attribute::IS_REPEATABLE | Attribute::TARGET_METHOD| Attribute::TARGET_PROPERTY)]
final class NodeAnnotation
{
     
    const IGNORE_NODE = 'NODE';

    public function __construct(public string $title = '', public bool $auth = true, public string|array $ignore = '')
    {
    }

}