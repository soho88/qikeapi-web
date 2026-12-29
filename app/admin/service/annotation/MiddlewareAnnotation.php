<?php

namespace app\admin\service\annotation;

use Attribute;

#[Attribute(Attribute::IS_REPEATABLE | Attribute::TARGET_METHOD)]
final class MiddlewareAnnotation
{
     
    const IGNORE_LOG = 'LOG';

    const IGNORE_LOGIN = 'LOGIN';

    public function __construct(public string $type = '', public string|array $ignore = '')
    {
    }
}