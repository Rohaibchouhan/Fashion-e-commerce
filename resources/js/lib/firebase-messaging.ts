const FCM_TOKEN_STORAGE_KEY = "wearday_fcm_token";

export interface ForegroundPushPayload {
  title?: string;
  body?: string;
  link?: string;
  type?: string;
  notification_id?: string;
}

function getFirebaseWebConfig() {
  const apiKey = process.env.NEXT_PUBLIC_FIREBASE_API_KEY;
  const projectId = process.env.NEXT_PUBLIC_FIREBASE_PROJECT_ID;
  const messagingSenderId = process.env.NEXT_PUBLIC_FIREBASE_MESSAGING_SENDER_ID;
  const appId = process.env.NEXT_PUBLIC_FIREBASE_APP_ID;
  const vapidKey = process.env.NEXT_PUBLIC_FIREBASE_VAPID_KEY;

  if (!apiKey || !projectId || !messagingSenderId || !appId || !vapidKey) {
    return null;
  }

  return {
    config: {
      apiKey,
      authDomain: process.env.NEXT_PUBLIC_FIREBASE_AUTH_DOMAIN || `${projectId}.firebaseapp.com`,
      projectId,
      messagingSenderId,
      appId,
    },
    vapidKey,
  };
}

export function isPushSupportedInBrowser(): boolean {
  return (
    typeof window !== "undefined" &&
    "Notification" in window &&
    "serviceWorker" in navigator &&
    getFirebaseWebConfig() !== null
  );
}

export function getStoredFcmToken(): string | null {
  if (typeof window === "undefined") return null;
  return localStorage.getItem(FCM_TOKEN_STORAGE_KEY);
}

export function setStoredFcmToken(token: string | null): void {
  if (typeof window === "undefined") return;
  if (token) {
    localStorage.setItem(FCM_TOKEN_STORAGE_KEY, token);
  } else {
    localStorage.removeItem(FCM_TOKEN_STORAGE_KEY);
  }
}

async function getMessagingInstance() {
  const cfg = getFirebaseWebConfig();
  if (!cfg || typeof window === "undefined") return null;

  const { initializeApp, getApps } = await import("firebase/app");
  const { getMessaging, isSupported } = await import("firebase/messaging");

  const supported = await isSupported().catch(() => false);
  if (!supported) return null;

  const app = getApps().length > 0 ? getApps()[0] : initializeApp(cfg.config);
  return {
    messaging: getMessaging(app),
    vapidKey: cfg.vapidKey,
  };
}

export async function registerServiceWorkerAndGetToken(): Promise<string | null> {
  if (!isPushSupportedInBrowser()) return null;
  if (Notification.permission !== "granted") return null;

  const instance = await getMessagingInstance();
  if (!instance) return null;

  const registration = await navigator.serviceWorker.register("/firebase-messaging-sw.js");
  const { getToken } = await import("firebase/messaging");

  const token = await getToken(instance.messaging, {
    vapidKey: instance.vapidKey,
    serviceWorkerRegistration: registration,
  });

  if (token) {
    setStoredFcmToken(token);
    return token;
  }

  return null;
}

export async function requestPermissionAndGetToken(): Promise<{
  permission: NotificationPermission;
  token: string | null;
}> {
  if (typeof window === "undefined" || !("Notification" in window)) {
    return { permission: "denied", token: null };
  }

  const permission = await Notification.requestPermission();
  if (permission !== "granted") {
    return { permission, token: null };
  }

  const token = await registerServiceWorkerAndGetToken();
  return { permission, token };
}

export async function deleteBrowserFcmToken(): Promise<string | null> {
  const existing = getStoredFcmToken();
  try {
    const instance = await getMessagingInstance();
    if (instance) {
      const { deleteToken } = await import("firebase/messaging");
      await deleteToken(instance.messaging);
    }
  } catch {
    // Ignore browser cleanup failure; server-side deletion still proceeds
  } finally {
    setStoredFcmToken(null);
  }
  return existing;
}

export async function subscribeForegroundMessages(
  callback: (payload: ForegroundPushPayload) => void
): Promise<() => void> {
  const instance = await getMessagingInstance();
  if (!instance) {
    return () => {};
  }

  const { onMessage } = await import("firebase/messaging");
  return onMessage(instance.messaging, (msg: { data?: Record<string, string>; notification?: { title?: string; body?: string } }) => {
    const data = msg?.data || {};
    const notification = msg?.notification || {};
    callback({
      title: notification.title || data.title,
      body: notification.body || data.body,
      link: data.link,
      type: data.type,
      notification_id: data.notification_id,
    });
  });
}
