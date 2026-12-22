export type User = {
    id: number;
    name: string;
    username: string | null;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    timezone: string;
    week_starts_on: 0 | 1;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
