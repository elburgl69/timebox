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
