<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Collection;

class AppNotificationService
{
    public function __construct(protected ExpoPushService $pushService) {}

    public function notifyUser(?User $recipient, int $orgId, string $title, string $body, string $category = 'general', array $data = []): void
    {
        if (! $recipient) {
            return;
        }

        try {
            AppNotification::create([
                'parent_id' => $orgId,
                'user_id' => $recipient->id,
                'title' => $title,
                'body' => $body,
                'category' => $category,
                'data' => $data,
            ]);

            if (! empty($recipient->expo_push_token)) {
                $this->pushService->send([$recipient->expo_push_token], $title, $body, array_merge($data, [
                    'category' => $category,
                ]));
            }
        } catch (\Throwable $e) {
            // Never break primary user action if notification dispatch fails
        }
    }

    /**
     * @param  Collection<int, User>|array<int, User>  $recipients
     */
    public function notifyUsers(Collection|array $recipients, int $orgId, string $title, string $body, string $category = 'general', array $data = []): array
    {
        $list = $recipients instanceof Collection ? $recipients : collect($recipients);
        if ($list->isEmpty()) {
            return ['targeted' => 0, 'sent' => 0, 'failed' => 0];
        }

        $now = now();
        $rows = [];
        $tokens = [];

        foreach ($list as $u) {
            if (! $u instanceof User) {
                continue;
            }
            $rows[] = [
                'parent_id' => $orgId,
                'user_id' => $u->id,
                'title' => $title,
                'body' => $body,
                'category' => $category,
                'data' => json_encode($data),
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (! empty($u->expo_push_token)) {
                $tokens[] = $u->expo_push_token;
            }
        }

        try {
            foreach (array_chunk($rows, 200) as $chunk) {
                AppNotification::insert($chunk);
            }
        } catch (\Throwable $e) {
            // ignore DB insert failure
        }

        return $this->pushService->send($tokens, $title, $body, array_merge($data, ['category' => $category]));
    }

    public function notifyOrgOwner(int $orgId, string $title, string $body, string $category = 'general', array $data = []): void
    {
        $owner = User::find($orgId);
        if ($owner) {
            $this->notifyUser($owner, $orgId, $title, $body, $category, $data);
        }
    }
}
