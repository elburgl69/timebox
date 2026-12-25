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

/** The organisation settings an administrator edits. */
export type OrganisationSettings = {
    name: string;
    members_can_create_groups: boolean;
    members_can_invite_outsiders: boolean;
};
