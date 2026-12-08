import { ApiClient } from "./api-client";

export interface Category {
  id: string;
  name: string;
  slug: string;
  description?: string;
  image?: string;
  gender?: string;
  parentId?: string | null;
  itemCount?: number;
  children?: Category[];
}

export class CategoriesService {
  public static async getAll(params?: {
    gender?: string;
    featured?: boolean;
    flat?: boolean;
    strip?: boolean;
  }): Promise<Category[]> {
    try {
      const res = await ApiClient.get<Category[]>("/categories", params);
      return res.data || [];
    } catch (error) {
      console.error("[CategoriesService.getAll] Error fetching categories:", error);
      throw error;
    }
  }

  public static async getFeaturedStrip(): Promise<Category[]> {
    try {
      const res = await ApiClient.get<Category[]>("/categories", {
        featured: true,
        strip: true,
      });
      return res.data || [];
    } catch (error) {
      console.warn("[CategoriesService.getFeaturedStrip] Fallback to empty:", error);
      return [];
    }
  }

  public static async getHomepageSlider(): Promise<Category[]> {
    try {
      const res = await ApiClient.get<Category[]>("/categories/homepage-slider");
      return res.data || [];
    } catch (error) {
      console.warn("[CategoriesService.getHomepageSlider] Fallback:", error);
      return [];
    }
  }

  public static async getBySlug(slug: string): Promise<Category | null> {
    try {
      const res = await ApiClient.get<Category>(`/categories/${encodeURIComponent(slug)}`);
      return res.data || null;
    } catch (error: unknown) {
      const apiErr = error as { status?: number };
      if (apiErr?.status === 404) return null;
      console.error(`[CategoriesService.getBySlug] Error fetching category ${slug}:`, error);
      throw error;
    }
  }
}
