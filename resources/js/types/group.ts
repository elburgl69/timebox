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

/** A group on the groups page. */
export type GroupSummary = {
    id: number;
    name: string;
    memberCount: number;
    /** Whether the signed-in user manages it. */
    isAdmin: boolean;
};

/** The group on its own page. */
export type GroupDetails = {
    id: number;
    name: string;
    /** Whether the signed-in user manages it. */
    isAdmin: boolean;
    /** False for the last administrator, who has to hand over or delete the group. */
    canLeave: boolean;
};

export type GroupMember = {
    id: number;
    name: string;
    email: string;
    isAdmin: boolean;
    /** The signed-in user. */
    isMe: boolean;
    /** YYYY-MM-DD. */
    joinedAt: string | null;
};
