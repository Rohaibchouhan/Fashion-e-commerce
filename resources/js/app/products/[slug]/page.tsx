"use client";

import React, { useState, useEffect, use } from "react";
import Image from "next/image";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  Heart,
  ShoppingBag,
  Star,
  Truck,
  RotateCcw,
  ShieldCheck,
  Ruler,
  Maximize2,
  Plus,
  Minus,
} from "lucide-react";
import { ProductsService } from "@/services/products.service";
import { ReviewsService, UserReviewData, UserEligibilityData } from "@/services/reviews.service";
import { ReviewModal } from "@/components/product/review-modal";
import { ProductReviewsSection } from "@/components/product/product-reviews-section";
import { ApiClient } from "@/services/api-client";
import { Product } from "@/types/product";
import { formatPrice } from "@/lib/utils";
import { useCartStore } from "@/stores/cart-store";
import { useWishlistStore } from "@/stores/wishlist-store";
import { toast } from "@/components/ui/toast";
import { Breadcrumb } from "@/components/ui/breadcrumb";
import { Modal } from "@/components/ui/modal";
import { ProductCard } from "@/components/product/product-card";
import { APP_CONFIG } from "@/constants";

export default function ProductDetailPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const resolvedParams = use(params);
  const slug = resolvedParams.slug;

  const [product, setProduct] = useState<Product | null>(null);
  const [relatedProducts, setRelatedProducts] = useState<Product[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const { addItem, openCart } = useCartStore();
  const { toggleItem, hasItem } = useWishlistStore();

  const [selectedColorIdx, setSelectedColorIdx] = useState(0);
  const [selectedSize, setSelectedSize] = useState<string>("");
  const [activeImageIdx, setActiveImageIdx] = useState(0);
  const [quantity, setQuantity] = useState(1);
  const [isAddingToCart, setIsAddingToCart] = useState(false);
  const [isZoomOpen, setIsZoomOpen] = useState(false);
  const [isSizeGuideOpen, setIsSizeGuideOpen] = useState(false);
  const [activeTab, setActiveTab] = useState<string>("reviews");

  const router = useRouter();
  const [isReviewModalOpen, setIsReviewModalOpen] = useState(false);
  const [userReview, setUserReview] = useState<UserReviewData | null>(null);
  const [userEligibility, setUserEligibility] = useState<UserEligibilityData | null>(null);

  const loadReviewDetails = async (identifier: string) => {
    try {
      const res = await ReviewsService.getReviews(identifier);
      if (res.userReview !== undefined) setUserReview(res.userReview);
      if (res.userEligibility !== undefined) setUserEligibility(res.userEligibility);
      if (res.stats) {
        setProduct((prev) =>
          prev
            ? {
                ...prev,
                rating: res.stats!.averageRating,
                reviewCount: res.stats!.totalCount,
                ratingStats: res.stats,
                reviews: res.data,
              }
            : prev
        );
      }
    } catch (err) {
      console.warn("[loadReviewDetails] Error loading review details:", err);
    }
  };

  const handleWriteReviewClick = () => {
    const token = ApiClient.getAuthToken();
    if (!token) {
      toast.error("Please sign in to your WearDay account to write a review.");
      router.push(`/auth/login?redirect=/products/${slug}#reviews`);
      return;
    }
    setIsReviewModalOpen(true);
  };

  useEffect(() => {
    let isMounted = true;
    Promise.resolve().then(() => {
      if (isMounted) {
        setIsLoading(true);
        setError(null);
      }
    });

    ProductsService.getBySlug(slug)
      .then((prod) => {
        if (!isMounted) return;
        if (!prod) {
          setError("Product not found");
          setProduct(null);
          setRelatedProducts([]);
          setIsLoading(false);
          return;
        }

        setProduct(prod);
        setSelectedColorIdx(0);
        setActiveImageIdx(0);
        setQuantity(1);

        const hasVars = Array.isArray(prod.variants) && prod.variants.length > 0;
        const firstColor = prod.colors?.[0];
        let initialSize = "";
        if (hasVars) {
          const matchingFirstColor = firstColor
            ? prod.variants.filter((v) => !v.color || v.color.toLowerCase() === firstColor.name.toLowerCase())
            : prod.variants;
          const firstInStock =
            matchingFirstColor.find((v) => v.stock > 0 && v.size) ||
            matchingFirstColor.find((v) => Boolean(v.size));
          initialSize = firstInStock?.size || "";
        } else {
          initialSize = prod.sizes?.find((s) => s.inStock)?.name || prod.sizes?.[0]?.name || "";
        }

        setSelectedSize(initialSize);
        setIsLoading(false);

        void loadReviewDetails(slug);
        ProductsService.getRelated(slug, {
          categorySlug: prod.categorySlug,
          gender: prod.gender,
        })
          .then((related) => {
            if (isMounted) {
              setRelatedProducts(Array.isArray(related) ? related : []);
            }
          })
          .catch(() => {
            if (isMounted) {
              setRelatedProducts([]);
            }
          });
      })
      .catch((err) => {
        if (!isMounted) return;
        console.error("Failed to load product:", err);
        setError("Failed to load product details.");
        setIsLoading(false);
      });

    return () => {
      isMounted = false;
    };
  }, [slug]);

  if (isLoading) {
    return (
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12 animate-pulse">
        <div className="h-4 w-48 bg-neutral-200 rounded" />
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-10">
          <div className="lg:col-span-7 h-[500px] bg-neutral-100 rounded-3xl" />
          <div className="lg:col-span-5 space-y-6">
            <div className="h-6 w-32 bg-neutral-200 rounded" />
            <div className="h-10 w-3/4 bg-neutral-200 rounded" />
            <div className="h-6 w-24 bg-neutral-200 rounded" />
            <div className="h-24 w-full bg-neutral-100 rounded-2xl" />
            <div className="h-12 w-full bg-neutral-200 rounded-full" />
          </div>
        </div>
      </div>
    );
  }

  if (error || !product) {
    return (
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">
        <div className="w-16 h-16 rounded-full bg-neutral-100 border border-neutral-200 flex items-center justify-center mx-auto text-neutral-400 mb-4">
          <ShoppingBag className="w-8 h-8" />
        </div>
        <h2 className="text-xl font-black text-neutral-900 tracking-tight">Product Not Found</h2>
        <p className="text-xs text-neutral-500 mt-2 max-w-sm mx-auto">
          The requested garment is unavailable or may have been retired from our current collection.
        </p>
        <div className="mt-6">
          <Link
            href="/shop"
            className="inline-flex items-center px-6 py-3 rounded-full bg-neutral-900 text-white text-xs font-bold hover:bg-neutral-800 transition"
          >
            Browse All Clothing
          </Link>
        </div>
      </div>
    );
  }

  const isWishlisted = hasItem(product.id);
  const safeImages = Array.isArray(product.images) ? product.images.filter(Boolean) : [];
  const hasColors = Array.isArray(product.colors) && product.colors.length > 0;
  const hasVariants = Array.isArray(product.variants) && product.variants.length > 0;
  const activeColor = hasColors ? (product.colors[selectedColorIdx] ?? product.colors[0]) : null;

  // Derive available sizes from actual variants scoped to activeColor (or product.sizes when no variants exist)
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

  // Exact variant match without falling back to variants[0] on mismatch
  const matchedVariant = hasVariants
    ? product.variants.find((v) => {
        const colorOk = !activeColor || !v.color || v.color.toLowerCase() === activeColor.name.toLowerCase();
        const sizeOk = !hasSizes || (Boolean(selectedSize) && v.size?.toLowerCase() === selectedSize.toLowerCase());
        return colorOk && sizeOk;
      }) ?? null
    : null;

  const currentPrice = matchedVariant?.price ?? product.price;
  const currentCompareAtPrice = matchedVariant?.compareAtPrice ?? product.compareAtPrice;
  const currentStockCount = hasVariants
    ? Math.max(0, Number(matchedVariant?.stock ?? 0))
    : product.inStock
    ? 99
    : 0;
  const isSelectedSizeInStock = hasVariants
    ? Boolean(matchedVariant && currentStockCount > 0)
    : Boolean(product.inStock);
  const clampedQuantity =
    currentStockCount > 0 ? Math.min(Math.max(1, quantity), currentStockCount) : 1;

  const mainImageSrc =
    matchedVariant?.image ||
    safeImages[activeImageIdx] ||
    safeImages[0] ||
    "/assets/images/placeholder.jpg";

  const handleAddToCart = async () => {
    if (isAddingToCart) return;

    if (hasVariants && !matchedVariant) {
      toast.error("Select Valid Option", "Please choose an available color and size combination.");
      return;
    }

    if (!isSelectedSizeInStock || currentStockCount <= 0) {
      toast.error("Out of Stock", "Selected option is currently out of stock.");
      return;
    }

    setIsAddingToCart(true);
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
        selectedSize: selectedSize || "One Size",
        quantity: clampedQuantity,
        maxStock: currentStockCount,
      });

      const optionLabel = [selectedSize, activeColor?.name].filter(Boolean).join(", ");
      toast.success(
        "Added to Bag",
        optionLabel ? `${product.name} (${optionLabel}) added.` : `${product.name} added.`
      );
      openCart();
    } catch (err: unknown) {
      const msg = (err as { message?: string })?.message || "Unable to add this garment to your bag.";
      toast.error("Could Not Add to Bag", msg);
    } finally {
      setIsAddingToCart(false);
    }
  };

  const handleWishlistToggle = async () => {
    if (!product) return;
    const added = await toggleItem(product.id);
    if (added === true) {
      toast.success("Added to Wishlist", `${product.name} saved to your wishlist.`);
    } else if (added === false) {
      toast.info("Removed from Wishlist", `${product.name} removed from your wishlist.`);
    }
  };

  const handleColorSelect = (idx: number) => {
    setSelectedColorIdx(idx);
    if (!product) return;

    const color = product.colors[idx];
    if (!color) return;

    if (hasVariants) {
      const nextColorVariants = product.variants.filter(
        (v) => !v.color || v.color.toLowerCase() === color.name.toLowerCase()
      );
      const currentSizeMatch = nextColorVariants.find(
        (v) => v.size?.toLowerCase() === selectedSize.toLowerCase() && v.stock > 0
      );
      const nextVariant =
        currentSizeMatch ||
        nextColorVariants.find((v) => v.stock > 0) ||
        nextColorVariants[0] ||
        null;

      if (nextVariant) {
        if (nextVariant.size) {
          setSelectedSize(nextVariant.size);
        } else {
          setSelectedSize("");
        }
        setQuantity((prev) =>
          nextVariant.stock > 0 ? Math.min(Math.max(1, prev), nextVariant.stock) : 1
        );
      } else {
        setSelectedSize("");
        setQuantity(1);
      }
    }

    // Synchronize main showcase photo with the selected color swatch
    const variantWithImage = product.variants?.find(
      (v) => v.color?.toLowerCase() === color.name.toLowerCase() && v.image
    );
    const targetImage = color.image || variantWithImage?.image;

    if (targetImage) {
      const foundIdx = safeImages.findIndex((img) => img === targetImage);
      if (foundIdx !== -1) {
        setActiveImageIdx(foundIdx);
        return;
      }
    }

    if (safeImages[idx]) {
      setActiveImageIdx(idx);
    }
  };

  const handleSizeSelect = (sizeName: string, stockCount: number) => {
    setSelectedSize(sizeName);
    setQuantity((prev) => (stockCount > 0 ? Math.min(Math.max(1, prev), stockCount) : 1));
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-16">
      {/* Breadcrumb */}
      <Breadcrumb
        items={[
          { label: "Home", href: "/" },
          { label: "Shop", href: "/shop" },
          { label: product.category, href: `/shop?category=${product.categorySlug}` },
          { label: product.name },
        ]}
      />

      {/* Main Product Layout */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
        {/* Left: Product Gallery (with zoom modal trigger) */}
        <div className="lg:col-span-7 flex flex-col-reverse md:flex-row gap-4">
          {/* Thumbnails */}
          {safeImages.length > 1 && (
            <div className="flex md:flex-col gap-3 overflow-x-auto no-scrollbar md:w-20 shrink-0">
              {safeImages.map((img, i) => (
                <button
                  key={i}
                  onClick={() => setActiveImageIdx(i)}
                  className={`relative w-18 h-24 md:w-20 md:h-26 rounded-2xl overflow-hidden border-2 transition-all shrink-0 cursor-pointer ${
                    activeImageIdx === i
                      ? "border-neutral-900 shadow-sm"
                      : "border-neutral-200/80 opacity-70 hover:opacity-100"
                  }`}
                >
                  <Image src={img} alt="Thumbnail" fill className="object-cover" />
                </button>
              ))}
            </div>
          )}

          {/* Main Showcase Image */}
          <div className="relative flex-1 aspect-3/4 rounded-3xl overflow-hidden bg-neutral-100 border border-neutral-200/70 shadow-xs group">
            <Image
              src={mainImageSrc}
              alt={product.name}
              fill
              priority
              className="object-cover cursor-zoom-in"
              onClick={() => setIsZoomOpen(true)}
            />

            {/* Sale Badge */}
            {product.isSale && (
              <span className="absolute top-4 left-4 px-3 py-1 text-xs font-bold uppercase tracking-wider bg-rose-600 text-white rounded-md shadow-xs">
                Sale
              </span>
            )}

            {/* Zoom Button */}
            <button
              onClick={() => setIsZoomOpen(true)}
              className="absolute bottom-4 right-4 p-2.5 rounded-full bg-white/90 text-neutral-800 shadow-md hover:bg-neutral-900 hover:text-white transition-all cursor-pointer"
              title="Click to Zoom Image"
            >
              <Maximize2 className="w-4 h-4" />
            </button>
          </div>
        </div>

        {/* Right: Dynamic Selection & Purchase Panel */}
        <div className="lg:col-span-5 space-y-6">
          <div>
            <span className="text-[11px] font-bold uppercase tracking-widest text-neutral-400">
              {product.gender.toUpperCase()} • {product.category}
            </span>
            <h1 className="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight mt-1">
              {product.name}
            </h1>
            <p className="text-xs text-neutral-500 mt-1">{product.subtitle}</p>

            {/* Rating & Review Count */}
            <div className="flex items-center gap-2 mt-3 text-xs text-neutral-600">
              {product.reviewCount > 0 ? (
                <>
                  <div className="flex items-center text-amber-400">
                    {Array.from({ length: 5 }).map((_, i) => (
                      <Star
                        key={i}
                        className={`w-3.5 h-3.5 ${
                          i < Math.round(product.rating) ? "fill-current" : "text-neutral-200"
                        }`}
                      />
                    ))}
                  </div>
                  <span className="font-bold text-neutral-900">{product.rating.toFixed(1)}</span>
                  <span className="text-neutral-400">•</span>
                  <a
                    href="#reviews"
                    onClick={() => setActiveTab("reviews")}
                    className="underline hover:text-neutral-900 cursor-pointer"
                  >
                    {product.reviewCount} customer {product.reviewCount === 1 ? "review" : "reviews"}
                  </a>
                </>
              ) : (
                <>
                  <div className="flex items-center text-neutral-300">
                    {Array.from({ length: 5 }).map((_, i) => (
                      <Star key={i} className="w-3.5 h-3.5 text-neutral-200" />
                    ))}
                  </div>
                  <span className="text-neutral-400">0.0 (0 reviews)</span>
                  <span className="text-neutral-300">•</span>
                  <a
                    href="#reviews"
                    onClick={() => setActiveTab("reviews")}
                    className="text-neutral-500 underline hover:text-neutral-900 cursor-pointer"
                  >
                    Be the first to review
                  </a>
                </>
              )}
            </div>
          </div>

          {/* Pricing & Sale Discount */}
          <div className="flex items-baseline gap-3 pb-4 border-b border-neutral-100">
            <span className="text-2xl font-black text-neutral-900">
              {formatPrice(currentPrice)}
            </span>
            {currentCompareAtPrice && currentCompareAtPrice > currentPrice && (
              <>
                <span className="text-sm text-neutral-400 line-through">
                  {formatPrice(currentCompareAtPrice)}
                </span>
                <span className="text-xs font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200">
                  Save {Math.round(((currentCompareAtPrice - currentPrice) / currentCompareAtPrice) * 100)}%
                </span>
              </>
            )}
          </div>

          {/* Color Selector */}
          {hasColors && activeColor && (
            <div className="space-y-2.5">
              <div className="flex items-center justify-between text-xs">
                <span className="font-bold text-neutral-900">
                  Color: <span className="font-normal text-neutral-600">{activeColor.name}</span>
                </span>
              </div>
              <div className="flex items-center gap-2.5">
                {product.colors.map((color, idx) => (
                  <button
                    key={color.name}
                    onClick={() => handleColorSelect(idx)}
                    className={`w-8 h-8 rounded-full border transition-all cursor-pointer ${
                      selectedColorIdx === idx
                        ? "ring-2 ring-neutral-900 ring-offset-2 border-white scale-105"
                        : "border-black/20 hover:scale-105"
                    }`}
                    style={{ backgroundColor: color.hex }}
                    title={color.name}
                  />
                ))}
              </div>
            </div>
          )}

          {/* Size Selector with Size Guide */}
          {(hasSizes || Boolean(product.sizeGuide)) && (
            <div className="space-y-2.5">
              <div className="flex items-center justify-between text-xs">
                {hasSizes ? (
                  <span className="font-bold text-neutral-900">
                    Size: <span className="font-normal text-neutral-600">{selectedSize || "Select"}</span>
                  </span>
                ) : (
                  <span />
                )}
                {Boolean(product.sizeGuide) && (
                  <button
                    type="button"
                    onClick={() => setIsSizeGuideOpen(true)}
                    className="inline-flex items-center gap-1 text-[11px] font-semibold text-neutral-600 hover:text-neutral-950 underline cursor-pointer"
                  >
                    <Ruler className="w-3.5 h-3.5" /> Size Guide
                  </button>
                )}
              </div>
              {hasSizes && (
                <div className="flex flex-wrap gap-2">
                  {displaySizes.map((sz) => (
                    <button
                      key={sz.name}
                      disabled={!sz.inStock}
                      onClick={() => handleSizeSelect(sz.name, sz.stockCount)}
                      className={`min-w-12 h-11 px-3 text-xs font-bold rounded-xl border transition-all cursor-pointer ${
                        !sz.inStock
                          ? "opacity-30 border-dashed line-through cursor-not-allowed bg-neutral-50 text-neutral-400"
                          : selectedSize === sz.name
                          ? "bg-neutral-900 text-white border-neutral-900 shadow-xs"
                          : "bg-white text-neutral-800 border-neutral-200 hover:border-neutral-400"
                      }`}
                    >
                      {sz.name}
                    </button>
                  ))}
                </div>
              )}
            </div>
          )}

          {/* Stock Indicator */}
          <div className="text-xs">
            {isSelectedSizeInStock ? (
              <div className="flex items-center gap-2 text-emerald-700 font-semibold">
                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                <span>In Stock — Ready to dispatch in 24 hours</span>
              </div>
            ) : (
              <div className="flex items-center gap-2 text-rose-600 font-semibold">
                <span className="w-2 h-2 rounded-full bg-rose-500" />
                <span>Out of stock in {selectedSize}. Select another size.</span>
              </div>
            )}
          </div>

          {/* Quantity & Add to Cart */}
          <div className="space-y-3 pt-2">
            <div className="flex items-center gap-3">
              {/* Quantity Stepper */}
              <div className="flex items-center border border-neutral-200 rounded-full px-3 h-12 bg-white">
                <button
                  onClick={() => setQuantity(Math.max(1, clampedQuantity - 1))}
                  className="p-1 text-neutral-600 hover:text-neutral-950 transition-colors cursor-pointer"
                  aria-label="Decrease quantity"
                >
                  <Minus className="w-3.5 h-3.5" />
                </button>
                <span className="w-10 text-center text-xs font-bold text-neutral-900">
                  {clampedQuantity}
                </span>
                <button
                  onClick={() => setQuantity(Math.min(Math.max(1, currentStockCount), clampedQuantity + 1))}
                  className="p-1 text-neutral-600 hover:text-neutral-950 transition-colors cursor-pointer"
                  aria-label="Increase quantity"
                >
                  <Plus className="w-3.5 h-3.5" />
                </button>
              </div>

              {/* Add to Bag Button */}
              <button
                onClick={() => void handleAddToCart()}
                disabled={!isSelectedSizeInStock || isAddingToCart}
                className="flex-1 h-12 bg-neutral-950 hover:bg-neutral-800 text-white rounded-full font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-md transition-all active:scale-98 cursor-pointer disabled:opacity-50"
              >
                <ShoppingBag className="w-4 h-4" />
                <span>
                  {isAddingToCart
                    ? "Adding..."
                    : isSelectedSizeInStock
                    ? `Add to Bag • ${formatPrice(currentPrice * clampedQuantity)}`
                    : "Out of Stock"}
                </span>
              </button>

              {/* Wishlist Button */}
              <button
                onClick={handleWishlistToggle}
                className={`w-12 h-12 rounded-full border flex items-center justify-center transition-all cursor-pointer ${
                  isWishlisted
                    ? "bg-rose-50 border-rose-200 text-rose-600"
                    : "border-neutral-200 hover:bg-neutral-50 text-neutral-700"
                }`}
                aria-label="Wishlist"
              >
                <Heart className={`w-5 h-5 ${isWishlisted ? "fill-rose-600" : ""}`} />
              </button>
            </div>
          </div>

          {/* Value Props Strip */}
          <div className="p-4 rounded-2xl bg-neutral-50 border border-neutral-100 divide-y divide-neutral-100 text-xs text-neutral-600 space-y-2">
            <div className="flex items-center gap-2.5 pb-2">
              <Truck className="w-4 h-4 text-neutral-700 shrink-0" />
              <span>Complimentary shipping on orders above ${APP_CONFIG.freeShippingThreshold}.</span>
            </div>
            <div className="flex items-center gap-2.5 pt-2">
              <RotateCcw className="w-4 h-4 text-neutral-700 shrink-0" />
              <span>Hassle-free 30-day returns and exchanges.</span>
            </div>
            <div className="flex items-center gap-2.5 pt-2">
              <ShieldCheck className="w-4 h-4 text-neutral-700 shrink-0" />
              <span>Pre-washed organic fibers guaranteed against post-wash shrinkage.</span>
            </div>
          </div>
        </div>
      </div>

      {/* Redesigned Review System & Product Tabs Section (MCP Reference) */}
      <ProductReviewsSection
        product={product}
        userReview={userReview}
        userEligibility={
          userEligibility || {
            isAuthenticated: !!ApiClient.getAuthToken(),
            hasPurchased: false,
            canReview: !!ApiClient.getAuthToken(),
          }
        }
        activeTab={activeTab}
        onTabChange={(tab) => setActiveTab(tab)}
        onWriteReview={handleWriteReviewClick}
        onReviewDeleted={() => {
          setUserReview(null);
          loadReviewDetails(product.slug);
        }}
        onOpenSizeGuide={() => setIsSizeGuideOpen(true)}
      />

      {/* Related Products */}
      {relatedProducts.length > 0 && (
        <div className="pt-10 border-t border-neutral-200">
          <h2 className="text-xl font-black text-neutral-900 tracking-tight mb-6">
            Pair It With / Related Styles
          </h2>
          <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
            {relatedProducts.map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>
        </div>
      )}

      {/* Fullscreen Image Zoom Modal */}
      <Modal isOpen={isZoomOpen} onClose={() => setIsZoomOpen(false)} maxWidth="4xl">
        <div className="relative aspect-4/5 w-full rounded-2xl overflow-hidden bg-neutral-100">
          <Image
            src={mainImageSrc}
            alt={product.name}
            fill
            className="object-contain"
          />
        </div>
      </Modal>

      {/* Sizing Guide Modal (rendered only from real product.sizeGuide data) */}
      {Boolean(product.sizeGuide) && (() => {
        const sizeGuideRows = Array.isArray(product.sizeGuide) ? product.sizeGuide : null;
        const sizeGuideCols = sizeGuideRows && sizeGuideRows.length > 0 ? Object.keys(sizeGuideRows[0]) : [];
        return (
          <Modal
            isOpen={isSizeGuideOpen}
            onClose={() => setIsSizeGuideOpen(false)}
            maxWidth="lg"
            title="Garment Sizing Guide"
            description="Measurements provided for this garment."
          >
            <div className="overflow-x-auto text-xs pt-2">
              {sizeGuideRows && sizeGuideRows.length > 0 ? (
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="border-b border-neutral-200 font-bold text-neutral-900">
                      {sizeGuideCols.map((col) => (
                        <th key={col} className="py-2 capitalize">
                          {col.replace(/_/g, " ")}
                        </th>
                      ))}
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-neutral-100 text-neutral-600">
                    {sizeGuideRows.map((row, idx) => (
                      <tr key={idx}>
                        {sizeGuideCols.map((col) => (
                          <td key={col} className="py-2.5">
                            {String(row[col] ?? "—")}
                          </td>
                        ))}
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : (
                <div className="space-y-2 text-neutral-700">
                  {Object.entries((product.sizeGuide as Record<string, unknown>) || {}).map(([k, v]) => (
                    <div key={k} className="flex justify-between py-1.5 border-b border-neutral-100">
                      <span className="font-bold text-neutral-900 capitalize">{k.replace(/_/g, " ")}</span>
                      <span>{typeof v === "object" ? JSON.stringify(v) : String(v)}</span>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </Modal>
        );
      })()}
      {/* Customer Review Modal */}
      {product && (
        <ReviewModal
          isOpen={isReviewModalOpen}
          onClose={() => setIsReviewModalOpen(false)}
          product={product}
          hasPurchased={userEligibility?.hasPurchased ?? false}
          onSuccess={() => loadReviewDetails(product.slug || product.id)}
        />
      )}
    </div>
  );
}

