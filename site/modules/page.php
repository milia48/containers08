<?php

class Page {
    private $template;

    public function __construct(string $template) {
        if (!is_file($template) || !is_readable($template)) {
            throw new RuntimeException("Template not found: {$template}");
        }
        $this->template = $template;
    }

    /**
     * {{ key }} is HTML-escaped, {{{ key }}} is inserted as is.
     * Placeholders without data are replaced with an empty string.
     */
    public function Render(array $data): string {
        return preg_replace_callback(
            '/\{\{\{\s*([\w-]+)\s*\}\}\}|\{\{\s*([\w-]+)\s*\}\}/',
            function (array $match) use ($data): string {
                $raw = $match[1] !== '';
                $value = (string) ($data[$raw ? $match[1] : $match[2]] ?? '');
                return $raw ? $value : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            },
            file_get_contents($this->template)
        );
    }
}
