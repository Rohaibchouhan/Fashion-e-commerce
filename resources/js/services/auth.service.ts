import { User, Address } from "@/types/auth";
import { ApiClient } from "@/services/api-client";

export class AuthService {
  /**
   * Log into customer or admin account.
   */
  static async login(email: string, password: string): Promise<{ user: User; token: string }> {
    const res = await ApiClient.post<{ user: User; token: string }>("/auth/login", {
      email,
      password,
    });

    const data = res.data;
    if (data?.token) {
      ApiClient.setAuthToken(data.token);
    }
    return data;
  }

  /**
   * Register a new customer account.
   */
  static async register(
    name: string,
    email: string,
    password: string,
    phone?: string
  ): Promise<{ user: User; token: string | null; requires_activation?: boolean }> {
    const res = await ApiClient.post<{ user: User; token: string | null; requires_activation?: boolean }>("/auth/register", {
      name,
      email,
      password,
      phone,
    });

    const data = res.data;
    if (data?.token) {
      ApiClient.setAuthToken(data.token);
    }
    return data;
  }

  static async verifyActivationOtp(email: string, code: string): Promise<{ user: User; token: string }> {
    const res = await ApiClient.post<{ user: User; token: string }>("/auth/activation/verify", {
      email,
      code,
    });

    const data = res.data;
    if (data?.token) {
      ApiClient.setAuthToken(data.token);
    }
    return data;
  }

  static async resendActivationOtp(email: string): Promise<{ success: boolean; message: string }> {
    const res = await ApiClient.post<{ success: boolean; message: string }>("/auth/activation/resend", {
      email,
    });
    return {
      success: res.success,
      message: res.message || "Verification code sent.",
    };
  }

  /**
   * Fetch authenticated user details.
   */
  static async getCurrentUser(): Promise<User> {
    const res = await ApiClient.get<User>("/auth/me");
    return res.data;
  }

  /**
   * Log out of current session.
   */
  static async logout(): Promise<void> {
    try {
      await ApiClient.post("/auth/logout");
    } finally {
      ApiClient.setAuthToken(null);
      ApiClient.rotateSessionId();
    }
  }

  /**
   * Send password reset email instructions.
   */
  static async forgotPassword(email: string): Promise<{ success: boolean; message: string }> {
    const res = await ApiClient.post<{ success: boolean; message: string }>("/auth/forgot-password", {
      email,
    });
    return {
      success: res.success,
      message: res.message || `Password reset instructions sent to ${email}.`,
    };
  }

  /**
   * Reset password with reset token.
   */
  static async resetPassword(
    token: string,
    newPassword: string,
    email?: string,
    confirmPassword?: string
  ): Promise<{ success: boolean }> {
    const res = await ApiClient.post<{ success: boolean }>("/auth/reset-password", {
      token,
      email: email || "",
      password: newPassword,
      password_confirmation: confirmPassword ?? "",
    });
    return { success: res.success };
  }

  /**
   * Update profile information.
   */
  static async updateProfile(data: Partial<User>): Promise<User> {
    const res = await ApiClient.put<User>("/auth/profile", data);
    return res.data;
  }

  /**
   * Change user password.
   */
  static async changePassword(currentPassword: string, newPassword: string, newPasswordConfirmation?: string): Promise<void> {
    await ApiClient.post("/auth/change-password", {
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: newPasswordConfirmation || newPassword,
    });
  }

  private static normalizeAddress(raw: Record<string, unknown>): Address {
    return {
      id: String(raw?.id ?? ""),
      firstName: String(raw?.firstName ?? raw?.first_name ?? ""),
      lastName: String(raw?.lastName ?? raw?.last_name ?? ""),
      street: String(raw?.street ?? ""),
      apartment: String(raw?.apartment ?? ""),
      city: String(raw?.city ?? ""),
      state: String(raw?.state ?? ""),
      zipCode: String(raw?.zipCode ?? raw?.zip_code ?? ""),
      country: String(raw?.country ?? ""),
      phone: String(raw?.phone ?? ""),
      isDefaultShipping: Boolean(raw?.isDefaultShipping ?? raw?.is_default_shipping ?? false),
      isDefaultBilling: Boolean(raw?.isDefaultBilling ?? raw?.is_default_billing ?? false),
    };
  }

  /**
   * Add a new saved address.
   */
  static async addAddress(address: Omit<Address, "id">): Promise<Address> {
    const res = await ApiClient.post<Record<string, unknown>>("/auth/addresses", {
      first_name: address.firstName.trim(),
      last_name: address.lastName.trim(),
      street: address.street.trim(),
      apartment: address.apartment?.trim() || null,
      city: address.city.trim(),
      state: address.state.trim(),
      zip_code: address.zipCode.trim(),
      country: address.country.trim(),
      phone: address.phone?.trim() || null,
      is_default_shipping: address.isDefaultShipping,
      is_default_billing: address.isDefaultBilling,
    });
    return this.normalizeAddress(res.data);
  }

  /**
   * Update an existing address.
   */
  static async updateAddress(id: string, address: Partial<Address>): Promise<Address> {
    const payload: Record<string, string | boolean | null | undefined> = {};
    if (address.firstName !== undefined) payload.first_name = address.firstName.trim();
    if (address.lastName !== undefined) payload.last_name = address.lastName.trim();
    if (address.street !== undefined) payload.street = address.street.trim();
    if (address.apartment !== undefined) payload.apartment = address.apartment?.trim() || null;
    if (address.city !== undefined) payload.city = address.city.trim();
    if (address.state !== undefined) payload.state = address.state.trim();
    if (address.zipCode !== undefined) payload.zip_code = address.zipCode.trim();
    if (address.country !== undefined) payload.country = address.country.trim();
    if (address.phone !== undefined) payload.phone = address.phone?.trim() || null;
    if (address.isDefaultShipping !== undefined) payload.is_default_shipping = address.isDefaultShipping;
    if (address.isDefaultBilling !== undefined) payload.is_default_billing = address.isDefaultBilling;

    const res = await ApiClient.put<Record<string, unknown>>(`/auth/addresses/${id}`, payload);
    return this.normalizeAddress(res.data);
  }

  /**
   * Delete an existing address.
   */
  static async deleteAddress(id: string): Promise<void> {
    await ApiClient.delete(`/auth/addresses/${id}`);
  }

  /**
   * Submit an authenticated account deletion request for administrative review.
   */
  static async requestAccountDeletion(
    currentPassword: string
  ): Promise<{ message: string; deletionRequestedAt: string | null }> {
    const res = await ApiClient.post<{ deletionRequestedAt?: string | null }>(
      "/auth/delete-account-request",
      {
        current_password: currentPassword,
      }
    );
    return {
      message:
        res.message ||
        "Account deletion request received and pending administrative review.",
      deletionRequestedAt: res.data?.deletionRequestedAt ?? null,
    };
  }
}

export class CustomersService {
  static async getCurrent(): Promise<User> {
    return AuthService.getCurrentUser();
  }
}
