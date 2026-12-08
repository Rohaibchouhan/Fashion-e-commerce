import { create } from "zustand";
import type { Notification } from "@/types/notification";
import { NotificationsService } from "@/services/notifications.service";
import {
  deleteBrowserFcmToken,
  getStoredFcmToken,
  isPushSupportedInBrowser,
  requestPermissionAndGetToken,
} from "@/lib/firebase-messaging";

export type RealtimeConnectionStatus =
  | "unconfigured"
  | "connecting"
  | "connected"
  | "reconnecting"
  | "disconnected";

interface NotificationStore {
  notifications: Notification[];
  unreadCount: number;
  currentPage: number;
  lastPage: number;
  total: number;
  isLoading: boolean;
  error: string | null;
  realtimeStatus: RealtimeConnectionStatus;
  isOpen: boolean;
  pushSupported: boolean;
  pushPermission: NotificationPermission | "unsupported";
  pushEnabled: boolean;
  isUpdatingPush: boolean;

  setNotifications: (notifs: Notification[], unreadCount?: number) => void;
  upsertNotification: (notif: Notification) => void;
  setRealtimeStatus: (status: RealtimeConnectionStatus) => void;
  fetchNotifications: (page?: number, append?: boolean) => Promise<void>;
  syncUnreadCount: () => Promise<void>;
  enablePushNotifications: () => Promise<boolean>;
  disablePushNotifications: () => Promise<void>;
  refreshPushState: () => void;
  markAsRead: (id: string) => Promise<void>;
  markAllAsRead: () => Promise<void>;
  toggleDropdown: () => void;
  closeDropdown: () => void;
  getUnreadCount: () => number;
  reset: () => void;
}

export const useNotificationStore = create<NotificationStore>()((set, get) => ({
  notifications: [],
  unreadCount: 0,
  currentPage: 1,
  lastPage: 1,
  total: 0,
  isLoading: false,
  error: null,
  realtimeStatus: "unconfigured",
  isOpen: false,
  pushSupported: false,
  pushPermission: "unsupported",
  pushEnabled: false,
  isUpdatingPush: false,

  setNotifications: (notifications, unreadCount) =>
    set({
      notifications,
      unreadCount:
        typeof unreadCount === "number"
          ? unreadCount
          : notifications.filter((n) => !n.read).length,
    }),

  upsertNotification: (notif) => {
    set((state) => {
      const exists = state.notifications.some((n) => n.id === notif.id);
      if (exists) {
        return {
          notifications: state.notifications.map((n) => (n.id === notif.id ? { ...n, ...notif } : n)),
        };
      }
      return {
        notifications: [notif, ...state.notifications],
        unreadCount: notif.read ? state.unreadCount : state.unreadCount + 1,
        total: state.total + 1,
      };
    });
  },

  setRealtimeStatus: (realtimeStatus) => set({ realtimeStatus }),

  fetchNotifications: async (page = 1, append = false) => {
    set({ isLoading: true, error: null });
    try {
      const result = await NotificationsService.getAll(page, 15);
      set((state) => {
        const merged = append
          ? [
              ...state.notifications,
              ...result.notifications.filter(
                (incoming) => !state.notifications.some((existing) => existing.id === incoming.id)
              ),
            ]
          : result.notifications;

        return {
          notifications: merged,
          unreadCount: result.unreadCount,
          currentPage: result.currentPage,
          lastPage: result.lastPage,
          total: result.total,
          isLoading: false,
          error: null,
        };
      });
    } catch (err: unknown) {
      const apiErr = err as { message?: string };
      set({
        isLoading: false,
        error: apiErr?.message || "Failed to load notifications.",
      });
    }
  },

  syncUnreadCount: async () => {
    try {
      const serverUnread = await NotificationsService.getUnreadCount();
      const prevUnread = get().unreadCount;
      set({ unreadCount: serverUnread });
      if (serverUnread !== prevUnread || get().isOpen) {
        await get().fetchNotifications(1);
      }
    } catch {
      // Ignore transient polling errors
    }
  },

  refreshPushState: () => {
    const supported = isPushSupportedInBrowser();
    const permission: NotificationPermission | "unsupported" =
      typeof window !== "undefined" && "Notification" in window
        ? Notification.permission
        : "unsupported";
    set({
      pushSupported: supported,
      pushPermission: permission,
      pushEnabled: supported && permission === "granted" && Boolean(getStoredFcmToken()),
    });
  },

  enablePushNotifications: async () => {
    if (!isPushSupportedInBrowser()) return false;
    set({ isUpdatingPush: true });
    try {
      const { permission, token } = await requestPermissionAndGetToken();
      if (permission === "granted" && token) {
        await NotificationsService.registerPushToken(token, "web");
        set({
          pushPermission: permission,
          pushEnabled: true,
          isUpdatingPush: false,
        });
        return true;
      }
      set({
        pushPermission: permission,
        pushEnabled: false,
        isUpdatingPush: false,
      });
      return false;
    } catch {
      set({ isUpdatingPush: false });
      return false;
    }
  },

  disablePushNotifications: async () => {
    set({ isUpdatingPush: true });
    try {
      const existingToken = await deleteBrowserFcmToken();
      if (existingToken) {
        await NotificationsService.removePushToken(existingToken);
      }
      set({ pushEnabled: false, isUpdatingPush: false });
    } catch {
      set({ isUpdatingPush: false });
    }
  },

  markAsRead: async (id) => {
    const target = get().notifications.find((n) => n.id === id);
    const wasUnread = target ? !target.read : false;

    set((state) => ({
      notifications: state.notifications.map((n) => (n.id === id ? { ...n, read: true } : n)),
      unreadCount: wasUnread ? Math.max(0, state.unreadCount - 1) : state.unreadCount,
    }));

    try {
      const serverUnread = await NotificationsService.markAsRead(id);
      if (typeof serverUnread === "number") {
        set({ unreadCount: serverUnread });
      }
    } catch {
      if (wasUnread) {
        set((state) => ({
          notifications: state.notifications.map((n) => (n.id === id ? { ...n, read: false } : n)),
          unreadCount: state.unreadCount + 1,
        }));
      }
    }
  },

  markAllAsRead: async () => {
    const prevNotifications = get().notifications;
    const prevUnread = get().unreadCount;

    set((state) => ({
      notifications: state.notifications.map((n) => ({ ...n, read: true })),
      unreadCount: 0,
    }));

    try {
      await NotificationsService.markAllAsRead();
    } catch {
      set({
        notifications: prevNotifications,
        unreadCount: prevUnread,
      });
    }
  },

  toggleDropdown: () => set((state) => ({ isOpen: !state.isOpen })),
  closeDropdown: () => set({ isOpen: false }),

  getUnreadCount: () => get().unreadCount,

  reset: () =>
    set({
      notifications: [],
      unreadCount: 0,
      currentPage: 1,
      lastPage: 1,
      total: 0,
      isLoading: false,
      error: null,
      isOpen: false,
      pushEnabled: false,
      pushPermission: "unsupported",
      isUpdatingPush: false,
    }),
}));
