import { create } from "zustand";
import type { Product } from "@/types/product";
import { WishlistService } from "@/services/wishlist.service";
import { useAuthStore } from "@/stores/auth-store";
import { toast } from "@/components/ui/toast";

const LEGACY_WISHLIST_STORAGE_KEY = "wearday_wishlist_storage";

function clearLegacyWishlistStorage(): void {
  if (typeof window === "undefined") return;
  try {
    if (localStorage.getItem(LEGACY_WISHLIST_STORAGE_KEY) !== null) {
      localStorage.removeItem(LEGACY_WISHLIST_STORAGE_KEY);
    }
  } catch {
    // ignore storage access errors
  }
}

const pendingProductOps = new Set<string>();

interface WishlistStore {
  items: string[]; // Authoritative product IDs from Laravel API
  products: Product[];
  isLoading: boolean;
  error: string | null;
  hasFetched: boolean;

  fetchWishlist: () => Promise<void>;
  toggleItem: (productId: string) => Promise<boolean | null>; // true = added, false = removed, null = skipped/failed
  hasItem: (productId: string) => boolean;
  removeItem: (productId: string) => Promise<void>;
  clearWishlist: () => Promise<void>;
  reset: () => void;
}

export const useWishlistStore = create<WishlistStore>()((set, get) => ({
  items: [],
  products: [],
  isLoading: false,
  error: null,
  hasFetched: false,

  fetchWishlist: async () => {
    clearLegacyWishlistStorage();

    if (!useAuthStore.getState().isAuthenticated) {
      set({ items: [], products: [], isLoading: false, error: null, hasFetched: false });
      return;
    }

    set({ isLoading: true, error: null });
    try {
      const { productIds, products } = await WishlistService.getAll();
      set({
        items: productIds,
        products,
        isLoading: false,
        error: null,
        hasFetched: true,
      });
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : "Failed to load wishlist.";
      set({
        isLoading: false,
        error: msg,
        hasFetched: true,
      });
    }
  },

  toggleItem: async (productId) => {
    clearLegacyWishlistStorage();
    const id = String(productId);

    if (!useAuthStore.getState().isAuthenticated) {
      toast.info("Sign In Required", "Please sign in to save items to your wishlist.");
      return null;
    }

    if (pendingProductOps.has(id)) {
      return null;
    }
    pendingProductOps.add(id);

    const prevItems = get().items;
    const prevProducts = get().products;
    const exists = prevItems.includes(id);

    try {
      if (exists) {
        set({
          items: prevItems.filter((itemId) => itemId !== id),
          products: prevProducts.filter((p) => String(p.id) !== id),
        });
        await WishlistService.remove(id);
        return false;
      } else {
        set({ items: [...prevItems, id] });
        await WishlistService.add(id);
        // Refresh authoritative product record from backend inside the per-product lock
        await get().fetchWishlist();
        return true;
      }
    } catch (err: unknown) {
      set({ items: prevItems, products: prevProducts });
      const msg = err instanceof Error ? err.message : "Could not update wishlist.";
      toast.error("Wishlist Error", msg);
      return null;
    } finally {
      pendingProductOps.delete(id);
    }
  },

  hasItem: (productId) => {
    return get().items.includes(String(productId));
  },

  removeItem: async (productId) => {
    const id = String(productId);
    if (!useAuthStore.getState().isAuthenticated) return;
    if (pendingProductOps.has(id)) return;

    pendingProductOps.add(id);
    const prevItems = get().items;
    const prevProducts = get().products;

    set({
      items: prevItems.filter((itemId) => itemId !== id),
      products: prevProducts.filter((p) => String(p.id) !== id),
    });

    try {
      await WishlistService.remove(id);
    } catch (err: unknown) {
      set({ items: prevItems, products: prevProducts });
      const msg = err instanceof Error ? err.message : "Failed to remove item from wishlist.";
      toast.error("Wishlist Error", msg);
    } finally {
      pendingProductOps.delete(id);
    }
  },

  clearWishlist: async () => {
    if (!useAuthStore.getState().isAuthenticated) return;
    const prevItems = get().items;
    if (prevItems.length === 0) return;

    set({ items: [], products: [] });

    const results = await Promise.allSettled(prevItems.map((id) => WishlistService.remove(id)));
    const anyFailed = results.some((r) => r.status === "rejected");
    if (anyFailed) {
      toast.error("Wishlist Error", "Some items could not be removed. Refreshing wishlist.");
      await get().fetchWishlist();
    }
  },

  reset: () => {
    clearLegacyWishlistStorage();
    set({ items: [], products: [], isLoading: false, error: null, hasFetched: false });
  },
}));
