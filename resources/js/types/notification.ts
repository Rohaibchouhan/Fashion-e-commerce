export type NotificationType =
  | "order_update"
  | "order"
  | "shipping"
  | "returns"
  | "payment"
  | "price_drop"
  | "promo"
  | "security"
  | "restock"
  | "info";

export interface Notification {
  id: string;
  type: NotificationType | string;
  title: string;
  message: string;
  timestamp: string;
  createdAt?: string;
  read: boolean;
  readAt?: string | null;
  link?: string | null;
  extra?: Record<string, unknown> | null;
  data?: {
    orderId?: string;
    orderNumber?: string;
    status?: string;
    productId?: string;
  };
}
