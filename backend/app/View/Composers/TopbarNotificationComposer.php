<?php

namespace App\View\Composers;

use App\Models\Submission;
use App\Models\User;
use App\Services\QueueInspectionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TopbarNotificationComposer
{
    public function __construct(private QueueInspectionService $queueService) {}

    public function compose(View $view): void
    {
        $user = auth()->user();

        if ($user === null) {
            $view->with('topbarNotifItems', []);

            return;
        }

        $cacheKey = $user->role === User::ROLE_INOVATOR
            ? 'topbar_notif:inovator:'.$user->id
            : 'topbar_notif:staff';

        $notifItems = Cache::remember($cacheKey, now()->addSeconds(20), function () use ($user): array {
            $items = [];

            if ($user->role === User::ROLE_INOVATOR) {
                $revisiCount = Submission::where('user_id', $user->id)
                    ->where('status', Submission::STATUS_DIREVISI)
                    ->count();

                if ($revisiCount > 0) {
                    $items[] = [
                        'text' => "{$revisiCount} pengajuan memerlukan revisi dokumen.",
                        'url' => route('inovator.dashboard', ['status' => 'direvisi']),
                    ];
                }
            } elseif (in_array($user->role, [User::ROLE_VERIFIKATOR, User::ROLE_ADMIN], true)) {
                $antriCount = Submission::antrian()->count();
                if ($antriCount > 0) {
                    $items[] = [
                        'text' => "{$antriCount} pengajuan menunggu review verifikator.",
                        'url' => route('verifikator.dashboard', ['tab' => 'menunggu']),
                    ];
                }

                $gagalCount = $this->queueService->totalGagal();
                if ($gagalCount > 0) {
                    $items[] = [
                        'text' => "{$gagalCount} dokumen/antrian AI gagal diproses.",
                        'url' => route('verifikator.antrian-review'),
                    ];
                }
            }

            return $items;
        });

        $view->with('topbarNotifItems', $notifItems);
    }
}
