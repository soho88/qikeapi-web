<?php

namespace app\admin\service\annotation;

use Attribute;

#[Attribute]
final class ControllerAnnotation
{

    public function __construct(public string $title = '', public bool $auth = true, public string|array $ignore = '')
    {
    }
}