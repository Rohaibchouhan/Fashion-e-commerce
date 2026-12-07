import { create } from "zustand";
import { persist, createJSONStorage } from "zustand/middleware";
import { User, Address } from "@/types/auth";
import { ApiClient, ApiError } from "@/services/api-client";
import { AuthService } from "@/services/auth.service";
import { NotificationsService } from "@/services/notifications.service";
import { deleteBrowserFcmToken, getStoredFcmToken } from "@/lib/firebase-messaging";

interface AuthStore {
  user: User | null;
  isAuthenticated: boolean;
  token: string | null;
  isHydratingProfile: boolean;
  hasHydratedProfile: boolean;
  profileError: string | null;

  // Actions
  setAuth: (user: User, token: string) => void;
  login: (userOrEmail: User | string, tokenOrName?: string) => void;
  register: (name: string, email: string) => void;
  logout: () => void;
  updateUser: (data: Partial<User>) => void;
  refreshUser: () => Promise<void>;
  addAddress: (address: Address) => void;
  updateAddress: (id: string, updated: Address) => void;
  removeAddress: (id: string) => void;
  setDefaultAddress: (id: string) => void;
}

export const useAuthStore = create<AuthStore>()(
  persist(
    (set, get) => ({
      user: null,
      isAuthenticated: false,
      token: null,
      isHydratingProfile: false,
      hasHydratedProfile: false,
      profileError: null,

      setAuth: (user: User, token: string) => {
        ApiClient.setAuthToken(token);
        set({
          user,
          isAuthenticated: true,
          token,
          isHydratingProfile: false,
          hasHydratedProfile: true,
          profileError: null,
        });
      },

      login: (userOrEmail: User | string, tokenOrName?: string) => {
        if (typeof userOrEmail === "object") {
          const token = tokenOrName || "";
          ApiClient.setAuthToken(token);
          set({
            user: userOrEmail,
            isAuthenticated: true,
            token,
            isHydratingProfile: false,
            hasHydratedProfile: true,
            profileError: null,
          });
        }
      },

      register: (name: string, email: string) => {
        // Registered users receive official credentials from API responses
      },

      logout: () => {
        const storedFcm = getStoredFcmToken();
        if (storedFcm) {
          NotificationsService.removePushToken(storedFcm).catch(() => {});
        }
        void deleteBrowserFcmToken();
        AuthService.logout().catch(() => {});
        ApiClient.setAuthToken(null);
        ApiClient.rotateSessionId();
        set({
          user: null,
          isAuthenticated: false,
          token: null,
          isHydratingProfile: false,
          hasHydratedProfile: false,
          profileError: null,
        });
      },

      updateUser: (data) => {
        const current = get().user;
        if (current) {
          set({ user: { ...current, ...data }, profileError: null });
        }
      },

      refreshUser: async () => {
        const token = get().token || ApiClient.getAuthToken();
        if (!token) {
          set({
            user: null,
            isAuthenticated: false,
            token: null,
            isHydratingProfile: false,
            hasHydratedProfile: false,
            profileError: null,
          });
          return;
        }

        if (get().isHydratingProfile) return;

        set({ isHydratingProfile: true, profileError: null });
        try {
          const user = await AuthService.getCurrentUser();
          set({
            user,
            isAuthenticated: true,
            isHydratingProfile: false,
            hasHydratedProfile: true,
            profileError: null,
          });
        } catch (err: unknown) {
          if (err instanceof ApiError && (err.status === 401 || err.status === 403)) {
            get().logout();
            return;
          }
          const message =
            err instanceof Error ? err.message : "Failed to load your account profile.";
          set({
            isHydratingProfile: false,
            hasHydratedProfile: true,
            profileError: message,
          });
        }
      },

      addAddress: (address: Address) => {
        const current = get().user;
        if (!current) return;
        const addresses: Address[] = (current.addresses || []).map((a) => ({
          ...a,
          isDefaultShipping: address.isDefaultShipping ? false : a.isDefaultShipping,
          isDefaultBilling: address.isDefaultBilling ? false : a.isDefaultBilling,
        }));
        addresses.push(address);
        set({ user: { ...current, addresses } });
      },

      updateAddress: (id: string, updated: Address) => {
        const current = get().user;
        if (!current) return;
        const addresses = (current.addresses || []).map((a) => {
          if (a.id === id) return updated;
          return {
            ...a,
            isDefaultShipping: updated.isDefaultShipping ? false : a.isDefaultShipping,
            isDefaultBilling: updated.isDefaultBilling ? false : a.isDefaultBilling,
          };
        });
        set({ user: { ...current, addresses } });
      },

      removeAddress: (id: string) => {
        const current = get().user;
        if (!current) return;
        set({
          user: {
            ...current,
            addresses: (current.addresses || []).filter((a) => a.id !== id),
          },
        });
      },

      setDefaultAddress: (id: string) => {
        const current = get().user;
        if (!current) return;
        const updated = (current.addresses || []).map((a) => ({
          ...a,
          isDefaultShipping: a.id === id,
        }));
        set({ user: { ...current, addresses: updated } });
      },
    }),
    {
      name: "wearday_auth_storage",
      storage: createJSONStorage(() => localStorage),
      partialize: (state) => ({
        user: state.user,
        isAuthenticated: state.isAuthenticated,
        token: state.token,
      }),
      onRehydrateStorage: () => (state) => {
        if (state?.token) {
          ApiClient.setAuthToken(state.token);
        }
      },
    }
  )
);
