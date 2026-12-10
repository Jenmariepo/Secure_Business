<?php

namespace App\Http\Controllers\Api;

use App\Models\Alert;
use App\Models\Asset;
use App\Models\AssetMonitoring;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class AssetMonitoringController extends ApiController
{
    private const ONLINE_SECONDS = 90;

    public function heartbeat(Request $request)
    {
        $authorization = (string) $request->header('Authorization');
        abort_unless(Str::startsWith($authorization, 'Bearer '), 401, 'Token de monitor no válido.');
        $plainToken = substr($authorization, 7);
        abort_if($plainToken === '', 401, 'Token de monitor no válido.');

        $monitor = AssetMonitoring::where('token_hash', hash('sha256', $plainToken))
            ->where('enabled', true)
            ->with('asset')
            ->first();
        abort_unless($monitor && $monitor->asset?->status === 'active', 401, 'Monitor desactivado o activo no disponible.');

        $data = $request->validate([
            'hostname' => 'required|string|max:120',
            'os' => 'nullable|string|max:180',
            'cpu_percent' => 'required|numeric|between:0,100',
            'memory_percent' => 'required|numeric|between:0,100',
            'disk_percent' => 'required|numeric|between:0,100',
            'uptime_seconds' => 'nullable|integer|min:0',
            'agent_version' => 'required|string|max:40',
        ]);

        $previous = $monitor->last_seen;
        $wasOffline = $previous && $previous->lt(now()->subSeconds(self::ONLINE_SECONDS));
        $monitor->update([
            'last_seen' => now(),
            'last_ip' => $request->ip(),
            'agent_version' => $data['agent_version'],
            'metrics' => collect($data)->except('agent_version')->all(),
        ]);

        if ($wasOffline) {
            $this->recordAlert($monitor->asset, 'Activo restablecido: ' . $monitor->asset->name,
                'El agente volvió a reportar desde ' . $data['hostname'] . '.');
        }

        $flags = $this->thresholdFlags($data);
        foreach ($flags as $flag) {
            $this->recordAlert($monitor->asset, 'Revisar activo: ' . $monitor->asset->name, $flag . ' · Equipo: ' . $data['hostname']);
        }

        return response()->json([
            'received' => true,
            'received_at' => $monitor->last_seen->toIso8601String(),
            'health' => $flags ? 'attention' : 'online',
            'flags' => $flags,
        ]);
    }

    public function statuses(Request $request)
    {
        $assets = $this->scoped(new Asset(), $request)->with('monitoring')->get(['id', 'name', 'status']);
        $cutoff = now()->subSeconds(self::ONLINE_SECONDS);

        return $assets->map(function (Asset $asset) use ($cutoff) {
            $monitor = $asset->monitoring;
            $lastSeen = $monitor?->last_seen;
            $online = $monitor?->enabled && $lastSeen && $lastSeen->gte($cutoff) && $asset->status === 'active';
            $metrics = $monitor?->metrics ?? [];
            $flags = $this->thresholdFlags($metrics);
            $status = !$monitor || !$monitor->enabled
                ? 'not_configured'
                : (!$lastSeen ? 'waiting' : (!$online ? 'offline' : ($flags ? 'attention' : 'online')));

            if ($monitor?->enabled && $asset->status === 'active' && $lastSeen && !$online) {
                $this->recordAlert($asset, 'Activo sin señal: ' . $asset->name,
                    'No se reciben reportes del equipo ' . ($metrics['hostname'] ?? $asset->name) . ' desde hace más de ' . self::ONLINE_SECONDS . ' segundos.');
            }

            return [
                'asset_id' => $asset->id,
                'status' => $status,
                'last_seen' => $lastSeen?->toIso8601String(),
                'metrics' => $metrics,
                'flags' => $flags,
                'agent_version' => $monitor?->agent_version,
            ];
        });
    }

public function issueToken(Request $request, int $id, AuditService $audit)
    {
        $asset = $this->scoped(new Asset(), $request)->findOrFail($id);
        $installerToken = Str::random(64);
        AssetMonitoring::updateOrCreate(['asset_id' => $asset->id], [
            'token_hash' => hash('sha256', Str::random(64)),
            'installer_token_hash' => hash('sha256', $installerToken),
            'installer_token_expires_at' => now()->addMinutes(30),
            'token_prefix' => 'pending-installer',
            'enabled' => true,
            'last_seen' => null,
            'last_ip' => null,
            'metrics' => null,
        ]);
        $audit->record($asset->organization_id, $request->user()->id, 'monitoring_installer_prepared', 'asset', $asset->id);

        return response()->json([
            'message' => 'Paquete de un solo uso preparado; vence en 30 minutos.',
            'installer_token' => $installerToken,
            'asset' => ['id' => $asset->id, 'name' => $asset->name],
        ], 201);
    }

    public function claimInstaller(Request $request)
    {
        $data = $request->validate(['installer_token' => 'required|string|size:64']);
        [$monitorToken, $assetId, $assetName] = DB::transaction(function () use ($data, $request) {
            $monitor = AssetMonitoring::where('installer_token_hash', hash('sha256', $data['installer_token']))
                ->where('enabled', true)
                ->where('installer_token_expires_at', '>', now())
                ->with('asset')
                ->lockForUpdate()
                ->first();
            abort_unless($monitor && $monitor->asset?->status === 'active', 401, 'El paquete venció o ya fue utilizado.');

            $monitorToken = Str::random(64);
            $assetId = $monitor->asset->id;
            $assetName = $monitor->asset->name;
            $monitor->update([
                'token_hash' => hash('sha256', $monitorToken),
                'installer_token_hash' => null,
                'installer_token_expires_at' => null,
                'token_prefix' => substr($monitorToken, 0, 12),
                'last_seen' => null,
                'last_ip' => $request->ip(),
            ]);

            return [$monitorToken, $assetId, $assetName];
        });

        return response()->json([
            'token' => $monitorToken,
            'asset' => ['id' => $assetId, 'name' => $assetName],
        ]);
    }
    public function revokeToken(Request $request, int $id, AuditService $audit)
    {
        $asset = $this->scoped(new Asset(), $request)->findOrFail($id);
        AssetMonitoring::where('asset_id', $asset->id)->delete();
        $audit->record($asset->organization_id, $request->user()->id, 'monitoring_token_revoked', 'asset', $asset->id);
        return response()->json(['message' => 'Monitorización desactivada y token revocado.']);
    }

    private function thresholdFlags(array $metrics): array
    {
        $flags = [];
        if (isset($metrics['cpu_percent']) && (float) $metrics['cpu_percent'] >= 90) $flags[] = 'CPU alta: ' . round((float) $metrics['cpu_percent']) . '%';
        if (isset($metrics['memory_percent']) && (float) $metrics['memory_percent'] >= 90) $flags[] = 'Memoria alta: ' . round((float) $metrics['memory_percent']) . '%';
        if (isset($metrics['disk_percent']) && (float) $metrics['disk_percent'] >= 95) $flags[] = 'Disco casi lleno: ' . round((float) $metrics['disk_percent']) . '%';
        return $flags;
    }

    private function recordAlert(Asset $asset, string $title, string $message): void
    {
        $exists = Alert::where('organization_id', $asset->organization_id)
            ->where('type', 'monitoring')
            ->where('title', $title)
            ->where('created_at', '>=', Carbon::now()->subHour())
            ->exists();
        if (!$exists) {
            Alert::create([
                'organization_id' => $asset->organization_id,
                'user_id' => null,
                'title' => Str::limit($title, 180),
                'message' => $message,
                'type' => 'monitoring',
                'is_read' => false,
            ]);
        }
    }
}
