"use client";

import React, { useEffect, Suspense } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { XCircle } from "lucide-react";
import { CheckoutService } from "@/services/checkout.service";

function PaymentCancelContent() {
  const searchParams = useSearchParams();
  const orderNumber = searchParams.get("order") || "";
  const provider = searchParams.get("provider") || undefined;

  useEffect(() => {
    if (typeof window !== "undefined") {
      // Rotate checkout idempotency key so returning to checkout can initiate a fresh attempt
      sessionStorage.removeItem("wearday_checkout_idempotency_key");
    }
    if (orderNumber) {
      CheckoutService.cancelPayment({ order_number: orderNumber, provider }).catch(() => {});
    }
  }, [orderNumber, provider]);

  return (
    <div className="max-w-xl mx-auto px-4 py-24 text-center space-y-5">
      <div className="w-16 h-16 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto border border-rose-200">
        <XCircle className="w-8 h-8" />
      </div>
      <h1 className="text-2xl font-black text-neutral-900">Payment Cancelled</h1>
      <p className="text-xs text-neutral-600 leading-relaxed">
        Your payment for order {orderNumber ? <strong>#{orderNumber}</strong> : ""} was cancelled before completion.
        No charges were made.
      </p>
      <div className="flex items-center justify-center gap-3 pt-2">
        <Link
          href="/checkout"
          className="px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors"
        >
          Return to Checkout
        </Link>
        <Link
          href="/account/orders"
          className="px-5 py-2.5 bg-white border border-neutral-200 text-neutral-800 text-xs font-semibold rounded-full hover:bg-neutral-50 transition-colors"
        >
          View Orders
        </Link>
      </div>
    </div>
  );
}

export default function PaymentCancelPage() {
  return (
    <Suspense
      fallback={
        <div className="max-w-xl mx-auto px-4 py-24 text-center text-xs text-neutral-400">
          Loading...
        </div>
      }
    >
      <PaymentCancelContent />
    </Suspense>
  );
}
