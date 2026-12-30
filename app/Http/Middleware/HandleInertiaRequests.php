<?php

/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\ApplicationSetting;
use App\Models\Organisation;
use App\Models\TimeboxItem;
use App\Support\WebPush;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Laravel\Fortify\Features;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'sourceCodeUrl' => config('app.source_code_url'),
            'auth' => [
                'user' => $request->user(),
                'canManageApplication' => $request->user()?->can('manage-application') ?? false,
                // The organisations whose User admin the user opens, for the header's tab and its switcher.
                'administeredOrganisations' => $request->user()?->administeredOrganisations()
                    ->orderBy('name')
                    ->get(['organisations.id', 'organisations.name'])
                    ->map(fn (Organisation $organisation): array => ['id' => $organisation->id, 'name' => $organisation->name])
                    ->all() ?? [],
                'pendingInvitationCount' => $request->user()?->pendingInvitations()->count() ?? 0,
                'pendingFocusItemCount' => $request->user()?->pendingFocusItems()->count() ?? 0,
            ],
            // The key devices subscribe to alarms with; null when the server can't send them by web push.
            'webPushPublicKey' => WebPush::publicKey(),
            // The user's started time boxes whose alarm hasn't gone yet: the page also raises the alarm itself while
            // it is open, on time and without the push service. Partial reloads after starting or stopping need it.
            'timeboxAlarms' => Inertia::always(fn (): array => $request->user()?->timeboxItems()
                ->whereNotNull('started_at')
                ->whereNull('alarm_sent_at')
                ->orderBy('alarm_at')
                ->get()
                ->map(fn (TimeboxItem $item): array => [
                    'timeboxItemId' => $item->id,
                    'focusItemId' => $item->focus_item_id,
                    'title' => $item->title,
                    'date' => $item->starts_at->toDateString(),
                    'alarmAt' => $item->alarm_at?->toIso8601String(),
                ])
                ->all() ?? []),
            'locale' => app()->getLocale(),
            'locales' => Locale::options(),
            'canRegister' => Features::enabled(Features::registration())
                && ApplicationSetting::current()->registration_open,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // When the data was fetched, to the millisecond. The service worker keeps the calendar for offline use,
            // and a copy from its cache shows its age with this. The app also tells a copy from a fresh answer by it,
            // so the server's answer from the same second must differ. Partial reloads send it too, because they can
            // come from the cache as well.
            'generatedAt' => Inertia::always(fn (): string => now()->toRfc3339String(extended: true)),
        ];
    }
}
