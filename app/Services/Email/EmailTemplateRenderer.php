<?php

namespace App\Services\Email;

use App\Models\EmailSuppression;
use App\Models\EmailTemplate;

class EmailTemplateRenderer
{
    public function render(EmailTemplate $template, array $variables, string $htmlPart = 'body_html'): string
    {
        $body = $template->{$htmlPart} ?? $template->body_html ?? '';
        return $this->replaceVariables($body, $variables);
    }

    public function subject(EmailTemplate $template, array $variables): string
    {
        return strip_tags($this->replaceVariables($template->subject, $variables));
    }

    public function preheader(EmailTemplate $template, array $variables): string
    {
        return strip_tags($this->replaceVariables($template->preheader ?? '', $variables));
    }

    public function replaceVariables(string $content, array $variables): string
    {
        // {{var}} replacement with safe HTML escaping for dynamic values.
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', function ($m) use ($variables) {
            $value = data_get($variables, $m[1], '');
            if ($value === null) $value = '';
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }, $content);
    }

    public function plainText(string $html): string
    {
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $html = preg_replace('/<\/p>/i', "\n\n", $html);
        return trim(strip_tags($html));
    }

    public function sanitize(string $html): string
    {
        // This app has no full purifier package. Strip scripts/styles and event handlers before storage.
        $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);
        $html = preg_replace('#<style\b[^>]*>.*?</style>#is', '', $html);
        $html = preg_replace('/\son\w+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1="#"', $html);
        return $html;
    }

    public function isSuppressed(int $organizationId, string $email): bool
    {
        return EmailSuppression::forOrganization($organizationId)->where('email', strtolower($email))->exists();
    }
}
