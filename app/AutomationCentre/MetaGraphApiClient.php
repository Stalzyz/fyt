<?php
namespace App\AutomationCentre;
use Illuminate\Support\Facades\Http;
class MetaGraphApiClient {
    public function __construct(protected string $version='v20.0', protected string $accessToken='') {}
    public function base(): string { return rtrim('https://graph.facebook.com','/').'/'.$this->version; }
    public function get(string $path,array $query=[]) { return Http::withToken($this->accessToken)->acceptJson()->timeout(30)->retry(3,500,throw:false)->get($this->base().'/'.ltrim($path,'/'),$query); }
    public function post(string $path,array $json=[]) { return Http::withToken($this->accessToken)->acceptJson()->asJson()->timeout(30)->retry(3,500,throw:false)->post($this->base().'/'.ltrim($path,'/'),$json); }
}
