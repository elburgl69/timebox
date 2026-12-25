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
    /** Whether the user administers their organisation: shows User admin. */
    canManageOrganisation: boolean;
    /** Open invitations for the user's email address. */
    pendingInvitationCount: number;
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
