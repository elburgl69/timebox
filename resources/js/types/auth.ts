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

import type { OrganisationReference } from './organisation';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    roepnaam: string | null;
    tussenvoegsel: string | null;
    naam: string | null;
    adres: string | null;
    postcode: string | null;
    woonplaats: string | null;
    mobiel: string | null;
    telefoon: string | null;
    land: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    canManageApplication: boolean;
    /** The organisations the user administers, by name: User admin opens the first, with a switcher for more. */
    administeredOrganisations: OrganisationReference[];
    /** Open invitations for the user's email address. */
    pendingInvitationCount: number;
    /** Focus items delegated to the user that wait for them to accept or decline them. */
    pendingFocusItemCount: number;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
