<?php

namespace App\Enums;

enum Role: string
{
    case Parent = 'parent';
    case Grandparent = 'grandparent';
    case AuntUncle = 'aunt_uncle';
    case Godparent = 'godparent';
    case Family = 'family';
}
