<?php

namespace App\Enums;

enum AlbumType: string
{
    case General = 'general';
    case Personal = 'personal';
    case Custom = 'custom';
}
