<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512'], 'platform' => ['nullable', 'in:android,ios']]);
        UserDeviceToken::updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'] ?? 'android', 'last_seen_at' => now()],
        );
        return response()->json(['message' => 'Perangkat notifikasi terdaftar.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);
        UserDeviceToken::where('user_id', $request->user()->id)->where('token', $data['token'])->delete();
        return response()->json(['message' => 'Perangkat notifikasi dilepas.']);
    }
}
