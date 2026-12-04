<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    
    public static function render(string $view, array $data = [], ?string $layout = null): string
    {
        $viewPath = dirname(__DIR__, 2) . '/resources/views/' . str_replace('.', '/', $view) . '.php';

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View não encontrada: {$view}");
        }

        extract($data);

        
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        
        if ($layout !== null) {
            $data['content'] = $content;
            return self::render($layout, $data);
        }

        return $content;
    }
}
