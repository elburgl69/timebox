/** The membership models from the requirements (1.1–1.13); mirrors App\Enums\SubscriptionType. */
export type MembershipType = 'personal' | 'group' | 'organisation';

export type MembershipModel = {
    value: MembershipType;
    label: string;
    description: string;
    icon: string;
};

export const membershipModels: MembershipModel[] = [
    {
        value: 'personal',
        label: 'Personal',
        description: 'For one person, to plan your own work.',
        icon: 'person',
    },
    {
        value: 'group',
        label: 'Group',
        description: 'Create a group and invite others to join it.',
        icon: 'group',
    },
    {
        value: 'organisation',
        label: 'Organisation',
        description:
            'An organisation account with administrators who manage its users.',
        icon: 'business',
    },
];

export function membershipModel(value: MembershipType): MembershipModel {
    return (
        membershipModels.find((model) => model.value === value) ??
        membershipModels[0]
    );
}
