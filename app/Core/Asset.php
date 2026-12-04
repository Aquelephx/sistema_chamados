<?php

declare(strict_types=1);

namespace App\Core;

class Asset
{
    
    public static function url(string $path): string
    {
        
        $path = '/' . ltrim($path, '/');
        
        $physicalPath = dirname(__DIR__, 2) . '/public' . $path;
        
        $version = file_exists($physicalPath) ? filemtime($physicalPath) : time();
        
        return $path . '?v=' . $version;
    }
}
