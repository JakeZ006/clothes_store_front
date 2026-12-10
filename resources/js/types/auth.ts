// The logged-in account, shared on every page by HandleInertiaRequests.
export type UserRole = 'customer' | 'picker' | 'admin';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
};

export type Auth = {
    // null for a guest, who can fill a cart but not check out.
    user: User | null;
};
