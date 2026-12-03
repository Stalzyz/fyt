<?php
namespace App\AutomationCentre;
class MutationFence { public function allow(array $payload,array $allowedKeys): array { return array_intersect_key($payload,array_flip($allowedKeys)); } }
