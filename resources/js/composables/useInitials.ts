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

export type UseInitialsReturn = {
    getInitials: (fullName?: string) => string;
};

/** The first character of a word, counting an emoji or an accented letter as one. */
function getInitial(name: string): string {
    return Array.from(name)[0] ?? '';
}

/**
 * The initials for an avatar: the first letters of the first and the last word of a name, or the first letter
 * of a name of one word, in capitals.
 *
 * @param fullName - The person's name.
 * @returns The initials, like "SV" for "Sanne de Vries"; empty for an empty or missing name.
 */
export function getInitials(fullName?: string): string {
    if (!fullName) {
        return '';
    }

    const names = fullName.trim().split(/\s+/u).filter(Boolean);

    if (names.length === 0) {
        return '';
    }

    if (names.length === 1) {
        return getInitial(names[0]).toUpperCase();
    }

    return `${getInitial(names[0])}${getInitial(names[names.length - 1])}`.toUpperCase();
}

/** getInitials(), the composable way. */
export function useInitials(): UseInitialsReturn {
    return { getInitials };
}
