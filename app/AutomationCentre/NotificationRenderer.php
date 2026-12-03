<?php
namespace App\AutomationCentre;
class NotificationRenderer {
    public function render(string $template,array $vars): string { return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', fn($m)=>htmlspecialchars((string)data_get($vars,$m[1],''),ENT_QUOTES,'UTF-8'), $template); }
    public function whatsappVariables(string $text,array $vars): array { preg_match_all('/\{\{\s*(\d+)\s*\}\}/',$text,$m); $out=[]; foreach($m[1]??[] as $k){ $v=$vars[(int)$k-1]??$vars[$k]??null; if($v===null) throw new \RuntimeException('Missing WhatsApp variable '.$k); $out[]=['type'=>'text','text'=>(string)$v]; } return $out; }
}
