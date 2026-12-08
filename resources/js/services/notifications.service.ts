import { Notification } from "@/types/notification";
import { apiClient } from "./api-client";

export interface NotificationPageResult {
  notifications: Notification[];
  unreadCount: number;
  currentPage: number;
  lastPage: number;
  total: number;
}

export class NotificationsService {
  static async getAll(page = 1, perPage = 15): Promise<NotificationPageResult> {
    const res = await apiClient.get<Notification[]>("/notifications", {
      page,
      per_page: perPage,
    });

    const meta = (res.meta as Record<string, unknown> | undefined) || {};
    const list = Array.isArray(res.data) ? res.data : [];

    return {
      notifications: list.map((item) => ({
        ...item,
        timestamp: item.timestamp || item.createdAt || new Date().toISOString(),
      })),
      unreadCount: typeof meta.unread_count === "number" ? meta.unread_count : list.filter((n) => !n.read).length,
      currentPage: typeof meta.current_page === "number" ? meta.current_page : page,
      lastPage: typeof meta.last_page === "number" ? meta.last_page : 1,
      total: typeof meta.total === "number" ? meta.total : list.length,
    };
  }

  static async getUnreadCount(): Promise<number> {
    const res = await apiClient.get<{ unread_count?: number }>("/notifications/unread-count");
    if (typeof res.data?.unread_count === "number") {
      return res.data.unread_count;
    }
    const raw = res as unknown as { unread_count?: number };
    if (typeof raw.unread_count === "number") {
      return raw.unread_count;
    }
    return 0;
  }

  static async markAsRead(id: string): Promise<number | null> {
    const res = await apiClient.post<{ unread_count?: number }>(`/notifications/${encodeURIComponent(id)}/read`);
    const raw = res as unknown as { unread_count?: number };
    return typeof raw.unread_count === "number" ? raw.unread_count : null;
  }

  static async markAllAsRead(): Promise<void> {
    await apiClient.post("/notifications/read-all");
  }

  static async registerPushToken(token: string, platform: "web" | "android" | "ios" = "web"): Promise<void> {
    await apiClient.post("/notifications/push-tokens", { token, platform });
  }

  static async removePushToken(token: string): Promise<void> {
    await apiClient.delete("/notifications/push-tokens", { body: { token } });
  }
}
