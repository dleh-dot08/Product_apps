<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public function sendToUser(User $user, string $title, string $body, array $data = []): bool
    {
        if (empty($user->web_push_subscription)) {
            return false;
        }

        $publicKey = config('services.webpush.public_key');
        $privateKey = config('services.webpush.private_key');
        $subject = config('services.webpush.subject');

        if (empty($publicKey) || empty($privateKey)) {
            Log::warning('WebPush VAPID keys belum dikonfigurasi.');
            return false;
        }

        $subscriptionData = json_decode($user->web_push_subscription, true);
        if (!is_array($subscriptionData) || empty($subscriptionData['endpoint'])) {
            return false;
        }

        try {
            $webPush = new WebPush([
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ]);

            $subscription = Subscription::create($subscriptionData);
            $payload = json_encode(array_merge([
                'title' => $title,
                'body' => $body,
            ], $data));

            $report = $webPush->sendOneNotification($subscription, $payload);

            if (!$report->isSuccess()) {
                Log::warning('Gagal mengirim WebPush', [
                    'user_id' => $user->id,
                    'reason' => $report->getReason(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Error WebPushService: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);
            return false;
        }
    }
}
