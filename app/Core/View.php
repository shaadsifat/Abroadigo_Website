<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Plain-PHP templates. A view may call $this->layout('admin/layout') and
 * $this->start('name') / $this->stop() to fill named blocks in the layout.
 */
final class View
{
    private ?string $layout = null;
    private array $blocks = [];
    private array $stack = [];
    private array $data = [];

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $view = new self();
        $view->layout = $layout;
        return $view->renderTemplate($template, $data);
    }

    private function renderTemplate(string $template, array $data): string
    {
        $this->data = $data;
        $content = $this->capture($template, $data);
        while ($this->layout !== null) {
            $layout = $this->layout;
            $this->layout = null;
            $this->blocks['content'] ??= $content;
            $content = $this->capture($layout, $this->data);
        }
        return $content;
    }

    private function capture(string $template, array $data): string
    {
        $file = BASE_PATH . '/app/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    public function layout(string $layout, array $extra = []): void
    {
        $this->layout = $layout;
        $this->data = array_merge($this->data, $extra);
    }

    public function start(string $name): void
    {
        $this->stack[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->stack);
        $this->blocks[$name] = (string) ob_get_clean();
    }

    public function block(string $name, string $default = ''): string
    {
        return $this->blocks[$name] ?? $default;
    }

    /** Include a partial with its own data. */
    public function partial(string $template, array $data = []): string
    {
        return $this->capture($template, array_merge($this->data, $data));
    }
}
