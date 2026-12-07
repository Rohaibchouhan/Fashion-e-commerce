import React from "react";
import { ProductGrid } from "@/components/product/product-grid";
import { ProductsService } from "@/services/products.service";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import type { Product } from "@/types/product";

export const dynamic = "force-dynamic";
export const revalidate = 0;

export default async function TrendingPage() {
  let trending: Product[] = [];
  let loadFailed = false;

  try {
    trending = await ProductsService.getTrending();
  } catch {
    loadFailed = true;
  }

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
      <div>
        <Breadcrumb items={[{ label: "Home", href: "/" }, { label: "Trending" }]} />
        <h1 className="text-2xl sm:text-4xl font-black text-neutral-900 tracking-tight mt-2">
          Trending Now
        </h1>
        <p className="text-xs sm:text-sm text-neutral-500 mt-1 max-w-lg">
          Currently catching momentum across our community this week.
        </p>
      </div>

      {loadFailed ? (
        <div className="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-xs text-neutral-500">
          Unable to load trending items right now. Please refresh shortly.
        </div>
      ) : (
        <ProductGrid products={trending} columns={4} />
      )}
    </div>
  );
}
