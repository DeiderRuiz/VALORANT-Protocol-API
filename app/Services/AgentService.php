<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentClasses;
use App\Models\Map;
use App\Models\MissionType;
use App\Models\Nationality;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AgentService
{
    // Obtener todos los agentes y sus estadisticas en un mapa y tipo de misión especifica
    public function getAgentsWithStats($map, $missionType){
        return DB::transaction(function () use ($map, $missionType){
            // Excluye a los agentes que son borrador
            $agents = Agent::with(['abilities', 'nationality', 'class'])->where('is_draft', false)->get();

            $selectedMap = Map::Where('id', $map)->first();
            $selectedMissionType = MissionType::Where('id', $missionType)->first();

            $agentAndStats = [];

            foreach ($agents as $agent) {
                // Estadisticas del agente en el mapa
                $mapMissionsCompleted = $agent->missions()->where('map_id', $map)->where('statement', 'completed')->count();
                $mapVictories = $agent->missions()->where('map_id', $map)->where('statement', 'completed')->where('result', 'success')->count();
                $mapVictoryAverage = $mapMissionsCompleted > 0 ? round(($mapVictories / $mapMissionsCompleted) * 100, 2) : 0;

                // Estadisticas del agente en el tipo de misión
                $missionTypesCompleted = $agent->missions()->where('type_id', $missionType)->where('statement', 'completed')->count();
                $missionTypesVictories = $agent->missions()->where('type_id', $missionType)->where('statement', 'completed')->where('result', 'success')->count();
                $missionTypesVictoryAverage = $missionTypesCompleted > 0 ? round(($missionTypesVictories / $missionTypesCompleted) * 100, 2) : 0;

                $agentAndStats[] = [
                    'agent' => $agent,
                    'mapName' => $selectedMap->name,
                    'mapMissionsCompleted' => $mapMissionsCompleted,
                    'mapVictories' => $mapVictories,
                    'mapVictoryAverage' => $mapVictoryAverage,
                    'missionTypeName' => $selectedMissionType->name,
                    'missionTypesCompleted' => $missionTypesCompleted,
                    'missionTypesVictories' => $missionTypesVictories,
                    'missionTypesVictoryAverage' => $missionTypesVictoryAverage,
                ];
            }

            return $agentAndStats;
        });
    }

    // Crear el agente como borrador (Deja de ser borrador cuando ya tiene sus 4 habilidades)
    public function createAgent(array $data){
        try {
            //DB::transaction evita datos huerfanos, si algo falla en agents revierte la creación del user
            return DB::transaction(function () use ($data){
                //Buscar el rol de usuario "agent"
                $userRole = Role::where('name', 'agent')->first();
    
                //Crear las credenciales del usuario
                $user = User::create([
                    'email'=>$data['email'],
                    'password'=>bcrypt($data['password']),
                    'role_id'  => $userRole?->id,
                ]);
                
                $nationality = $this->getNationality($data['country_code'] ?? null);
    
                // Las imágenes van en una carpeta con el slug del agente
                $slug = Str::slug($data['name']);
                $profilePhotoPath = $data['profile_photo']->store("agents/$slug", 'supabase');
                $agentPhotoPath = $data['agent_photo']->store("agents/$slug", 'supabase');
    
                $agentClass = AgentClasses::where('id', $data['class'])->first();
    
                //Crear el perfil del agente y relacionarlo a sus credenciales recien creadas
                $agent = Agent::create([
                    'user_id' => $user->id,
                    'name'=>$data['name'],
                    'bio' => $data['bio'],
                    'profile_photo' => $profilePhotoPath,
                    'agent_photo' => $agentPhotoPath,
                    'nationality_id' => $nationality->id ?? null,
                    'class_id' => $agentClass->id,
                ]);
    
                return $agent->load('nationality', 'class');
            });
        } catch (\Throwable $e) {
            Log::error('Error creando agente', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'profile_photo_path' => $profilePhotoPath ?? null,
                'agent_photo_path' => $agentPhotoPath ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
    
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(
                500,
                "Falló. " . $e->getMessage(),
                $e
            );
        }
    }

    // Crear el agente como borrador (Deja de ser borrador cuando ya tiene sus 4 habilidades)
    public function updateNewAgent(array $data, Agent $agent){
        //DB::transaction evita datos huerfanos, si algo falla en agents revierte la creación del user
        return DB::transaction(function () use ($data, $agent){
            if ($agent->is_draft === 0) {
                return [
                    'body' => [
                        'message' => 'Solo se pueden modificar agentes pre registrados.',
                    ],
                    'code' => 409,
                ];
            }

            $user = $agent->user;
            //Crear las credenciales del usuario
            $user->update([
                'email'=>$data['email'],
                'password'=>bcrypt($data['password']),
            ]);
            
            $nationality = $this->getNationality($data['country_code'] ?? null);

            // Las imagenes van en una carpeta con el slug del agente
            $oldSlug = $agent->slug;
            $newSlug = Str::slug($data['name']);

            $agentClass = AgentClasses::where('id', $data['class'])->first();

            //Crear el perfil del agente y relacionarlo a sus credenciales recien creadas
            $updateData = [
                'name' => $data['name'],
                'slug' => $newSlug,
                'bio' => $data['bio'],
                'nationality_id' => $nationality->id ?? null,
                'class_id' => $agentClass->id,
            ];
            
            if (isset($data['profile_photo'])) {
                $updateData['profile_photo'] = $data['profile_photo']
                    ->store("agents/$newSlug", 'supabase');
            }
            
            if (isset($data['agent_photo'])) {
                $updateData['agent_photo'] = $data['agent_photo']
                    ->store("agents/$newSlug", 'supabase');
            }
            
            $agent->update($updateData);

            if ($oldSlug !== $newSlug) {
                DB::afterCommit(function () use ($agent, $newSlug, $oldSlug) {
                    $this->renameAgentImageFolder($agent, $newSlug, $oldSlug);
                });
            }

            return $agent->load('nationality', 'class');
        });
    }

    // Actualizar foto de perfil
    public function updateProfilePhoto(array $data, Agent $agent){
        $path = $data['profile_photo']->store("agents/$agent->slug", 'supabase');
        $agent->update([
            'profile_photo' => $path
        ]);
        return $agent->load('abilities', 'nationality', 'class');
    }
    
    // Actualizar imagen del agente
    public function updateAgentPhoto(array $data, Agent $agent){
        $path = $data['agent_photo']->store("agents/$agent->slug", 'supabase');
        $agent->update([
            'agent_photo' => $path
        ]);
        return $agent->load('abilities', 'nationality', 'class');
    }

    // Actualizar perfil del agente
    public function updateAgentProfile(array $data, Agent $agent){
        return DB::transaction(function () use ($data, $agent){
            $nationality = $this->getNationality($data['country_code'] ?? null);

            $agentClass = AgentClasses::where('id', $data['class'])->first();

            // Renombrar carpeta para imagenes en caso de que el nombre del agente cambie
            $oldSlug = $agent->slug;
            $newSlug = Str::slug($data['name']);

            $agent->update([
                'name' => $data['name'],
                'slug'=>$newSlug,
                'bio' => $data['bio'],
                'nationality_id' => $nationality->id ?? null,
                'class_id' => $agentClass->id
            ]);

            if ($oldSlug !== $newSlug) {
                DB::afterCommit(function () use ($agent, $newSlug, $oldSlug) {
                    $this->renameAgentImageFolder($agent, $newSlug, $oldSlug);
                });
            }

            return $agent->load('abilities', 'nationality', 'class');
        });
    }

    // Obtener nacionalidad del agente
    private function getNationality(?string $countryCode): ?Nationality {
        if (!$countryCode) {
            return null;
        }

        $countries = json_decode(
            Storage::disk('public')->get('countries.json'),
            true
        );
                
        $country = collect($countries)->firstWhere('code', $countryCode);
                
        return Nationality::firstOrCreate([
            'country_code' => $country['code'],
            'country_name' => $country['name_es'],
        ]);
    }

    // Renombrar capreta de iamgenes si el slug del agente cambia y actualizar ruta en db
    private function renameAgentImageFolder(Agent $agent, string $newSlug, string $oldSlug): void {
        $disk = Storage::disk('supabase');
            
        $oldPath = "agents/{$oldSlug}";
        $newPath = "agents/{$newSlug}";
    
        $movedFiles = [];
        $copiedFiles = [];
        $oldFiles = $disk->allFiles($oldPath);


        // Crear una nueva carpeta, mover las imagenes a la nueva ruta y eliminar la antigua
        try {
            // Copiar archivos a la nueva ruta (sin borrar los viejos todavía)
            foreach ($disk->allFiles($oldPath) as $file) {
                $newFile = str_replace($oldPath . '/', $newPath . '/', $file);

                $contents = $disk->get($file);
                if ($contents === null || !$disk->put($newFile, $contents)) {
                    throw new \RuntimeException("No se pudo copiar el archivo: {$file}");
                }
            
                $copiedFiles[] = $newFile;
            }

            DB::transaction(function () use ($agent, $oldSlug, $newSlug) {    
                $agent->profile_photo = str_replace(
                    "agents/{$oldSlug}/",
                    "agents/{$newSlug}/",
                    $agent->profile_photo
                );
        
                $agent->agent_photo = str_replace(
                    "agents/{$oldSlug}/",
                    "agents/{$newSlug}/",
                    $agent->agent_photo
                );
        
                $agent->saveQuietly(); // Guarda sin disparar eventos de nuevo
                
                foreach ($agent->abilities as $ability) {
                    $ability->icon = str_replace(
                        "agents/{$oldSlug}/",
                        "agents/{$newSlug}/",
                        $ability->icon
                    );
                    $ability->save();
                }
            });
            // Si todo salió bien, eliminar los archivos de la carpeta antigua
            if (!empty($oldFiles)) {
                $disk->delete($oldFiles);
            }
        } catch (\Throwable $e) {
            // Borrar los archivos nuevos que se alcanzaron a crear
            if (!empty($copiedFiles)) {
                $disk->delete($copiedFiles);
            }
    
            throw new \RuntimeException('No se pudieron actualizar las imágenes del agente. Inténtalo nuevamente.', 0, $e);
        }
    }
}