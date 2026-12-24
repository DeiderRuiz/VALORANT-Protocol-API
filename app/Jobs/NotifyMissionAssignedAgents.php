<?php

namespace App\Jobs;

use App\Models\Mission;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NotifyMissionAssignedAgents implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param int $missionId Misión recién creada
     * @param array<int> $agentsIds Agentes asignados a la misión recién creada
     */
    public function __construct(
        public int $missionId, 
        public ? array $agentsIds
    ){}

    /**
     * Execute the job.
     */
    public function handle(NotificationService $notificationService): void
    {
        // Notificar a agentes que fueron asignados a una misión
        $notificationService->notifyMissionAssigned($this->missionId, $this->agentsIds);
    }
}
