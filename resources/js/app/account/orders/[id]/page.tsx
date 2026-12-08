"use client";

import React, { use, useEffect, useState, useCallback } from "react";
import Link from "next/link";
import Image from "next/image";
import { OrdersService } from "@/services/orders.service";
import { CheckoutService, BankTransferDetails } from "@/services/checkout.service";
import { Order } from "@/types/order";
import type { ClassifiedApiError } from "@/lib/api-error";
import { formatPrice, formatDate } from "@/lib/utils";
import { ORDER_STATUS_DETAILS } from "@/constants";
import {
  ArrowLeft,
  Truck,
  Printer,
  CheckCircle2,
  PenLine,
  Clock,
  AlertCircle,
  XCircle,
} from "lucide-react";
import { ReviewModal, ReviewModalProduct } from "@/components/product/review-modal";
import { Modal } from "@/components/ui/modal";
import { Button } from "@/components/ui/button";
import { toast } from "@/components/ui/toast";

export default function OrderDetailsPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const resolvedParams = use(params);
  const orderId = resolvedParams.id;

  const [order, setOrder] = useState<Order | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [loadError, setLoadError] = useState<ClassifiedApiError | null>(null);
  const [reviewTarget, setReviewTarget] = useState<{
    product: ReviewModalProduct;
    orderId: string;
  } | null>(null);
  const [bankDetails, setBankDetails] = useState<BankTransferDetails | null>(null);
  const [transferReference, setTransferReference] = useState("");
  const [transferNotes, setTransferNotes] = useState("");
  const [proofFile, setProofFile] = useState<File | null>(null);
  const [isUploadingProof, setIsUploadingProof] = useState(false);
  const [proofFeedback, setProofFeedback] = useState<{ type: "success" | "error"; message: string } | null>(null);
  const [isCancelModalOpen, setIsCancelModalOpen] = useState(false);
  const [cancelReason, setCancelReason] = useState("Changed my mind");
  const [isCancelling, setIsCancelling] = useState(false);
  const [cancelError, setCancelError] = useState<string | null>(null);

  const loadOrder = useCallback(async () => {
    setIsLoading(true);
    const res = await OrdersService.getByIdDetailed(orderId);
    setOrder(res.order);
    setLoadError(res.error);
    setIsLoading(false);
  }, [orderId]);

  useEffect(() => {
    let active = true;
    OrdersService.getByIdDetailed(orderId).then((res) => {
      if (!active) return;
      setOrder(res.order);
      setLoadError(res.error);
      setIsLoading(false);
    });
    return () => {
      active = false;
    };
  }, [orderId]);

  useEffect(() => {
    if (order?.paymentMethod?.toLowerCase().includes("bank") && order.paymentStatus !== "paid") {
      CheckoutService.getPaymentMethods()
        .then((res) => {
          const bankMethod = res.methods?.find((m) => m.code === "bank");
          if (bankMethod?.bank_details) {
            setBankDetails(bankMethod.bank_details);
          }
        })
        .catch(() => {});
    }
  }, [order?.paymentMethod, order?.paymentStatus]);

  const handleProofSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!order || !proofFile || !transferReference.trim()) {
      setProofFeedback({ type: "error", message: "Please provide a transfer reference and select a proof file." });
      return;
    }

    setIsUploadingProof(true);
    setProofFeedback(null);
    try {
      const res = await CheckoutService.submitBankTransferProof(order.orderNumber, {
        transferReference: transferReference.trim(),
        proofFile,
        notes: transferNotes.trim() || undefined,
      });
      setProofFeedback({ type: "success", message: res.message });
      setTransferReference("");
      setTransferNotes("");
      setProofFile(null);
      await loadOrder();
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : undefined;
      setProofFeedback({
        type: "error",
        message: msg || "Failed to upload bank transfer proof.",
      });
    } finally {
      setIsUploadingProof(false);
    }
  };

  const canCancelOrder = Boolean(
    order &&
      (order.canCancel ??
        ["placed", "confirmed", "processing", "packed"].includes(order.status))
  );

  const handleCancelOrder = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!order || isCancelling) return;

    const trimmedReason = cancelReason.trim();
    if (!trimmedReason) {
      setCancelError("Please provide a reason for cancelling your order.");
      return;
    }

    setIsCancelling(true);
    setCancelError(null);
    try {
      const result = await OrdersService.cancelOrder(order.orderNumber, trimmedReason);
      setOrder(result.order);
      setIsCancelModalOpen(false);
      toast.success("Order Cancelled", result.message);
      await loadOrder();
    } catch (err: unknown) {
      const msg =
        err instanceof Error
          ? err.message
          : "Unable to cancel this order. Please try again.";
      setCancelError(msg);
      toast.error("Cancellation Failed", msg);
    } finally {
      setIsCancelling(false);
    }
  };

  if (isLoading) {
    return (
      <div className="py-24 text-center bg-white rounded-3xl border border-neutral-200">
        <p className="text-xs text-neutral-400">Loading order receipt...</p>
      </div>
    );
  }

  if (!order) {
    return (
      <div className="py-24 px-6 text-center bg-white rounded-3xl border border-neutral-200 space-y-4">
        <div className="w-12 h-12 rounded-full bg-neutral-100 text-neutral-700 flex items-center justify-center mx-auto">
          <AlertCircle className="w-6 h-6" />
        </div>
        <h2 className="text-lg font-bold text-neutral-900">
          {loadError?.title || "Order Not Found"}
        </h2>
        <p className="text-xs text-neutral-500 max-w-md mx-auto">
          {loadError?.message || `Could not locate order #${orderId}.`}
        </p>
        <div className="flex flex-wrap items-center justify-center gap-3 pt-1">
          {(loadError?.kind === "network" || loadError?.kind === "server" || loadError?.kind === "unknown") && (
            <button
              type="button"
              onClick={() => void loadOrder()}
              className="px-5 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors cursor-pointer"
            >
              Retry
            </button>
          )}
          {loadError?.kind === "unauthorized" && (
            <Link
              href="/auth/login"
              className="px-5 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors"
            >
              Sign In
            </Link>
          )}
          <Link
            href="/account/orders"
            className="inline-block px-5 py-2.5 bg-white border border-neutral-200 text-neutral-800 text-xs font-semibold rounded-full hover:bg-neutral-50 transition-colors"
          >
            Back to Orders
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      {/* Top Navigation */}
      <div className="flex items-center justify-between">
        <Link
          href="/account/orders"
          className="inline-flex items-center gap-1.5 text-xs font-semibold text-neutral-600 hover:text-neutral-950 transition-colors"
        >
          <ArrowLeft className="w-4 h-4" /> Back to All Orders
        </Link>

        <div className="flex items-center gap-2">
          {canCancelOrder && (
            <button
              type="button"
              onClick={() => {
                setCancelError(null);
                setIsCancelModalOpen(true);
              }}
              className="px-4 py-2 bg-white border border-rose-200 text-rose-700 hover:bg-rose-50 rounded-full text-xs font-semibold flex items-center gap-1.5 cursor-pointer shadow-xs"
            >
              <XCircle className="w-3.5 h-3.5" /> Cancel Order
            </button>
          )}
          <button
            onClick={() => window.print()}
            className="px-4 py-2 bg-white border border-neutral-200 rounded-full text-xs font-semibold text-neutral-700 hover:bg-neutral-50 flex items-center gap-1.5 cursor-pointer shadow-xs"
          >
            <Printer className="w-3.5 h-3.5" /> Print Receipt
          </button>
          <Link
            href={`/account/orders/${order.id}/track`}
            className="px-4 py-2 bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold rounded-full flex items-center gap-1.5 shadow-xs"
          >
            <Truck className="w-3.5 h-3.5" /> Track Package
          </Link>
        </div>
      </div>

      {/* Main Order Card */}
      <div className="bg-white rounded-3xl border border-neutral-200 overflow-hidden shadow-xs divide-y divide-neutral-100">
        {/* Banner Header */}
        <div className="p-6 sm:p-8 bg-neutral-50/70 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div className="flex items-center gap-3">
              <h1 className="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">
                Order #{order.orderNumber}
              </h1>
              <span
                className={`px-3 py-1 text-xs font-bold rounded-full border ${
                  ORDER_STATUS_DETAILS[order.status]?.color || "bg-neutral-100 text-neutral-800"
                }`}
              >
                {ORDER_STATUS_DETAILS[order.status]?.label || order.status}
              </span>
            </div>
            <p className="text-xs text-neutral-500 mt-1">
              Placed on {formatDate(order.date)} • Payment via {order.paymentMethod} • Payment Status:{" "}
              <strong className="capitalize text-neutral-800">
                {order.paymentStatus.replace(/_/g, " ")}
              </strong>
            </p>
            {order.status === "cancelled" && (
              <p className="text-xs text-rose-700 mt-1.5">
                Cancelled{order.cancelledAt ? ` on ${formatDate(order.cancelledAt)}` : ""}
                {order.cancellationReason ? ` — Reason: ${order.cancellationReason}` : ""}
              </p>
            )}
          </div>

          <div className="text-right">
            <span className="text-[10px] uppercase font-bold text-neutral-400 tracking-wider">
              Total Amount
            </span>
            <p className="text-2xl font-black text-neutral-900">{formatPrice(order.total)}</p>
          </div>
        </div>

        {/* Items List */}
        <div className="p-6 sm:p-8 space-y-4">
          <h3 className="text-xs font-bold uppercase tracking-wider text-neutral-400">
            Purchased Items ({order.items?.length || 0})
          </h3>
          <div className="divide-y divide-neutral-100">
            {order.items?.map((item) => (
              <div key={item.id} className="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="flex items-center gap-4">
                  <div className="relative w-16 h-20 rounded-xl overflow-hidden bg-neutral-100 shrink-0">
                    {item.image ? (
                      <Image src={item.image} alt={item.name} fill className="object-cover" />
                    ) : (
                      <div className="w-full h-full bg-neutral-200 flex items-center justify-center text-xs text-neutral-400">
                        WD
                      </div>
                    )}
                  </div>
                  <div>
                    <h4 className="text-sm font-bold text-neutral-900">{item.name}</h4>
                    <p className="text-xs text-neutral-500 mt-0.5">
                      Color: {item.color} • Size: {item.size}
                    </p>
                    <p className="text-xs text-neutral-500">Qty: {item.quantity}</p>
                  </div>
                </div>

                <div className="flex sm:flex-col items-center sm:items-end justify-between gap-2">
                  <div className="text-right">
                    <p className="text-sm font-bold text-neutral-900">{formatPrice(item.price)}</p>
                    <p className="text-xs text-neutral-400 mt-0.5">
                      Subtotal: {formatPrice(item.price * item.quantity)}
                    </p>
                  </div>

                  {order.status === "delivered" && (
                    <div className="pt-1">
                      {item.review ? (
                        item.review.status === "approved" || item.review.isApproved ? (
                          <span className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-full">
                            <CheckCircle2 className="w-3.5 h-3.5 text-emerald-600" />
                            <span>Published</span>
                            <span className="text-emerald-600 font-mono">({item.review.rating}★)</span>
                          </span>
                        ) : item.review.status === "pending" ? (
                          <span className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded-full">
                            <Clock className="w-3.5 h-3.5 text-amber-600" />
                            <span>Pending Approval</span>
                            <span className="text-amber-600 font-mono">({item.review.rating}★)</span>
                          </span>
                        ) : item.review.status === "rejected" ? (
                          <span className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-rose-800 bg-rose-50 border border-rose-200 rounded-full">
                            <AlertCircle className="w-3.5 h-3.5 text-rose-600" />
                            <span>Rejected</span>
                          </span>
                        ) : (
                          <span className="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-medium text-neutral-600 bg-neutral-100 border border-neutral-200 rounded-full">
                            <span>Archived</span>
                          </span>
                        )
                      ) : (
                        <button
                          type="button"
                          onClick={() =>
                            setReviewTarget({
                              product: {
                                id: item.productId,
                                slug: item.slug,
                                name: item.name,
                                image: item.image,
                              },
                              orderId: order.id,
                            })
                          }
                          className="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-neutral-900 bg-neutral-100 hover:bg-neutral-200 active:scale-98 rounded-full transition-all cursor-pointer shadow-2xs"
                        >
                          <PenLine className="w-3.5 h-3.5" />
                          <span>Write a Review</span>
                        </button>
                      )}
                    </div>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* Two-Column Details: Shipping & Financial Breakdown */}
        <div className="p-6 sm:p-8 grid grid-cols-1 sm:grid-cols-2 gap-8">
          {/* Shipping Details */}
          <div className="space-y-4">
            <h3 className="text-xs font-bold uppercase tracking-wider text-neutral-400">
              Delivery Address & Carrier
            </h3>
            <div className="text-xs text-neutral-700 space-y-1">
              <p className="font-bold text-neutral-900">
                {order.shippingAddress?.firstName || (order.shippingAddress as unknown as { first_name?: string })?.first_name}{" "}
                {order.shippingAddress?.lastName || (order.shippingAddress as unknown as { last_name?: string })?.last_name}
              </p>
              <p>{order.shippingAddress?.street}</p>
              {order.shippingAddress?.apartment && <p>{order.shippingAddress.apartment}</p>}
              <p>
                {order.shippingAddress?.city}, {order.shippingAddress?.state}{" "}
                {order.shippingAddress?.zipCode || (order.shippingAddress as unknown as { postal_code?: string })?.postal_code}
              </p>
              <p>{order.shippingAddress?.country}</p>
            </div>

            <div className="pt-2 text-xs text-neutral-500 space-y-1">
              <p>
                Carrier: <strong>{order.carrier || "Standard Ground"}</strong>
              </p>
              <p>
                Tracking Number: <strong>{order.trackingNumber || "Pending"}</strong>
              </p>
            </div>
          </div>

          {/* Pricing Summary */}
          <div className="space-y-3 bg-neutral-50/70 p-5 rounded-2xl">
            <h3 className="text-xs font-bold uppercase tracking-wider text-neutral-400 mb-2">
              Payment Summary
            </h3>
            <div className="flex justify-between text-xs text-neutral-600">
              <span>Subtotal</span>
              <span>{formatPrice(order.subtotal)}</span>
            </div>
            {order.discount > 0 && (
              <div className="flex justify-between text-xs text-emerald-600 font-semibold">
                <span>Discount</span>
                <span>-{formatPrice(order.discount)}</span>
              </div>
            )}
            <div className="flex justify-between text-xs text-neutral-600">
              <span>Shipping</span>
              <span>{order.shipping === 0 ? "Free" : formatPrice(order.shipping)}</span>
            </div>
            <div className="flex justify-between text-xs text-neutral-600">
              <span>Estimated Tax</span>
              <span>{formatPrice(order.tax)}</span>
            </div>
            <div className="pt-2 border-t border-neutral-200 flex justify-between text-sm font-black text-neutral-900">
              <span>Total Paid</span>
              <span>{formatPrice(order.total)}</span>
            </div>
          </div>
        </div>

        {order.paymentMethod?.toLowerCase().includes("bank") && (
          <div className="p-6 sm:p-8 bg-neutral-50/50 space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <h3 className="text-xs font-bold uppercase tracking-wider text-neutral-500">
                Bank Transfer Payment &amp; Proof Submission
              </h3>
              <span className="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase bg-neutral-100 text-neutral-800 border border-neutral-200">
                Payment Status: {order.paymentStatus.replaceAll("_", " ")}
              </span>
            </div>

            {bankDetails && order.paymentStatus !== "paid" && (
              <div className="p-4 rounded-2xl bg-white border border-neutral-200 text-xs text-neutral-700 space-y-1">
                <p><strong>Bank Name:</strong> {bankDetails.bank_name}</p>
                <p><strong>Account Title:</strong> {bankDetails.account_title}</p>
                <p><strong>Account / IBAN:</strong> <span className="font-mono">{bankDetails.account_number_or_iban}</span></p>
                {bankDetails.instructions && <p className="text-neutral-500 pt-1">{bankDetails.instructions}</p>}
              </div>
            )}

            {order.paymentStatus !== "paid" && order.status !== "cancelled" && (
              <form onSubmit={handleProofSubmit} className="p-4 rounded-2xl bg-white border border-neutral-200 space-y-3">
                <div className="text-xs font-bold text-neutral-900">Upload Bank Transfer Receipt</div>
                {proofFeedback && (
                  <div className={`p-3 rounded-xl text-xs ${proofFeedback.type === "success" ? "bg-emerald-50 text-emerald-800 border border-emerald-200" : "bg-rose-50 text-rose-800 border border-rose-200"}`}>
                    {proofFeedback.message}
                  </div>
                )}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-[11px] font-semibold text-neutral-600 mb-1">
                      Transfer Reference / Transaction ID *
                    </label>
                    <input
                      type="text"
                      value={transferReference}
                      onChange={(e) => setTransferReference(e.target.value)}
                      placeholder="e.g. TRX-2026-9910"
                      className="w-full px-3 py-2 border border-neutral-200 rounded-xl text-xs"
                      required
                    />
                  </div>
                  <div>
                    <label className="block text-[11px] font-semibold text-neutral-600 mb-1">
                      Receipt File (JPG, PNG, WEBP, PDF up to 5MB) *
                    </label>
                    <input
                      type="file"
                      accept=".jpg,.jpeg,.png,.webp,.pdf"
                      onChange={(e) => setProofFile(e.target.files?.[0] || null)}
                      className="w-full px-3 py-1.5 border border-neutral-200 rounded-xl text-xs"
                      required
                    />
                  </div>
                </div>
                <div>
                  <label className="block text-[11px] font-semibold text-neutral-600 mb-1">
                    Notes (Optional)
                  </label>
                  <input
                    type="text"
                    value={transferNotes}
                    onChange={(e) => setTransferNotes(e.target.value)}
                    placeholder="Sender bank name or additional details..."
                    className="w-full px-3 py-2 border border-neutral-200 rounded-xl text-xs"
                  />
                </div>
                <button
                  type="submit"
                  disabled={isUploadingProof}
                  className="px-5 py-2.5 bg-neutral-900 hover:bg-neutral-800 disabled:opacity-50 text-white text-xs font-bold rounded-full transition-colors cursor-pointer"
                >
                  {isUploadingProof ? "Submitting Proof..." : "Submit Transfer Proof"}
                </button>
              </form>
            )}
          </div>
        )}
      </div>

      {/* Review Submission Modal for Delivered Order Item */}
      {reviewTarget && (
        <ReviewModal
          isOpen={!!reviewTarget}
          onClose={() => setReviewTarget(null)}
          product={reviewTarget.product}
          hasPurchased={true}
          orderId={reviewTarget.orderId}
          onSuccess={() => {
            loadOrder();
          }}
        />
      )}

      {/* Cancel Order Confirmation Modal */}
      <Modal
        isOpen={isCancelModalOpen}
        onClose={() => {
          if (!isCancelling) {
            setIsCancelModalOpen(false);
          }
        }}
        maxWidth="md"
        title={`Cancel Order #${order.orderNumber}`}
        description="Confirm cancellation before submitting to the server."
      >
        <form onSubmit={handleCancelOrder} className="space-y-4 pt-2">
          <p className="text-xs text-neutral-600 leading-relaxed">
            Are you sure you want to cancel this order? Any reserved inventory will be released.
            {order.paymentStatus === "paid" &&
              " Because payment was already captured, any refund will be tracked separately from the order cancellation status."}
          </p>

          <div>
            <label
              htmlFor="cancel-order-reason"
              className="block text-xs font-semibold text-neutral-800 mb-1.5"
            >
              Cancellation Reason *
            </label>
            <textarea
              id="cancel-order-reason"
              rows={3}
              maxLength={500}
              required
              value={cancelReason}
              onChange={(e) => {
                setCancelReason(e.target.value);
                if (cancelError) setCancelError(null);
              }}
              placeholder="Tell us why you are cancelling this order..."
              className="w-full px-3 py-2 text-xs border border-neutral-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-neutral-900"
            />
          </div>

          {cancelError && (
            <div className="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 flex items-start gap-2">
              <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
              <span>{cancelError}</span>
            </div>
          )}

          <div className="pt-3 flex justify-end gap-2 border-t border-neutral-100">
            <button
              type="button"
              disabled={isCancelling}
              onClick={() => setIsCancelModalOpen(false)}
              className="px-4 py-2 border border-neutral-200 rounded-full text-xs font-semibold text-neutral-600 hover:bg-neutral-50 cursor-pointer"
            >
              Keep Order
            </button>
            <Button
              type="submit"
              isLoading={isCancelling}
              disabled={isCancelling}
              className="px-5 rounded-full font-bold text-xs bg-rose-600 hover:bg-rose-700 text-white"
            >
              Confirm Cancellation
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
