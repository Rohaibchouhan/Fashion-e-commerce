import { Product } from "@/types/product";
import { apiClient } from "./api-client";

export interface WishlistApiItem {
  id: string;
  productId: string;
  product: Product | null;
  addedAt: string;
}

export class WishlistService {
  static async getAll(): Promise<{ items: WishlistApiItem[]; products: Product[]; productIds: string[] }> {
    const res = await apiClient.get<WishlistApiItem[]>("/wishlist");
    const rawList = Array.isArray(res.data) ? res.data : [];

    const validItems = rawList.filter(
      (entry): entry is WishlistApiItem =>
        Boolean(entry && entry.productId && entry.product && entry.product.id)
    );

    const seen = new Set<string>();
    const products: Product[] = [];
    const productIds: string[] = [];

    for (const entry of validItems) {
      const pid = String(entry.productId);
      if (seen.has(pid)) continue;
      seen.add(pid);
      productIds.push(pid);
      products.push(entry.product as Product);
    }

    return { items: validItems, products, productIds };
  }

  static async add(productId: string): Promise<{ id: string; productId: string }> {
    const numericId = Number(productId);
    if (!Number.isFinite(numericId) || numericId <= 0) {
      throw new Error("Invalid product identifier.");
    }
    const res = await apiClient.post<{ id: string; productId: string }>("/wishlist", {
      product_id: numericId,
    });
    return res.data || { id: "", productId: String(numericId) };
  }

  static async remove(productId: string): Promise<void> {
    const numericId = Number(productId);
    if (!Number.isFinite(numericId) || numericId <= 0) {
      throw new Error("Invalid product identifier.");
    }
    await apiClient.delete(`/wishlist/${encodeURIComponent(String(numericId))}`);
  }

  static async check(productId: string): Promise<boolean> {
    const numericId = Number(productId);
    if (!Number.isFinite(numericId) || numericId <= 0) {
      return false;
    }
    const res = await apiClient.get<{ in_wishlist?: boolean }>(
      `/wishlist/check/${encodeURIComponent(String(numericId))}`
    );
    return Boolean((res as { in_wishlist?: boolean }).in_wishlist ?? res.data?.in_wishlist);
  }
}
