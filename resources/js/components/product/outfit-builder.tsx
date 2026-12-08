"use client";

import React, { useEffect, useMemo, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Check, Loader2, ShoppingBag } from "lucide-react";
import { CmsService } from "@/services/cms.service";
import { CartService } from "@/services/cart.service";
import type { Product, ProductVariant } from "@/types/product";
import { formatPrice } from "@/lib/utils";
import { useCartStore } from "@/stores/cart-store";
import { toast } from "@/components/ui/toast";
import { Modal } from "@/components/ui/modal";

function getPurchasableVariants(product: Product): ProductVariant[] {
  if (!Array.isArray(product.variants)) return [];
  return product.variants.filter((v) => Boolean(v?.id) && Number(v.stock) > 0);
}

function isValidOutfitProduct(product: unknown): product is Product {
  if (!product || typeof product !== "object") return false;
  const candidate = product as Product;
  return (
    Boolean(candidate.id) &&
    Boolean(candidate.name) &&
    Boolean(candidate.slug) &&
    getPurchasableVariants(candidate).length > 0
  );
}

interface FailedOutfitItem {
  id: string;
  name: string;
  reason: string;
}

export const OutfitBuilder: React.FC = () => {
  const { addItem, applyBackendCart, openCart } = useCartStore();

  const [sectionTitle, setSectionTitle] = useState<string>("Build Your Outfit");
  const [sectionSubtitle, setSectionSubtitle] = useState<string>("Mix. Match. Make it yours.");
  const [products, setProducts] = useState<Product[]>([]);
  const [isLoaded, setIsLoaded] = useState<boolean>(false);

  const [selectedProductIds, setSelectedProductIds] = useState<string[]>([]);
  const [selectedVariantIds, setSelectedVariantIds] = useState<Record<string, string>>({});
  const [addedProductIds, setAddedProductIds] = useState<string[]>([]);
  const [failedItems, setFailedItems] = useState<FailedOutfitItem[]>([]);
  const [isBuilderModalOpen, setIsBuilderModalOpen] = useState<boolean>(false);
  const [isSubmitting, setIsSubmitting] = useState<boolean>(false);

  useEffect(() => {
    let active = true;

    CmsService.getHomepageSections()
      .then((sections) => {
        if (!active) return;

        const section = sections?.outfit_builder;
        if (!section || !section.is_active || !Array.isArray(section.resolved_products)) {
          setProducts([]);
          setIsLoaded(true);
          return;
        }

        const validProducts = section.resolved_products.filter(isValidOutfitProduct);
        if (validProducts.length === 0) {
          setProducts([]);
          setIsLoaded(true);
          return;
        }

        const initialVariantIds: Record<string, string> = {};
        validProducts.forEach((product) => {
          const purchasable = getPurchasableVariants(product);
          if (purchasable[0]) {
            initialVariantIds[String(product.id)] = String(purchasable[0].id);
          }
        });

        setSectionTitle(section.title || "Build Your Outfit");
        setSectionSubtitle(section.subtitle || "Mix. Match. Make it yours.");
        setProducts(validProducts);
        setSelectedProductIds(validProducts.map((p) => String(p.id)));
        setSelectedVariantIds(initialVariantIds);
        setIsLoaded(true);
      })
      .catch(() => {
        if (!active) return;
        setProducts([]);
        setIsLoaded(true);
      });

    return () => {
      active = false;
    };
  }, []);

  const activeProducts = useMemo(
    () => products.filter((p) => selectedProductIds.includes(String(p.id))),
    [products, selectedProductIds]
  );

  const pendingProducts = useMemo(
    () => activeProducts.filter((p) => !addedProductIds.includes(String(p.id))),
    [activeProducts, addedProductIds]
  );

  const getSelectedVariant = React.useCallback(
    (product: Product): ProductVariant | null => {
      const purchasable = getPurchasableVariants(product);
      if (purchasable.length === 0) return null;
      const chosenId = selectedVariantIds[String(product.id)];
      return purchasable.find((v) => String(v.id) === String(chosenId)) ?? purchasable[0];
    },
    [selectedVariantIds]
  );

  const subtotal = useMemo(() => {
    return activeProducts.reduce((acc, product) => {
      const variant = getSelectedVariant(product);
      return acc + (variant ? Number(variant.price) : 0);
    }, 0);
  }, [activeProducts, getSelectedVariant]);

  // Hide completely until loaded and backed by at least one real purchasable product
  if (!isLoaded || products.length === 0) {
    return null;
  }

  const toggleItemSelection = (productId: string) => {
    if (addedProductIds.includes(productId)) {
      return;
    }
    if (selectedProductIds.includes(productId)) {
      if (selectedProductIds.length <= 1) {
        toast.info("At least one item must remain in your look.");
        return;
      }
      setSelectedProductIds((prev) => prev.filter((id) => id !== productId));
      setFailedItems((prev) => prev.filter((item) => item.id !== productId));
    } else {
      setSelectedProductIds((prev) => [...prev, productId]);
    }
  };

  const handleAddLookToBag = async () => {
    if (isSubmitting) return;

    if (activeProducts.length === 0) {
      toast.info("Select at least one garment to add to your bag.");
      return;
    }

    if (pendingProducts.length === 0) {
      setIsBuilderModalOpen(false);
      toast.info("Already in Bag", "All selected outfit items are already in your bag.");
      openCart();
      return;
    }

    const itemsToAdd: Array<{ product: Product; variant: ProductVariant }> = [];
    for (const product of pendingProducts) {
      const variant = getSelectedVariant(product);
      if (!variant || !variant.id || Number(variant.stock) <= 0) {
        toast.error(
          "Unavailable Option",
          `${product.name} does not have a valid in-stock variant selected.`
        );
        return;
      }
      itemsToAdd.push({ product, variant });
    }

    setIsSubmitting(true);
    const newlyAddedNames: string[] = [];
    const runFailures: FailedOutfitItem[] = [];

    try {
      for (const { product, variant } of itemsToAdd) {
        const productId = String(product.id);
        const image = variant.image || product.images?.[0] || "/assets/images/placeholder.jpg";
        try {
          await addItem({
            productId,
            variantId: String(variant.id),
            sku: variant.sku,
            slug: product.slug,
            name: product.name,
            price: Number(variant.price),
            originalPrice: variant.compareAtPrice ? Number(variant.compareAtPrice) : undefined,
            image,
            selectedColor: variant.color || "Standard",
            selectedSize: variant.size || "One Size",
            quantity: 1,
            maxStock: Number(variant.stock),
          });
          newlyAddedNames.push(product.name);
          setAddedProductIds((prev) =>
            prev.includes(productId) ? prev : [...prev, productId]
          );
          setFailedItems((prev) => prev.filter((item) => item.id !== productId));
        } catch (err: unknown) {
          const message =
            (err as { message?: string })?.message || "Unable to add this garment right now.";
          runFailures.push({ id: productId, name: product.name, reason: message });
        }
      }

      setFailedItems(runFailures);

      if (runFailures.length === 0) {
        const totalInLook = activeProducts.length;
        setAddedProductIds([]);
        setFailedItems([]);
        setIsBuilderModalOpen(false);
        toast.success(
          "Complete Look Added!",
          `${totalInLook} outfit ${totalInLook === 1 ? "essential" : "essentials"} added to your bag.`
        );
        openCart();
      } else if (newlyAddedNames.length > 0 || addedProductIds.length > 0) {
        const refreshedCart = await CartService.getCart();
        if (refreshedCart) {
          applyBackendCart(refreshedCart);
        }
        const failedNames = runFailures.map((f) => f.name).join(", ");
        const syncNote = refreshedCart
          ? ""
          : " Cart refresh failed; please reopen your bag to confirm current items.";
        toast.error(
          "Partial Look Added",
          `Added: ${newlyAddedNames.join(", ") || "previous items"}. Failed: ${failedNames}. Retry will only submit failed items.${syncNote}`
        );
      } else {
        const firstReason = runFailures[0]?.reason || "Could not add selected items to your bag.";
        toast.error("Could Not Add Outfit", firstReason);
      }
    } finally {
      setIsSubmitting(false);
    }
  };

  const leadProduct = activeProducts[0] || products[0];
  const leadVariant = leadProduct ? getSelectedVariant(leadProduct) : null;
  const compositeImage =
    leadVariant?.image || leadProduct?.images?.[0] || "/assets/images/placeholder.jpg";

  const hasPartialProgress = addedProductIds.length > 0 && pendingProducts.length > 0;

  return (
    <section className="my-14 sm:my-20" data-testid="outfit-builder">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="rounded-3xl bg-neutral-100/80 border border-neutral-200/80 p-5 sm:p-8">
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
            {/* Left Header Box */}
            <div className="lg:col-span-3 space-y-3">
              <span className="text-[11px] font-bold uppercase tracking-wider text-neutral-500">
                Curated Styling
              </span>
              <h2 className="text-2xl sm:text-3xl font-black text-neutral-900 tracking-tight leading-tight">
                {sectionTitle}
              </h2>
              {sectionSubtitle && (
                <p className="text-xs sm:text-sm text-neutral-600 leading-relaxed">
                  {sectionSubtitle}
                </p>
              )}
              <div className="pt-2">
                <button
                  type="button"
                  onClick={() => setIsBuilderModalOpen(true)}
                  className="px-6 py-3 bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold rounded-full transition-all shadow-sm active:scale-98 cursor-pointer"
                >
                  Start Building
                </button>
              </div>
            </div>

            {/* Right Interactive Formula Grid */}
            <div className="lg:col-span-9 overflow-x-auto no-scrollbar py-2">
              <div className="flex items-center gap-3 sm:gap-4 min-w-[700px]">
                {products.map((product, idx) => {
                  const variant = getSelectedVariant(product);
                  const imageSrc = variant?.image || product.images?.[0] || "/assets/images/placeholder.jpg";
                  const displayPrice = variant ? Number(variant.price) : Number(product.price);

                  return (
                    <React.Fragment key={product.id}>
                      <Link
                        href={`/products/${product.slug}`}
                        className="flex-1 bg-white rounded-2xl p-3 border border-neutral-200/70 shadow-xs flex flex-col items-center text-center group"
                      >
                        <div className="relative w-24 h-32 rounded-xl overflow-hidden bg-neutral-50 mb-2">
                          <Image
                            src={imageSrc}
                            alt={product.name}
                            fill
                            className="object-cover group-hover:scale-105 transition-transform duration-300"
                          />
                        </div>
                        <h4 className="text-xs font-bold text-neutral-900 truncate w-full">
                          {product.name}
                        </h4>
                        <span className="text-xs font-semibold text-neutral-500 mt-0.5">
                          {formatPrice(displayPrice)}
                        </span>
                      </Link>

                      {idx < products.length - 1 ? (
                        <span className="text-neutral-400 font-light text-base shrink-0">+</span>
                      ) : (
                        <span className="text-neutral-400 font-light text-base shrink-0">=</span>
                      )}
                    </React.Fragment>
                  );
                })}

                {/* Final Composite Look Tile */}
                <div className="flex-1 bg-white rounded-2xl p-3 border-2 border-neutral-900/10 shadow-sm flex flex-col items-center text-center">
                  <div className="relative w-24 h-32 rounded-xl overflow-hidden bg-neutral-100 mb-2">
                    <Image
                      src={compositeImage}
                      alt="Your Look"
                      fill
                      className="object-cover"
                    />
                  </div>
                  <h4 className="text-xs font-black text-neutral-900">Your Look</h4>
                  <span className="text-xs font-bold text-neutral-900 mt-0.5">
                    {formatPrice(subtotal)}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Outfit Customizer Modal */}
      <Modal
        isOpen={isBuilderModalOpen}
        onClose={() => {
          if (!isSubmitting) setIsBuilderModalOpen(false);
        }}
        maxWidth="3xl"
        title="Customize Your Everyday Look"
        description="Select an available variant for each garment, or toggle items off before adding to your bag."
      >
        <div className="space-y-6 pt-2">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {products.map((product) => {
              const productId = String(product.id);
              const isSelected = selectedProductIds.includes(productId);
              const isAlreadyAdded = addedProductIds.includes(productId);
              const itemFailure = failedItems.find((f) => f.id === productId);
              const purchasableVariants = getPurchasableVariants(product);
              const activeVariant = getSelectedVariant(product);
              const imageSrc =
                activeVariant?.image || product.images?.[0] || "/assets/images/placeholder.jpg";

              return (
                <div
                  key={productId}
                  className={`p-4 rounded-2xl border transition-all ${
                    isAlreadyAdded
                      ? "border-emerald-500/70 bg-emerald-50/40 shadow-xs"
                      : itemFailure
                      ? "border-rose-400 bg-rose-50/30 shadow-xs"
                      : isSelected
                      ? "border-neutral-900 bg-white shadow-xs"
                      : "border-neutral-200 bg-neutral-50 opacity-60"
                  }`}
                >
                  <div className="flex items-start gap-3">
                    <div className="relative w-16 h-20 rounded-xl overflow-hidden bg-neutral-100 shrink-0">
                      <Image src={imageSrc} alt={product.name} fill className="object-cover" />
                    </div>
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between gap-2">
                        <h4 className="text-xs font-bold text-neutral-900 truncate">
                          {product.name}
                        </h4>
                        {isAlreadyAdded ? (
                          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold shrink-0">
                            <Check className="w-3 h-3" /> In Bag
                          </span>
                        ) : (
                          <input
                            type="checkbox"
                            checked={isSelected}
                            disabled={isSubmitting}
                            onChange={() => toggleItemSelection(productId)}
                            aria-label={`Include ${product.name}`}
                            className="w-4 h-4 rounded text-neutral-900 cursor-pointer accent-neutral-900"
                          />
                        )}
                      </div>
                      <p className="text-xs text-neutral-500 mt-0.5">
                        {activeVariant?.color || "Standard"}
                      </p>
                      <p className="text-xs font-bold text-neutral-900 mt-1">
                        {formatPrice(activeVariant ? Number(activeVariant.price) : Number(product.price))}
                      </p>

                      {itemFailure && (
                        <p className="text-[11px] text-rose-600 font-medium mt-1">
                          {itemFailure.reason}
                        </p>
                      )}

                      {isSelected && !isAlreadyAdded && (
                        <div className="mt-2 flex flex-wrap items-center gap-1.5">
                          <span className="text-[10px] font-semibold text-neutral-400 uppercase">
                            Option:
                          </span>
                          {purchasableVariants.map((variant) => {
                            const isActiveVariant = String(activeVariant?.id) === String(variant.id);
                            const label = variant.color
                              ? `${variant.size || "One Size"} · ${variant.color}`
                              : variant.size || variant.sku;
                            return (
                              <button
                                key={variant.id}
                                type="button"
                                disabled={isSubmitting}
                                onClick={() =>
                                  setSelectedVariantIds((prev) => ({
                                    ...prev,
                                    [productId]: String(variant.id),
                                  }))
                                }
                                className={`px-2 py-0.5 text-[10px] font-semibold rounded-md border cursor-pointer disabled:opacity-50 ${
                                  isActiveVariant
                                    ? "bg-neutral-900 text-white border-neutral-900"
                                    : "bg-white text-neutral-700 border-neutral-200 hover:border-neutral-400"
                                }`}
                              >
                                {label}
                              </button>
                            );
                          })}
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>

          <div className="pt-4 border-t border-neutral-100 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
              <span className="text-xs text-neutral-500">
                Selected ({activeProducts.length} items):
              </span>
              <div className="text-xl font-black text-neutral-900">{formatPrice(subtotal)}</div>
            </div>

            <button
              type="button"
              disabled={isSubmitting}
              onClick={handleAddLookToBag}
              className="w-full sm:w-auto px-8 py-3.5 bg-neutral-900 hover:bg-neutral-800 disabled:opacity-60 text-white rounded-full text-xs font-bold shadow-md flex items-center justify-center gap-2 cursor-pointer transition-all active:scale-98"
            >
              {isSubmitting ? (
                <>
                  <Loader2 className="w-4 h-4 animate-spin" /> Adding Look...
                </>
              ) : hasPartialProgress ? (
                <>
                  <ShoppingBag className="w-4 h-4" /> Retry Failed {pendingProducts.length}{" "}
                  {pendingProducts.length === 1 ? "Item" : "Items"}
                </>
              ) : (
                <>
                  <ShoppingBag className="w-4 h-4" /> Add All {activeProducts.length} Items to Bag
                </>
              )}
            </button>
          </div>
        </div>
      </Modal>
    </section>
  );
};
