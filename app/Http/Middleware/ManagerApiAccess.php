<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Default-deny gate for PG Managers on the owner API.
 *
 * An owner passes straight through. A manager may only call the routes listed
 * here, only when the owner granted the matching feature, and only while both
 * the manager and the owner account are active. Everything else (wallet
 * purchase, expenses, deposits, creating or deleting rooms and tenants,
 * managing other managers...) is refused, so an endpoint added later is closed
 * to managers until someone adds it on purpose.
 */
class ManagerApiAccess
{
    /** route => feature the owner must have granted ('' = any manager). */
    private const ALLOWED = [
        'GET owner/dashboard' => '',
        'GET owner/pg-analytics' => 'analytics',
        'GET owner/guide' => '',
        'GET owner/profile' => '',

        // the list only names the manager's own properties; tenants, rooms and rent need it
        'GET owner/properties' => '',
        'GET owner/properties/{id}' => 'properties',

        'GET owner/leads' => 'leads',
        'GET owner/leads/filters' => 'leads',
        'POST owner/leads/{id}/unlock' => 'leads',
        'POST owner/leads/{id}/report' => 'leads',
        'PATCH owner/leads/{id}/status' => 'leads',
        'POST owner/leads/{id}/remark' => 'leads',
        'GET owner/leads/{id}/timeline' => 'leads',
        'POST owner/leads/{id}/report-junk' => 'leads',
        'GET owner/wallet' => 'leads',

        'GET owner/rent' => 'rent',
        'GET owner/rent/{id}' => 'rent',
        'POST owner/rent/{id}/payment' => 'rent',
        'POST owner/rent/{id}/payment-otp' => 'rent',
        // the website lets a manager with the Rent Collection feature do these too;
        // deleting bills or payments, the Bill Archive and restoring stay with the owner
        'GET owner/rent/summary' => 'rent',
        'GET owner/rent/receipt/{paymentId}' => 'rent',
        'POST owner/rent' => 'rent',
        'POST owner/rent/generate-all' => 'rent',
        'POST owner/rent/{id}/reminder' => 'rent',

        'GET owner/tenants' => 'tenants',
        'GET owner/tenants/{id}' => 'tenants',

        // bookings and notice period go with tenants (checking in a booking adds a tenant: owner only, like Add Tenant)
        'GET owner/bookings' => 'tenants',
        'POST owner/bookings' => 'tenants',
        'GET owner/bookings/{id}' => 'tenants',
        'PATCH owner/bookings/{id}' => 'tenants',
        'POST owner/bookings/{id}/cancel' => 'tenants',
        'GET owner/notice-period' => 'tenants',
        'POST owner/notice-period/{tenantId}' => 'tenants',
        'POST owner/notice-period/{tenantId}/withdraw' => 'tenants',
        'POST owner/notice-period/{tenantId}/terms' => 'tenants',
        'GET owner/checkouts' => 'tenants',
        'GET owner/checkouts/tenant/{tenantId}' => 'tenants',
        'POST owner/checkouts/tenant/{tenantId}/otp' => 'tenants',
        'POST owner/checkouts/tenant/{tenantId}' => 'tenants',
        'GET owner/checkouts/{id}' => 'tenants',
        'POST owner/checkouts/{id}/pay' => 'tenants',
        'GET owner/checkouts/{id}/pdf' => 'tenants',

        'GET owner/rooms' => 'rooms',
        'GET owner/rooms/{id}' => 'rooms',

        'GET owner/complaints' => 'complaints',
        'GET owner/complaints/{id}' => 'complaints',
        'POST owner/complaints/{id}/status' => 'complaints',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'pg_manager') {
            return $next($request);
        }

        $owner = $user->owner_id ? \App\Models\User::find($user->owner_id) : null;
        if (!$user->is_active || !$owner || !$owner->is_active) {
            return response()->json(['success' => false, 'message' => 'This manager account is switched off. Please contact your owner.'], 403);
        }

        $uri = preg_replace('#^api/#', '', $request->route()?->uri() ?? '');
        $key = $request->method() . ' ' . $uri;

        if (!array_key_exists($key, self::ALLOWED)) {
            return response()->json(['success' => false, 'message' => 'This is only available to the owner.'], 403);
        }

        $feature = self::ALLOWED[$key];
        if ($feature !== '' && !$user->hasFeature($feature)) {
            return response()->json(['success' => false, 'message' => 'Your owner has not given you access to this.'], 403);
        }

        return $next($request);
    }
}
