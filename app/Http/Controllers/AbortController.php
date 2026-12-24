<?php

namespace App\Http\Controllers;

use App\Http\Requests\AbortRequest;
use App\Models\Mission;
use App\Services\AbortService;

class AbortController extends Controller
{
    protected $abortService;

    public function __construct(AbortService $abort)
    {
        $this->abortService = $abort;
    }

    // Solicitar aborto
    public function requestAbort(Mission $mission, AbortRequest $request){
        $abortRequest = $this->abortService->requestAbort($request->validated(), $mission);
        
        return response()->json($abortRequest['body'], $abortRequest['code']);
    }

    // Aprobar solicitud de aborto
    public function approveAbort(Mission $mission, AbortRequest $request){
        $abortAproved = $this->abortService->approveAbort($request->validated(), $mission);
        
        return response()->json($abortAproved['body'], $abortAproved['code']);
    }

    // Rechazar solicitud de aborto
    public function rejectAbort(Mission $mission, AbortRequest $request){
        $abortRejected = $this->abortService->rejectAbort($request->validated(), $mission);
        
        return response()->json($abortRejected['body'], $abortRejected['code']);
    }

    // Abortar de forma directa (sin solicitud previa)
    public function abortMissionDirectly(Mission $mission, AbortRequest $request){
        $missionAborted = $this->abortService->abortMissionDirectly($request->validated(), $mission);
        return response()->json($missionAborted['body'], $missionAborted['code']);
    }
}
