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

/** An organisation by id and name, as the User admin switcher lists it. */
export type OrganisationReference = {
    id: number;
    name: string;
};

/** The organisation on the user admin page, with its seats (requirement 1.8). */
export type OrganisationSummary = {
    id: number;
    name: string;
    /** Null is unlimited. */
    seatLimit: number | null;
    /** Members plus invitations that can still be accepted. */
    seatsUsed: number;
};

export type OrganisationMember = {
    id: number;
    name: string;
    email: string;
    isAdmin: boolean;
    /** Requirement 1.12. */
    canCreateGroups: boolean;
    /** May invite people outside the organisation to groups (requirement 1.13). */
    canInviteOutsiders: boolean;
    /** The signed-in administrator. */
    isMe: boolean;
    /** YYYY-MM-DD. */
    joinedAt: string | null;
};

/** An invitation as user admin or a group's page lists it: not answered yet, possibly expired. */
export type OrganisationInvitation = {
    id: number;
    email: string;
    isAdmin: boolean;
    invitedBy: string | null;
    /** YYYY-MM-DD. */
    expiresAt: string;
    isExpired: boolean;
};

/** An invitation to an organisation or a group, as the invited person sees it. */
export type ReceivedInvitation = {
    id: number;
    email: string;
    kind: 'organisation' | 'group';
    /** The organisation's or group's name. */
    name: string;
    invitedBy: string | null;
    isAdmin: boolean;
    /** YYYY-MM-DD. */
    expiresAt: string;
};

/** An organisation the user belongs to, as their profile lists it. */
export type UserOrganisation = OrganisationReference & {
    isAdmin: boolean;
    /** The last administrator can't leave (requirement 1.9). */
    canLeave: boolean;
};

/** The organisation settings an administrator edits. */
export type OrganisationSettings = {
    name: string;
    members_can_create_groups: boolean;
    members_can_invite_outsiders: boolean;
};

/** An organisation as the application administrator's Organisations page lists it. */
export type OrganisationOverview = {
    id: number;
    name: string;
    /** Null is unlimited (requirement 1.8). */
    seatLimit: number | null;
    /** Members plus invitations that can still be accepted. */
    seatsUsed: number;
    memberCount: number;
    /** The administrators' names. */
    administrators: string[];
    /** Open invitations to become one of its administrators. */
    administratorInvitations: {
        id: number;
        email: string;
        /** YYYY-MM-DD. */
        expiresAt: string;
    }[];
};
