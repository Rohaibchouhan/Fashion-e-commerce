"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { useWishlistStore } from "@/stores/wishlist-store";
import { useAuthStore } from "@/stores/auth-store";
import { useCartStore } from "@/stores/cart-store";
import type { Product, ProductVariant } from "@/types/product";
import { formatPrice } from "@/lib/utils";
import { toast } from "@/components/ui/toast";
import { Heart, ShoppingBag, Trash2, ArrowRight, AlertCircle, Loader2 } from "lucide-react";

export default function AccountWishlistPage() {
  const { isAuthenticated } = useAuthStore();
  const {
    products: wishlistProducts,
    isLoading,
    error,
    hasFetched,
    fetchWishlist,
    removeItem,
    clearWishlist,
  } = useWishlistStore();
  const { addItem, openCart } = useCartStore();

  const [selectedVariantByProduct, setSelectedVariantByProduct] = useState<Record<string, string>>({});
  const [movingProductIds, setMovingProductIds] = useState<Record<string, boolean>>({});
  const [cardErrorByProduct, setCardErrorByProduct] = useState<Record<string, string>>({});

  useEffect(() => {
    if (isAuthenticated && !hasFetched) {
      void fetchWishlist();
    }
  }, [isAuthenticated, hasFetched, fetchWishlist]);

  const getSelectedVariant = (product: Product): ProductVariant | null => {
    if (!product.variants || product.variants.length === 0) return null;
    const chosenId = selectedVariantByProduct[product.id];
    if (!chosenId) return null;
    return product.variants.find((v) => String(v.id) === String(chosenId)) || null;
  };

  const handleSelectVariant = (productId: string, variantId: string) => {
    setSelectedVariantByProduct((prev) => ({ ...prev, [productId]: variantId }));
    setCardErrorByProduct((prev) => {
      if (!prev[productId]) return prev;
      const next = { ...prev };
      delete next[productId];
      return next;
    });
  };

  const handleMoveToBag = async (product: Product) => {
    if (movingProductIds[product.id]) return;

    const hasVariants = Array.isArray(product.variants) && product.variants.length > 0;
    const selectedVariant = getSelectedVariant(product);

    if (hasVariants && !selectedVariant) {
      const msg = "Please select an available size/color option before moving to bag.";
      setCardErrorByProduct((prev) => ({ ...prev, [product.id]: msg }));
      toast.info("Select Option", msg);
      return;
    }

    if (hasVariants && selectedVariant && selectedVariant.stock <= 0) {
      const msg = "The selected option is currently out of stock.";
      setCardErrorByProduct((prev) => ({ ...prev, [product.id]: msg }));
      toast.error("Out of Stock", msg);
      return;
    }

    if (!hasVariants && !product.inStock) {
      const msg = "This product is currently out of stock.";
      setCardErrorByProduct((prev) => ({ ...prev, [product.id]: msg }));
      toast.error("Out of Stock", msg);
      return;
    }

    setMovingProductIds((prev) => ({ ...prev, [product.id]: true }));
    setCardErrorByProduct((prev) => {
      const next = { ...prev };
      delete next[product.id];
      return next;
    });

    try {
      await addItem({
        productId: product.id,
        variantId: selectedVariant ? selectedVariant.id : null,
        sku: selectedVariant?.sku,
        slug: product.slug,
        name: product.name,
        price: selectedVariant ? selectedVariant.price : product.price,
        originalPrice: selectedVariant?.compareAtPrice ?? product.compareAtPrice,
        image: selectedVariant?.image || product.images?.[0] || "",
        selectedColor: selectedVariant?.color || product.colors?.[0]?.name || "Standard",
        selectedSize: selectedVariant?.size || product.sizes?.[0]?.name || "One Size",
        quantity: 1,
        maxStock: selectedVariant ? selectedVariant.stock : 1,
      });

      // Only remove from wishlist after backend cart addition succeeds
      await removeItem(product.id);
      toast.success("Moved to Bag", `${product.name} moved to your shopping bag.`);
      openCart();
    } catch (err: unknown) {
      const msg =
        err instanceof Error ? err.message : "Unable to add this item to your bag.";
      setCardErrorByProduct((prev) => ({ ...prev, [product.id]: msg }));
      toast.error("Could Not Move to Bag", msg);
    } finally {
      setMovingProductIds((prev) => {
        const next = { ...prev };
        delete next[product.id];
        return next;
      });
    }
  };

  return (
    <div className="space-y-6">
      <div className="bg-white rounded-3xl border border-neutral-200 p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">
            Saved Wishlist ({wishlistProducts.length})
          </h1>
          <p className="text-xs text-neutral-500 mt-1">
            Curate your seasonal wishlist and move pieces to your bag when you&apos;re ready.
          </p>
        </div>

        {wishlistProducts.length > 0 && (
          <button
            onClick={() => {
              void clearWishlist().then(() => {
                toast.info("Wishlist Cleared", "All items removed from your wishlist.");
              });
            }}
            className="text-xs font-semibold text-neutral-500 hover:text-neutral-900 underline cursor-pointer"
          >
            Clear Wishlist
          </button>
        )}
      </div>

      {!isAuthenticated ? (
        <div className="py-20 text-center bg-white rounded-3xl border border-neutral-200 p-8 space-y-4">
          <div className="w-14 h-14 rounded-full bg-neutral-100 flex items-center justify-center mx-auto text-neutral-400">
            <Heart className="w-6 h-6" />
          </div>
          <h3 className="text-base font-bold text-neutral-900">Sign in to view your wishlist</h3>
          <p className="text-xs text-neutral-500 max-w-sm mx-auto">
            Saved wishlist items are synced to your WearDay customer account.
          </p>
          <Link
            href="/auth/login"
            className="inline-flex items-center gap-1.5 px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors shadow-xs"
          >
            <span>Sign In</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>
      ) : isLoading && wishlistProducts.length === 0 ? (
        <div className="py-24 text-center bg-white rounded-3xl border border-neutral-200 p-8">
          <p className="text-xs text-neutral-400">Loading your wishlist...</p>
        </div>
      ) : error && wishlistProducts.length === 0 ? (
        <div className="py-20 text-center bg-white rounded-3xl border border-neutral-200 p-8 space-y-4">
          <div className="w-14 h-14 rounded-full bg-rose-50 flex items-center justify-center mx-auto text-rose-600">
            <AlertCircle className="w-6 h-6" />
          </div>
          <h3 className="text-base font-bold text-neutral-900">Unable to load wishlist</h3>
          <p className="text-xs text-neutral-500 max-w-sm mx-auto">{error}</p>
          <button
            type="button"
            onClick={() => void fetchWishlist()}
            className="px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors cursor-pointer"
          >
            Retry
          </button>
        </div>
      ) : wishlistProducts.length === 0 ? (
        <div className="py-20 text-center bg-white rounded-3xl border border-neutral-200 p-8 space-y-4">
          <div className="w-14 h-14 rounded-full bg-neutral-100 flex items-center justify-center mx-auto text-neutral-400">
            <Heart className="w-6 h-6" />
          </div>
          <h3 className="text-base font-bold text-neutral-900">Your wishlist is empty</h3>
          <p className="text-xs text-neutral-500 max-w-sm mx-auto">
            Explore our collections and click the heart icon on any product to save it here for later.
          </p>
          <Link
            href="/shop"
            className="inline-flex items-center gap-1.5 px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors shadow-xs"
          >
            <span>Explore Collection</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          {wishlistProducts.map((product) => {
            const hasVariants = Array.isArray(product.variants) && product.variants.length > 0;
            const selectedVariant = getSelectedVariant(product);
            const isMoving = Boolean(movingProductIds[product.id]);
            const cardError = cardErrorByProduct[product.id];
            const isCompletelyOutOfStock = hasVariants
              ? product.variants.every((v) => v.stock <= 0)
              : !product.inStock;

            return (
              <div
                key={product.id}
                className="bg-white rounded-3xl border border-neutral-200 overflow-hidden shadow-xs hover:shadow-md transition-all flex flex-col justify-between group"
              >
                <div>
                  <div className="relative aspect-3/4 w-full bg-neutral-100 overflow-hidden">
                    {product.images?.[0] ? (
                      <Image
                        src={product.images[0]}
                        alt={product.name}
                        fill
                        className="object-cover group-hover:scale-103 transition-transform duration-500"
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center text-xs text-neutral-400">
                        WD
                      </div>
                    )}
                    <button
                      onClick={() => void removeItem(product.id)}
                      className="absolute top-3 right-3 p-2 rounded-full bg-white/90 backdrop-blur-xs text-neutral-400 hover:text-rose-600 transition-colors shadow-xs cursor-pointer"
                      aria-label="Remove from wishlist"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </div>

                  <div className="p-5 space-y-2">
                    <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-400">
                      {product.category || "Apparel"}
                    </span>
                    <Link href={`/products/${product.slug}`}>
                      <h3 className="text-sm font-bold text-neutral-900 hover:underline line-clamp-1">
                        {product.name}
                      </h3>
                    </Link>
                    <div className="flex items-center gap-2 pt-0.5">
                      <span className="text-sm font-black text-neutral-900">
                        {formatPrice(selectedVariant ? selectedVariant.price : product.price)}
                      </span>
                      {(selectedVariant?.compareAtPrice ?? product.compareAtPrice) &&
                        (selectedVariant?.compareAtPrice ?? product.compareAtPrice)! >
                          (selectedVariant ? selectedVariant.price : product.price) && (
                          <span className="text-xs text-neutral-400 line-through">
                            {formatPrice((selectedVariant?.compareAtPrice ?? product.compareAtPrice)!)}
                          </span>
                        )}
                    </div>

                    {hasVariants && (
                      <div className="pt-2 space-y-1.5">
                        <label
                          htmlFor={`wishlist-variant-${product.id}`}
                          className="block text-[11px] font-semibold text-neutral-600"
                        >
                          Select Size / Color
                        </label>
                        <select
                          id={`wishlist-variant-${product.id}`}
                          value={selectedVariantByProduct[product.id] || ""}
                          onChange={(e) => handleSelectVariant(product.id, e.target.value)}
                          disabled={isMoving || isCompletelyOutOfStock}
                          className="w-full text-xs px-3 py-2 rounded-xl border border-neutral-200 bg-white text-neutral-900 focus:border-neutral-900 outline-hidden disabled:bg-neutral-50 disabled:text-neutral-400"
                        >
                          <option value="">Choose an option...</option>
                          {product.variants.map((v) => {
                            const labelParts = [v.color, v.size].filter(Boolean).join(" / ") || v.sku;
                            const out = v.stock <= 0;
                            return (
                              <option key={v.id} value={v.id} disabled={out}>
                                {labelParts} {out ? "(Out of Stock)" : `(${v.stock} left)`}
                              </option>
                            );
                          })}
                        </select>
                      </div>
                    )}

                    {cardError && (
                      <p className="text-[11px] text-rose-600 font-medium pt-1">{cardError}</p>
                    )}
                  </div>
                </div>

                <div className="p-5 pt-0">
                  <button
                    type="button"
                    disabled={isMoving || isCompletelyOutOfStock}
                    onClick={() => void handleMoveToBag(product)}
                    className="w-full py-2.5 bg-neutral-900 hover:bg-neutral-800 disabled:bg-neutral-300 disabled:text-neutral-600 text-white text-xs font-bold rounded-xl transition-colors flex items-center justify-center gap-2 shadow-xs cursor-pointer disabled:cursor-not-allowed"
                  >
                    {isMoving ? (
                      <>
                        <Loader2 className="w-3.5 h-3.5 animate-spin" /> Moving...
                      </>
                    ) : isCompletelyOutOfStock ? (
                      "Out of Stock"
                    ) : (
                      <>
                        <ShoppingBag className="w-3.5 h-3.5" /> Move to Bag
                      </>
                    )}
                  </button>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
