"use client";

import React, { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Modal } from "@/components/ui/modal";
import { useUIStore } from "@/stores/ui-store";
import { useCartStore } from "@/stores/cart-store";
import { useWishlistStore } from "@/stores/wishlist-store";
import type { Product } from "@/types/product";
import { formatPrice } from "@/lib/utils";
import { Heart, ShoppingBag, ArrowRight, Star } from "lucide-react";
import { toast } from "@/components/ui/toast";

interface QuickViewBodyProps {
  product: Product;
  onClose: () => void;
}

const QuickViewBody: React.FC<QuickViewBodyProps> = ({ product, onClose }) => {
  const { addItem, openCart } = useCartStore();
  const { toggleItem, hasItem } = useWishlistStore();

  const [selectedColorIdx, setSelectedColorIdx] = useState(0);
  const [selectedSize, setSelectedSize] = useState<string>("");
  const [activeImageIdx, setActiveImageIdx] = useState(0);
  const [isAdding, setIsAdding] = useState(false);

  const isWishlisted = hasItem(product.id);
  const safeImages = Array.isArray(product.images) ? product.images.filter(Boolean) : [];
  const hasColors = Array.isArray(product.colors) && product.colors.length > 0;
  const hasVariants = Array.isArray(product.variants) && product.variants.length > 0;
  const activeColor = hasColors ? (product.colors[selectedColorIdx] ?? product.colors[0]) : null;

  const colorScopedVariants = hasVariants
    ? product.variants.filter(
        (v) => !activeColor || !v.color || v.color.toLowerCase() === activeColor.name.toLowerCase()
      )
    : [];

  const displaySizes = hasVariants
    ? Array.from(
        colorScopedVariants.reduce((map, v) => {
          if (!v.size) return map;
          const prev = map.get(v.size);
          const stock = Math.max(0, Number(v.stock ?? 0));
          if (!prev) {
            map.set(v.size, { name: v.size, inStock: stock > 0, stockCount: stock });
          } else {
            map.set(v.size, {
              name: v.size,
              inStock: prev.inStock || stock > 0,
              stockCount: prev.stockCount + stock,
            });
          }
          return map;
        }, new Map<string, { name: string; inStock: boolean; stockCount: number }>())
      ).map(([, value]) => value)
    : Array.isArray(product.sizes)
    ? product.sizes
    : [];

  const hasSizes = displaySizes.length > 0;

  // Auto-resolve single-size or no-size products without silently guessing across multiple sizes
  const effectiveSize =
    selectedSize || (displaySizes.length === 1 && displaySizes[0].inStock ? displaySizes[0].name : "");

  const matchedVariant = hasVariants
    ? product.variants.find((v) => {
        const colorOk = !activeColor || !v.color || v.color.toLowerCase() === activeColor.name.toLowerCase();
        const sizeOk = !hasSizes || (Boolean(effectiveSize) && v.size?.toLowerCase() === effectiveSize.toLowerCase());
        return colorOk && sizeOk;
      }) ?? null
    : null;

  const currentPrice = matchedVariant?.price ?? product.price;
  const currentCompareAtPrice = matchedVariant?.compareAtPrice ?? product.compareAtPrice;
  const availableStock = hasVariants
    ? Math.max(0, Number(matchedVariant?.stock ?? 0))
    : product.inStock
    ? 99
    : 0;
  const canAdd = hasVariants
    ? Boolean(matchedVariant && availableStock > 0)
    : Boolean(product.inStock && (!hasSizes || Boolean(effectiveSize)));

  const mainImageSrc =
    matchedVariant?.image ||
    safeImages[activeImageIdx] ||
    safeImages[0] ||
    "/assets/images/placeholder.jpg";

  const handleColorSelect = (idx: number) => {
    setSelectedColorIdx(idx);
    const nextColor = product.colors?.[idx];
    if (nextColor && hasVariants && effectiveSize) {
      const stillValid = product.variants.some(
        (v) =>
          (!v.color || v.color.toLowerCase() === nextColor.name.toLowerCase()) &&
          v.size?.toLowerCase() === effectiveSize.toLowerCase() &&
          v.stock > 0
      );
      if (!stillValid) {
        setSelectedSize("");
      }
    }
  };

  const handleAddToCart = async () => {
    if (isAdding) return;

    if (hasSizes && !effectiveSize) {
      toast.error("Select Size", "Please select an available size before adding to bag.");
      return;
    }

    if (hasVariants && (!matchedVariant || availableStock <= 0)) {
      toast.error("Unavailable Option", "Please choose an available in-stock variant.");
      return;
    }

    if (!canAdd) {
      toast.error("Out of Stock", "This product is currently unavailable.");
      return;
    }

    setIsAdding(true);
    try {
      await addItem({
        productId: String(product.id),
        variantId: matchedVariant?.id ? String(matchedVariant.id) : undefined,
        sku: matchedVariant?.sku,
        slug: product.slug,
        name: product.name,
        price: Number(currentPrice),
        originalPrice: currentCompareAtPrice ? Number(currentCompareAtPrice) : undefined,
        image: mainImageSrc,
        selectedColor: activeColor?.name || "Standard",
        selectedSize: effectiveSize || "One Size",
        quantity: 1,
        maxStock: availableStock,
      });

      onClose();
      toast.success(
        "Added to Bag",
        effectiveSize ? `${product.name} (${effectiveSize}) added.` : `${product.name} added.`
      );
      openCart();
    } catch (err: unknown) {
      const msg = (err as { message?: string })?.message || "Unable to add this garment to your bag.";
      toast.error("Could Not Add to Bag", msg);
    } finally {
      setIsAdding(false);
    }
  };

  return (
    <div className="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
      {/* Images Column */}
      <div className="space-y-3">
        <div className="relative aspect-3/4 rounded-2xl overflow-hidden bg-neutral-100 border border-neutral-200/60">
          <Image src={mainImageSrc} alt={product.name} fill className="object-cover" />
        </div>
        {safeImages.length > 1 && (
          <div className="flex gap-2">
            {safeImages.map((img, i) => (
              <button
                key={i}
                type="button"
                onClick={() => setActiveImageIdx(i)}
                className={`relative w-16 h-20 rounded-xl overflow-hidden border-2 transition-all ${
                  activeImageIdx === i ? "border-neutral-900" : "border-transparent opacity-70"
                }`}
              >
                <Image src={img} alt="Thumbnail" fill className="object-cover" />
              </button>
            ))}
          </div>
        )}
      </div>

      {/* Info Column */}
      <div className="space-y-5">
        <div>
          <span className="text-[10px] font-bold uppercase tracking-wider text-neutral-400">
            {product.category} • {product.gender?.toUpperCase()}
          </span>
          <h2 className="text-xl font-black text-neutral-900 tracking-tight mt-1">
            {product.name}
          </h2>
          <div className="flex items-center gap-3 mt-2">
            <span className="text-lg font-black text-neutral-900">
              {formatPrice(currentPrice)}
            </span>
            {currentCompareAtPrice && currentCompareAtPrice > currentPrice && (
              <span className="text-sm text-neutral-400 line-through">
                {formatPrice(currentCompareAtPrice)}
              </span>
            )}
            <div className="flex items-center gap-1 text-xs text-neutral-600 ml-auto">
              {product.reviewCount > 0 ? (
                <>
                  <Star className="w-3.5 h-3.5 fill-amber-400 text-amber-400" />
                  <span className="font-bold">{product.rating.toFixed(1)}</span>
                  <span className="text-neutral-400">({product.reviewCount})</span>
                </>
              ) : (
                <span className="text-neutral-400 text-[11px]">0 reviews</span>
              )}
            </div>
          </div>
        </div>

        <p className="text-xs text-neutral-600 leading-relaxed line-clamp-3">
          {product.description}
        </p>

        {/* Color Selection */}
        {hasColors && activeColor && (
          <div className="space-y-2">
            <div className="flex justify-between text-xs">
              <span className="font-semibold text-neutral-900">Color:</span>
              <span className="text-neutral-500">{activeColor.name}</span>
            </div>
            <div className="flex gap-2">
              {product.colors.map((c, i) => (
                <button
                  key={c.name}
                  type="button"
                  onClick={() => handleColorSelect(i)}
                  className={`w-7 h-7 rounded-full border transition-all cursor-pointer ${
                    selectedColorIdx === i
                      ? "ring-2 ring-neutral-900 ring-offset-2 border-white scale-105"
                      : "border-black/20 hover:scale-105"
                  }`}
                  style={{ backgroundColor: c.hex }}
                  title={c.name}
                />
              ))}
            </div>
          </div>
        )}

        {/* Size Selection */}
        {hasSizes && (
          <div className="space-y-2">
            <div className="flex justify-between text-xs">
              <span className="font-semibold text-neutral-900">Size:</span>
              <span className="text-neutral-500">{effectiveSize || "Please select"}</span>
            </div>
            <div className="flex flex-wrap gap-2">
              {displaySizes.map((s) => (
                <button
                  key={s.name}
                  type="button"
                  disabled={!s.inStock || isAdding}
                  onClick={() => setSelectedSize(s.name)}
                  className={`px-4 py-2 text-xs font-bold rounded-xl border transition-all cursor-pointer ${
                    !s.inStock
                      ? "opacity-30 border-dashed line-through cursor-not-allowed bg-neutral-100"
                      : effectiveSize === s.name
                      ? "bg-neutral-900 text-white border-neutral-900"
                      : "bg-white text-neutral-800 border-neutral-200 hover:border-neutral-400"
                  }`}
                >
                  {s.name}
                </button>
              ))}
            </div>
          </div>
        )}

        {/* Add to Cart & Wishlist Actions */}
        <div className="flex gap-3 pt-3">
          <button
            type="button"
            disabled={isAdding || !canAdd}
            onClick={() => void handleAddToCart()}
            className="flex-1 h-12 bg-neutral-900 hover:bg-neutral-800 disabled:opacity-50 text-white rounded-full font-bold text-xs flex items-center justify-center gap-2 shadow-md transition-all active:scale-98 cursor-pointer"
          >
            <ShoppingBag className="w-4 h-4" />
            <span>
              {isAdding
                ? "Adding..."
                : hasSizes && !effectiveSize
                ? "Select a Size"
                : canAdd
                ? `Add to Bag • ${formatPrice(currentPrice)}`
                : "Out of Stock"}
            </span>
          </button>
          <button
            type="button"
            onClick={() => toggleItem(product.id)}
            className={`w-12 h-12 rounded-full border flex items-center justify-center transition-all cursor-pointer ${
              isWishlisted
                ? "bg-rose-50 border-rose-200 text-rose-600"
                : "border-neutral-200 hover:bg-neutral-50 text-neutral-700"
            }`}
          >
            <Heart className={`w-5 h-5 ${isWishlisted ? "fill-rose-600" : ""}`} />
          </button>
        </div>

        <div className="text-center pt-2">
          <Link
            href={`/products/${product.slug}`}
            onClick={onClose}
            className="inline-flex items-center gap-1 text-xs font-semibold text-neutral-600 hover:text-neutral-950 underline underline-offset-4"
          >
            View Full Product Specifications <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>
      </div>
    </div>
  );
};

export const QuickViewModal: React.FC = () => {
  const { quickViewProduct, closeQuickView } = useUIStore();

  if (!quickViewProduct) return null;

  return (
    <Modal isOpen={!!quickViewProduct} onClose={closeQuickView} maxWidth="3xl">
      <QuickViewBody key={quickViewProduct.id} product={quickViewProduct} onClose={closeQuickView} />
    </Modal>
  );
};
