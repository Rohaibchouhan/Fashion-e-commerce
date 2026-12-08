export interface Address {
  id: string;
  firstName: string;
  lastName: string;
  street: string;
  apartment?: string;
  city: string;
  state: string;
  zipCode: string;
  country: string;
  phone: string;
  isDefaultShipping?: boolean;
  isDefaultBilling?: boolean;
}

export interface UserRoleInfo {
  id: number;
  name: string;
  slug: string;
  description?: string;
}

export interface CustomerProfile {
  dateOfBirth: string | null;
  gender: "men" | "women" | "other" | "unspecified";
  preferredCurrency: string;
  marketingOptIn: boolean;
}

export interface User {
  id: string;
  name: string;
  firstName?: string;
  lastName?: string;
  email: string;
  phone?: string | null;
  avatar?: string | null;
  status?: "active" | "inactive" | "pending_activation" | "suspended";
  role?: string;
  roleSlug?: string;
  roles?: string[];
  customerProfile?: CustomerProfile | null;
  createdAt: string;
  emailVerifiedAt?: string | null;
  deletionRequestedAt?: string | null;
  ordersCount?: number;
  ordersTotal?: number;
  addresses: Address[];
}

export interface AuthState {
  user: User | null;
  isAuthenticated: boolean;
  token?: string;
}
