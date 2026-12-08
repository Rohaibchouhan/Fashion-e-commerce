"use client";

import React, { useState, useEffect } from "react";
import { ProductGrid } from "@/components/product/product-grid";
import { ProductsService } from "@/services/products.service";
import { CategoriesService } from "@/services/categories.service";
import { Product } from "@/types/product";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { Pagination } from "@/components/ui/pagination";
import { Tabs } from "@/components/ui/tabs";
import Image from "next/image";

export default function WomensPage() {
  const [selectedCategory, setSelectedCategory] = useState("all");
  const [currentPage, setCurrentPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [totalCount, setTotalCount] = useState(0);
  const [categoryTabs, setCategoryTabs] = useState<Array<{ id: string; label: string }>>([
    { id: "all", label: "All Women's Pieces" },
  ]);
  const [products, setProducts] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [retryTick, setRetryTick] = useState(0);

  useEffect(() => {
    let isMounted = true;

    CategoriesService.getAll({ gender: "women", flat: true })
      .then((cats) => {
        if (!isMounted) return;
        const dynamicTabs = Array.isArray(cats)
          ? cats
              .filter((c) => Boolean(c.slug) && Boolean(c.name) && c.slug !== "women")
              .map((c) => ({ id: c.slug, label: c.name }))
          : [];
        setCategoryTabs([{ id: "all", label: "All Women's Pieces" }, ...dynamicTabs]);
      })
      .catch(() => {
        if (!isMounted) return;
        setCategoryTabs([{ id: "all", label: "All Women's Pieces" }]);
      });

    return () => {
      isMounted = false;
    };
  }, []);

  useEffect(() => {
    let isMounted = true;

    Promise.resolve().then(() => {
      if (isMounted) {
        setIsLoading(true);
        setError(null);
      }
    });

    ProductsService.getAll({
      gender: "women",
      category: selectedCategory !== "all" ? selectedCategory : undefined,
      page: currentPage,
    })
      .then((res) => {
        if (!isMounted) return;
        setProducts(res.products);
        setTotalCount(res.meta?.total ?? res.total);
        setLastPage(Math.max(1, res.meta?.last_page ?? 1));
        setIsLoading(false);
      })
      .catch((err) => {
        if (!isMounted) return;
        console.error("Failed to fetch women's products:", err);
        setError("Failed to load women's products. Please try again.");
        setProducts([]);
        setTotalCount(0);
        setLastPage(1);
        setIsLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [selectedCategory, currentPage, retryTick]);

  const handleCategoryChange = (nextCategory: string) => {
    setSelectedCategory(nextCategory);
    setCurrentPage(1);
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
      <Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Women" }]} />

      {/* Featured Header Banner */}
      <div className="relative rounded-3xl overflow-hidden bg-neutral-900 text-white p-8 sm:p-14 min-h-[260px] flex items-center">
        <div className="absolute inset-0 opacity-40">
          <Image
            src="https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=1200&auto=format&fit=crop&q=80"
            alt="Women's Collection"
            fill
            className="object-cover"
          />
        </div>
        <div className="relative z-10 max-w-lg space-y-2">
          <span className="text-[10px] font-bold uppercase tracking-widest text-neutral-300">
            Women&apos;s Wardrobe
          </span>
          <h1 className="text-3xl sm:text-5xl font-black tracking-tight">
            Soft Silhouettes
          </h1>
          <p className="text-xs sm:text-sm text-neutral-200">
            Breathable flax linen shirts, relaxed vintage denim jackets, and everyday leather essentials made with poise.
          </p>
        </div>
      </div>

      {/* Category Tabs */}
      <div className="flex items-center justify-between pb-2">
        <Tabs tabs={categoryTabs} activeTab={selectedCategory} onChange={handleCategoryChange} />
        <span className="text-xs text-neutral-500 hidden sm:inline">
          {totalCount} styles available
        </span>
      </div>

      {error ? (
        <div
          role="alert"
          className="py-12 px-6 text-center rounded-3xl bg-rose-50/60 border border-rose-200/80 space-y-3"
        >
          <p className="text-xs font-semibold text-rose-700">{error}</p>
          <button
            type="button"
            onClick={() => setRetryTick((t) => t + 1)}
            disabled={isLoading}
            className="px-6 py-2 rounded-full bg-neutral-900 text-white text-xs font-bold hover:bg-neutral-800 cursor-pointer disabled:opacity-50"
          >
            Retry
          </button>
        </div>
      ) : (
        <>
          <ProductGrid
            products={products}
            isLoading={isLoading}
            columns={4}
            emptyTitle="No women's pieces found"
            emptyMessage="Try selecting another category tab above."
          />
          <Pagination
            currentPage={currentPage}
            lastPage={lastPage}
            total={totalCount}
            onPageChange={setCurrentPage}
            isLoading={isLoading}
          />
        </>
      )}
    </div>
  );
}
