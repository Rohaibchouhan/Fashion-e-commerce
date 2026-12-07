import { apiClient } from "./api-client";

export interface BlogPostData {
  id: string;
  title: string;
  slug: string;
  excerpt: string;
  content?: string;
  featuredImage: string;
  category?: string;
  author: string;
  publishedAt?: string;
  readingTime?: number;
  viewCount?: number;
  isFeatured?: boolean;
  tags?: Array<{ id: string; name: string; slug: string }>;
}

export interface BlogCategoryData {
  id: string;
  name: string;
  slug: string;
  description?: string;
  image?: string;
  postCount?: number;
}

export interface BlogTagData {
  id: string;
  name: string;
  slug: string;
  description?: string;
  postCount?: number;
}

export class BlogService {
  static async getAll(params?: { category?: string; tag?: string; limit?: number; featured?: boolean }): Promise<BlogPostData[]> {
    try {
      const res = await apiClient.get<BlogPostData[]>("/content/blog/posts", params);
      return Array.isArray(res.data) ? res.data : [];
    } catch (err) {
      console.warn("[BlogService.getAll] Error fetching blogs:", err);
      return [];
    }
  }

  static async getCategories(): Promise<BlogCategoryData[]> {
    try {
      const res = await apiClient.get<BlogCategoryData[]>("/content/blog/categories");
      return Array.isArray(res.data) ? res.data : [];
    } catch {
      return [];
    }
  }

  static async getTags(): Promise<BlogTagData[]> {
    try {
      const res = await apiClient.get<BlogTagData[]>("/content/blog/tags");
      return Array.isArray(res.data) ? res.data : [];
    } catch {
      return [];
    }
  }

  static async getBySlug(slug: string, params?: { preview?: boolean }): Promise<BlogPostData | null> {
    try {
      const res = await apiClient.get<BlogPostData>(`/content/blog/posts/${encodeURIComponent(slug)}`, params);
      return res.data || null;
    } catch {
      return null;
    }
  }
}
