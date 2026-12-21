<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Map;
use App\Models\Mission;
use App\Models\MissionType;
use Illuminate\Support\Facades\DB;

class StatisticService
{
    public function getStatistics(){
        // ESTADISTICAS GENERALES
        $statistics = Mission::selectRaw("
            COUNT(*) AS missions_created,
            COUNT(*) FILTER (WHERE missions.statement = 'completed') AS completed,
            COUNT(*) FILTER (WHERE missions.statement = 'aborted') AS aborted,
            COUNT(*) FILTER (WHERE missions.statement = 'completed' AND missions.result = 'success') AS victories,
            COUNT(*) FILTER (WHERE missions.statement = 'completed' AND missions.result = 'failed') AS defeats
        ")->first();
        $missionsCreated = (int) $statistics->missions_created;
        $missionsCompleted = (int) $statistics->completed;
        $missionsAborted = (int) $statistics->aborted;
        $victories = (int) $statistics->victories;
        $defeats = (int) $statistics->defeats;
        $victoryRate = $missionsCompleted > 0 ? round(($victories / $missionsCompleted) * 100, 2) : 0;

        // ESTADISTICAS POR MAPA
        $maps = Map::query()
            ->leftJoin('missions', 'maps.id', '=', 'missions.map_id')
            ->select('maps.id', 'maps.name')
            ->selectRaw($this->getMissionStatisticsRaw())
            ->groupBy('maps.id', 'maps.name')
            ->orderBy('maps.name', 'asc')->get();

        $mapStats = [];
        foreach ($maps as $map) {
            $completed = (int) $map->missions_completed;
            $victories = (int) $map->victories;

            $mapVictoryRate = $completed > 0 ? round(($victories / $completed) * 100, 2) : 0;

            if ($completed > 0) {
                $mapStats[] = [
                    'itemName' => $map->name,
                    'missionsCompleted' => $completed,
                    'missionsAborted' => (int) $map->aborted,
                    'victories' => $victories,
                    'defeats' => (int) $map->victories,
                    'victoryRate' => $mapVictoryRate,
                ];
            }
        }

        // ESTADISTICAS POR TIPO DE MISION
        $missionTypes = MissionType::query()
            ->leftJoin('missions', 'mission_types.id', '=', 'missions.type_id')
            ->select('mission_types.id', 'mission_types.name')
            ->selectRaw($this->getMissionStatisticsRaw())
            ->groupBy('mission_types.id', 'mission_types.name')
            ->orderBy('mission_types.name', 'asc')->get();
        
        $missionTypeStats = [];
        foreach ($missionTypes as $missionType) {
            $completed = (int) $missionType->missions_completed;
            $victories = (int) $missionType->victories;

            $missionTypesVictoryRate = $completed > 0 ? round(($victories / $completed) * 100, 2) : 0;

            if ($completed > 0) {
                $missionTypeStats[] = [
                    'itemName' => $missionType->name,
                    'missionsCompleted' => $completed,
                    'missionsAborted' => (int) $missionType->aborted,
                    'victories' => $victories,
                    'defeats' => (int) $missionType->defeats,
                    'victoryRate' => $missionTypesVictoryRate,
                ];
            }
        }

        return [
            'general' => [
                'missionsCreated' => $missionsCreated,
                'missionsCompleted' => $missionsCompleted,
                'missionsAborted' => $missionsAborted,
                'victories' => $victories,
                'defeats' => $defeats,
                'victoryRate' => $victoryRate,
            ],
            'mapStatistics' => $mapStats,
            'missionTypeStatistics' => $missionTypeStats
        ];
    }

    public function getAgentsStatistics(Agent $agent){
        // ESTADISTICAS GENERALES
        $myStatistics = DB::table('mission_agents')
            ->join('missions', 'missions.id', '=', 'mission_agents.mission_id')
            ->where('mission_agents.agent_id', $agent->id)
            ->selectRaw("
                COUNT(*) AS missions_created,
                COUNT(*) FILTER (WHERE missions.statement = 'completed') AS completed,
                COUNT(*) FILTER (WHERE missions.leader_id = ?) AS leader,
                COUNT(*) FILTER (WHERE missions.statement = 'aborted') AS aborted,
                COUNT(*) FILTER (WHERE missions.statement = 'completed' AND missions.result = 'success') AS victories,
                COUNT(*) FILTER (WHERE missions.statement = 'completed' AND missions.result = 'failed') AS defeats
            ", [$agent->id])->first();
        
        $missionsCreated = (int) $myStatistics->missions_created;
        $missionsCompleted = (int) $myStatistics->completed;
        $missionsAsLeader = (int) $myStatistics->leader;
        $missionsAborted = (int) $myStatistics->aborted;
        $victories = (int) $myStatistics->victories;
        $defeats = (int) $myStatistics->defeats;
        $victoryRate = $missionsCompleted > 0 ? round(($victories / $missionsCompleted) * 100, 2) : 0;

        // ESTADISTICAS POR MAPA
        $maps = Map::query()
            ->leftJoin('missions', 'maps.id', '=', 'missions.map_id')
            ->leftJoin('mission_agents', 'missions.id', '=', 'mission_agents.mission_id')
            ->where('mission_agents.agent_id', $agent->id)
            ->select('maps.id', 'maps.name')
            ->selectRaw($this->getMissionStatisticsRaw())
            ->groupBy('maps.id', 'maps.name')
            ->orderBy('maps.name', 'asc')->get();
        
        $mapStats = [];
        foreach ($maps as $map) {
            $completed = (int) $map->missions_completed;
            $victories = (int) $map->victories;

            $mapVictoryRate = $completed > 0 ? round(($victories / $completed) * 100, 2) : 0;

            if ($completed > 0) {
                $mapStats[] = [
                    'itemName' => $map->name,
                    'missionsCompleted' => $completed,
                    'missionsAborted' => (int) $map->aborted,
                    'victories' => $victories,
                    'defeats' => (int) $map->defeats,
                    'victoryRate' => $mapVictoryRate,
                ];
            }
        }

        // ESTADISTICAS POR TIPO DE MISION
        $missionTypes = MissionType::query()
            ->leftJoin('missions', 'mission_types.id', '=', 'missions.type_id')
            ->leftJoin('mission_agents', 'missions.id', '=', 'mission_agents.mission_id')
            ->where('mission_agents.agent_id', $agent->id)
            ->select('mission_types.id', 'mission_types.name')
            ->selectRaw($this->getMissionStatisticsRaw())
            ->groupBy('mission_types.id', 'mission_types.name')
            ->orderBy('mission_types.name', 'asc')->get();
        
        $missionTypeStats = [];
        foreach ($missionTypes as $missionType) {
            $completed = (int) $missionType->missions_completed;
            $victories = (int) $missionType->victories;

            $missionTypesVictoryRate = $completed > 0 ? round(($victories / $completed) * 100, 2) : 0;

            if ($completed > 0) {
                $missionTypeStats[] = [
                    'itemName' => $missionType->name,
                    'missionsCompleted' => $completed,
                    'missionsAborted' => (int) $missionType->aborted,
                    'victories' => $victories,
                    'defeats' => (int) $missionType->defeats,
                    'victoryRate' => $missionTypesVictoryRate,
                ];
            }
        }

        // ESTADISTICAS CON OTROS AGENTES
        $agents = DB::table('mission_agents as my_missions')
            ->join('missions', 'missions.id', '=', 'my_missions.mission_id')
            ->join('mission_agents as co_agents', 'co_agents.mission_id', '=', 'missions.id')
            ->join('agents', 'agents.id', '=', 'co_agents.agent_id')
            ->where('my_missions.agent_id', $agent->id)
            ->where('co_agents.agent_id', '<>', $agent->id)
            ->select('agents.id', 'agents.name')
            ->selectRaw("
                COUNT(DISTINCT missions.id) FILTER (WHERE missions.statement = 'completed') AS missions_completed,
                COUNT(DISTINCT missions.id) FILTER (WHERE missions.statement = 'aborted') AS aborted,
                COUNT(DISTINCT missions.id) FILTER (
                    WHERE missions.statement = 'completed' AND missions.result = 'success'
                ) AS victories,
                COUNT(DISTINCT missions.id) FILTER (
                    WHERE missions.statement = 'completed' AND missions.result = 'failed'
                ) AS defeats
            ")->groupBy('agents.id', 'agents.name')->orderBy('agents.name', 'asc')->get();
        
        $agentStats = [];

        foreach ($agents as $agente) {
            $completed = (int) $agente->missions_completed;
            $victories = (int) $agente->victories;

            $missionAgentsVictoryRate = $completed > 0 ? round(($victories / $completed) * 100, 2) : 0;

            if ($completed > 0) {
                $agentStats[] = [
                    'itemName' => $agente->name,
                    'missionsCompleted' => $completed,
                    'missionsAborted' => (int) $agente->aborted,
                    'victories' => $victories,
                    'defeats' => (int) $agente->defeats,
                    'victoryRate' => $missionAgentsVictoryRate,
                ];
            }
        }

        return [
            'general' => [
                'missionsCreated' => $missionsCreated,
                'missionsAsLeader' => $missionsAsLeader,
                'missionsCompleted' => $missionsCompleted,
                'missionsAborted' => $missionsAborted,
                'victories' => $victories,
                'defeats' => $defeats,
                'victoryRate' => $victoryRate,
            ],
            'mapStatistics' => $mapStats,
            'missionTypeStatistics' => $missionTypeStats,
            'agentStats' => $agentStats
        ];
    }

    private function getMissionStatisticsRaw(): string {
        return "
            COUNT(missions.id) FILTER (
                WHERE missions.statement = 'completed'
            ) AS missions_completed,
    
            COUNT(missions.id) FILTER (
                WHERE missions.statement = 'aborted'
            ) AS aborted,
    
            COUNT(missions.id) FILTER (
                WHERE missions.statement = 'completed'
                AND missions.result = 'success'
            ) AS victories,
    
            COUNT(missions.id) FILTER (
                WHERE missions.statement = 'completed'
                AND missions.result = 'failed'
            ) AS defeats
        ";
    }
}