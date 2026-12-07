import { ReturnRequest } from "@/types/return";
import { apiClient, ApiClient, ApiError } from "./api-client";
import { classifyApiError, ClassifiedApiError } from "@/lib/api-error";

export interface CreateReturnPayload {
  orderId: string | number;
  orderNumber?: string;
  items: Array<{
    order_item_id: string | number;
    quantity: number;
    reason: string;
    comment?: string;
  }>;
  resolution: "refund" | "exchange";
  exchangeDetails?: string;
  photos?: File[];
}

export class ReturnsService {
  static async getAll(): Promise<ReturnRequest[]> {
    try {
      const res = await apiClient.get<ReturnRequest[]>("/returns");
      return Array.isArray(res.data) ? res.data : [];
    } catch {
      return [];
    }
  }

  static async getById(id: string): Promise<ReturnRequest | null> {
    try {
      const res = await apiClient.get<ReturnRequest>(`/returns/${encodeURIComponent(id)}`);
      return res.data || null;
    } catch {
      return null;
    }
  }

  static async getByIdDetailed(
    id: string
  ): Promise<{ returnRequest: ReturnRequest | null; error: ClassifiedApiError | null }> {
    try {
      const res = await apiClient.get<ReturnRequest>(`/returns/${encodeURIComponent(id)}`);
      if (!res.data) {
        return {
          returnRequest: null,
          error: classifyApiError(new ApiError("Return request not found.", 404), "return request"),
        };
      }
      return { returnRequest: res.data, error: null };
    } catch (err) {
      return {
        returnRequest: null,
        error: classifyApiError(err, "return request"),
      };
    }
  }

  static async createReturn(payload: CreateReturnPayload): Promise<ReturnRequest> {
    const formData = new FormData();
    formData.append("order_id", String(payload.orderId));
    formData.append("resolution", payload.resolution);
    if (payload.exchangeDetails) {
      formData.append("exchange_details", payload.exchangeDetails);
    }

    payload.items.forEach((item, idx) => {
      formData.append(`items[${idx}][order_item_id]`, String(item.order_item_id));
      formData.append(`items[${idx}][quantity]`, String(item.quantity));
      formData.append(`items[${idx}][reason]`, item.reason);
      if (item.comment) {
        formData.append(`items[${idx}][comment]`, item.comment);
      }
    });

    if (payload.photos && payload.photos.length > 0) {
      payload.photos.forEach((file) => {
        formData.append("photos[]", file);
      });
    }

    const res = await apiClient.post<ReturnRequest>("/returns", formData);
    return res.data;
  }

  static async uploadPhotos(
    rmaNumber: string,
    photos: File[],
    returnItemId?: string
  ): Promise<ReturnRequest> {
    const formData = new FormData();
    if (returnItemId) {
      formData.append("return_item_id", returnItemId);
    }
    photos.forEach((file) => {
      formData.append("photos[]", file);
    });
    const res = await apiClient.post<ReturnRequest>(
      `/returns/${encodeURIComponent(rmaNumber)}/photos`,
      formData
    );
    return res.data;
  }

  static async fetchProtectedImageObjectUrl(imageUrl: string): Promise<string | null> {
    if (typeof window === "undefined" || !imageUrl) return null;
    const token = ApiClient.getAuthToken();
    try {
      const res = await fetch(imageUrl, {
        headers: {
          Accept: "image/*",
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
      });
      if (!res.ok) return null;
      const blob = await res.blob();
      return URL.createObjectURL(blob);
    } catch {
      return null;
    }
  }
}
