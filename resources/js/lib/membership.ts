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

export function membershipModel(value: MembershipType): MembershipModel {
    return (
        membershipModels.find((model) => model.value === value) ??
        membershipModels[0]
    );
}
