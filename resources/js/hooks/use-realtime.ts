"use client";

import { useEffect, useRef } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { useNotificationStore } from "@/stores/notification-store";
import { useWishlistStore } from "@/stores/wishlist-store";
import { useAuthStore } from "@/stores/auth-store";
import { NotificationsService } from "@/services/notifications.service";
import {
  getStoredFcmToken,
  isPushSupportedInBrowser,
  registerServiceWorkerAndGetToken,
  setStoredFcmToken,
  subscribeForegroundMessages,
} from "@/lib/firebase-messaging";
import { toast } from "@/components/ui/toast";

const POLL_INTERVAL_MS = 45000;

export function useRealtime() {
  const queryClient = useQueryClient();
  const { user, isAuthenticated } = useAuthStore();
  const fetchNotifications = useNotificationStore((s) => s.fetchNotifications);
  const syncUnreadCount = useNotificationStore((s) => s.syncUnreadCount);
  const refreshPushState = useNotificationStore((s) => s.refreshPushState);
  const setRealtimeStatus = useNotificationStore((s) => s.setRealtimeStatus);
  const resetNotifications = useNotificationStore((s) => s.reset);
  const fetchWishlist = useWishlistStore((s) => s.fetchWishlist);
  const resetWishlist = useWishlistStore((s) => s.reset);
  const pollTimerRef = useRef<ReturnType<typeof setInterval> | null>(null);

  useEffect(() => {
    if (!isAuthenticated || !user?.id) {
      if (pollTimerRef.current) {
        clearInterval(pollTimerRef.current);
        pollTimerRef.current = null;
      }
      setRealtimeStatus("disconnected");
      resetNotifications();
      resetWishlist();
      return;
    }

    setRealtimeStatus("connected");
    refreshPushState();
    void fetchNotifications(1);
    void fetchWishlist();

    // Sync existing FCM token silently ONLY if user already granted permission
    if (
      isPushSupportedInBrowser() &&
      typeof Notification !== "undefined" &&
      Notification.permission === "granted"
    ) {
      void registerServiceWorkerAndGetToken()
        .then(async (token) => {
          if (token) {
            await NotificationsService.registerPushToken(token, "web");
            refreshPushState();
          }
        })
        .catch(() => {});
    } else if (getStoredFcmToken() && typeof Notification !== "undefined" && Notification.permission !== "granted") {
      const stale = getStoredFcmToken();
      if (stale) {
        void NotificationsService.removePushToken(stale)
          .catch(() => {})
          .finally(() => {
            setStoredFcmToken(null);
          });
      }
    }

    let unsubscribeForeground: () => void = () => {};
    let active = true;

    void subscribeForegroundMessages((payload) => {
      if (!active) return;
      if (payload.title) {
        toast.info(payload.title, payload.body);
      }
      void fetchNotifications(1);
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["orders"] });
      queryClient.invalidateQueries({ queryKey: ["returns"] });
    }).then((unsub) => {
      if (active) {
        unsubscribeForeground = unsub;
      } else {
        unsub();
      }
    });

    const runVisiblePoll = () => {
      if (typeof document !== "undefined" && document.visibilityState === "visible") {
        void syncUnreadCount();
      }
    };

    pollTimerRef.current = setInterval(runVisiblePoll, POLL_INTERVAL_MS);

    const handleVisibilityOrFocus = () => {
      if (document.visibilityState === "visible") {
        void syncUnreadCount();
      }
    };

    window.addEventListener("focus", handleVisibilityOrFocus);
    document.addEventListener("visibilitychange", handleVisibilityOrFocus);

    return () => {
      active = false;
      unsubscribeForeground();
      if (pollTimerRef.current) {
        clearInterval(pollTimerRef.current);
        pollTimerRef.current = null;
      }
      window.removeEventListener("focus", handleVisibilityOrFocus);
      document.removeEventListener("visibilitychange", handleVisibilityOrFocus);
    };
  }, [
    isAuthenticated,
    user?.id,
    fetchNotifications,
    syncUnreadCount,
    refreshPushState,
    setRealtimeStatus,
    resetNotifications,
    fetchWishlist,
    resetWishlist,
    queryClient,
  ]);
}
