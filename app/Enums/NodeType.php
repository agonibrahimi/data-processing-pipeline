<?php

namespace App\Enums;

enum NodeType: string
{
    case Import = 'import';
    case Transform = 'transform';
    case Filter = 'filter';
    case Sort = 'sort';
    case Export = 'export';
}
