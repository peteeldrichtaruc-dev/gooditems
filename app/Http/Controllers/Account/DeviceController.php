<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\DestroyOtherDevicesRequest;
use App\Support\DeviceLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Signed-in devices. Each row in the sessions table is one browser signed in to
 * the account. Signing out the others deletes their rows and rotates the
 * "remember me" token, so the cookies they hold stop signing them back in.
 */
class DeviceController extends Controller
{
    public function index(Request $request): Response
    {
        // Only the database session driver keeps one row per browser we can list.
        $supported = config('session.driver') === 'database';

        return Inertia::render('Account/Devices/Index', [
            'devices' => $supported ? $this->signedInDevices($request) : [],
            'supported' => $supported,
            'status' => session('status'),
        ]);
    }

    public function destroyOthers(DestroyOtherDevicesRequest $request): RedirectResponse
    {
        $user = $request->user();

        $signedOut = DB::transaction(function () use ($request, $user): int {
            $removed = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();

            $user->setRememberToken(Str::random(60));
            $user->save();

            return $removed;
        });

        return to_route('account.devices.index')->with(
            'status',
            $signedOut === 0
                ? 'You’re only signed in on this device.'
                : "Signed out of {$signedOut} other " . Str::plural('device', $signedOut) . '.',
        );
    }

    /** @return list<array{device: string, mobile: bool, ip: string|null, last_active: string, current: bool}> */
    private function signedInDevices(Request $request): array
    {
        $currentId = $request->session()->getId();

        return DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(function ($session) use ($currentId): array {
                $device = DeviceLabel::of($session->user_agent);

                return [
                    'device' => $device['label'],
                    'mobile' => $device['mobile'],
                    'ip' => $session->ip_address,
                    'last_active' => Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    'current' => $session->id === $currentId,
                ];
            })
            ->values()
            ->all();
    }
}
