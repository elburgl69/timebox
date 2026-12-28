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

import { translatable } from '@/lib/i18n';

/** The membership models from the requirements (1.1–1.13); mirrors App\Enums\SubscriptionType. */
export type MembershipType = 'personal' | 'group' | 'organisation';

export type MembershipModel = {
    value: MembershipType;
    /** English keys: translate with __() where they are shown. */
    label: string;
    /** The membership's name, as the payment page shows it. */
    title: string;
    description: string;
    icon: string;
};

/** The membership models, in the order registration offers them. */
export const membershipModels: MembershipModel[] = [
    {
        value: 'personal',
        label: translatable('Personal'),
        title: translatable('Personal membership'),
        description: translatable('For one person, to plan your own work.'),
        icon: 'person',
    },
    {
        value: 'group',
        label: translatable('Group'),
        title: translatable('Group membership'),
        description: translatable(
            'Create a group and invite others to join it.',
        ),
        icon: 'group',
    },
    {
        value: 'organisation',
        label: translatable('Organisation'),
        title: translatable('Organisation membership'),
        description: translatable(
            'An organisation account with administrators who manage its users.',
        ),
        icon: 'business',
    },
];

/**
 * The membership model with this value, for its label, title, description and icon.
 *
 * @param value - "personal", "group" or "organisation".
 * @returns The model; the personal one for a value that has none.
 */
export function membershipModel(value: MembershipType): MembershipModel {
    return (
        membershipModels.find((model) => model.value === value) ??
        membershipModels[0]
    );
}
