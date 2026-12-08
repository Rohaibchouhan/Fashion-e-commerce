import { Order, OrderStatus } from "@/types/order";
import { apiClient, ApiError } from "./api-client";
import { classifyApiError, ClassifiedApiError } from "@/lib/api-error";

export interface OrderConfirmationResult {
  order: Order | null;
  errorStatus: number | null;
  errorMessage: string | null;
}

function getStoredConfirmationToken(orderIdentifier: string): string | null {
  if (typeof window === "undefined") return null;
  try {
    const raw = sessionStorage.getItem("wearday_order_confirm_tokens");
    if (!raw) return null;
    const map = JSON.parse(raw);
    const val = map?.[String(orderIdentifier)];
    return typeof val === "string" && val.length > 0 ? val : null;
  } catch {
    return null;
  }
}

export class OrdersService {
  static async getAll(statusFilter?: string): Promise<Order[]> {
    try {
      const params: Record<string, string> = {};
      if (statusFilter && statusFilter !== "all") {
        params.status = statusFilter;
      }
      const res = await apiClient.get<Order[]>("/orders", params);
      return Array.isArray(res.data) ? res.data : [];
    } catch {
      return [];
    }
  }

  static async getById(id: string): Promise<Order | null> {
    try {
      const res = await apiClient.get<Order>(`/orders/${encodeURIComponent(id)}`);
      return res.data || null;
    } catch {
      return null;
    }
  }

  static async getByIdDetailed(
    id: string
  ): Promise<{ order: Order | null; error: ClassifiedApiError | null }> {
    try {
      const res = await apiClient.get<Order>(`/orders/${encodeURIComponent(id)}`);
      if (!res.data) {
        return {
          order: null,
          error: classifyApiError(new ApiError("Order not found.", 404), "order"),
        };
      }
      return { order: res.data, error: null };
    } catch (err) {
      return {
        order: null,
        error: classifyApiError(err, "order"),
      };
    }
  }

  static async getConfirmation(orderIdentifier: string): Promise<OrderConfirmationResult> {
    const token = getStoredConfirmationToken(orderIdentifier);
    try {
      const res = await apiClient.post<Order>(
        `/orders/${encodeURIComponent(orderIdentifier)}/confirmation`,
        token ? { confirmation_token: token } : {},
        token ? { headers: { "X-Order-Confirmation-Token": token } } : undefined
      );
      return {
        order: res.data || null,
        errorStatus: null,
        errorMessage: null,
      };
    } catch (err) {
      if (err instanceof ApiError) {
        return {
          order: null,
          errorStatus: err.status,
          errorMessage: err.message,
        };
      }
      return {
        order: null,
        errorStatus: 500,
        errorMessage: "Unable to load order confirmation.",
      };
    }
  }

  static async track(orderNumber: string, emailOrZip?: string): Promise<Order | null> {
    const res = await apiClient.post<Order>("/orders/track", {
      order_number: orderNumber.trim(),
      email_or_zip: (emailOrZip || "").trim(),
    });
    return res.data || null;
  }

  static async cancelOrder(
    orderNumber: string,
    reason: string
  ): Promise<{ order: Order; message: string }> {
    const trimmedReason = reason.trim();
    if (!trimmedReason) {
      throw new Error("Please provide a reason for cancelling this order.");
    }
    const res = await apiClient.post<Order>(
      `/orders/${encodeURIComponent(orderNumber)}/cancel`,
      { reason: trimmedReason }
    );
    if (!res.data) {
      throw new Error("Order cancellation response was empty.");
    }
    return {
      order: res.data,
      message: res.message || "Order cancelled successfully.",
    };
  }

  static async updateOrderStatus(
    orderId: string,
    newStatus: OrderStatus,
    location?: string
  ): Promise<void> {
    void orderId;
    void newStatus;
    void location;
  }
}
