<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SuspiciousIp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Addresses caught by the form protection (rate limits, honeypot, form timer), with
 * blocking and unblocking.
 */
class SecurityController extends Controller
{
    public function index(Request $request): View
    {
        $show = $request->query('show');

        $ips = SuspiciousIp::query()
            ->when($show === 'blocked', fn ($query) => $query->where(fn ($inner) => $inner->where('blocked_forever', true)->orWhere('blocked_until', '>', now())))
            ->when(filled($request->query('ip')), fn ($query) => $query->where('ip', 'like', '%'.$request->query('ip').'%'))
            ->orderByDesc('last_seen_at')
            ->paginate(40)
            ->withQueryString();

        return view('admin.security.index', [
            'ips' => $ips,
            'show' => $show,
            'blockedCount' => SuspiciousIp::where(fn ($inner) => $inner->where('blocked_forever', true)->orWhere('blocked_until', '>', now()))->count(),
            'todayCount' => SuspiciousIp::where('last_seen_at', '>', now()->subDay())->count(),
            'yourIp' => $request->ip(),
        ]);
    }

    /**
     * Block an address from sending forms until staff unblock it.
     */
    public function block(SuspiciousIp $suspiciousIp): RedirectResponse
    {
        $suspiciousIp->update(['blocked_forever' => true]);

        return back()->with('status', "{$suspiciousIp->ip} is blocked from sending forms until you unblock it.");
    }

    /**
     * Let an address send forms again.
     */
    public function unblock(SuspiciousIp $suspiciousIp): RedirectResponse
    {
        $suspiciousIp->update(['blocked_forever' => false, 'blocked_until' => null, 'recent_hits' => 0]);

        return back()->with('status', "{$suspiciousIp->ip} can send forms again.");
    }

    /**
     * Remove an address from the list (it starts afresh if it is caught again).
     */
    public function destroy(SuspiciousIp $suspiciousIp): RedirectResponse
    {
        $suspiciousIp->delete();

        return back()->with('status', "{$suspiciousIp->ip} was removed from the list.");
    }

    /**
     * Remove addresses not seen for 30 days and not blocked.
     */
    public function clean(): RedirectResponse
    {
        $removed = SuspiciousIp::where('blocked_forever', false)
            ->where(fn ($query) => $query->whereNull('blocked_until')->orWhere('blocked_until', '<', now()))
            ->where('last_seen_at', '<', now()->subDays(30))
            ->delete();

        return back()->with('status', "{$removed} old ".str('address')->plural($removed).' removed.');
    }
}
