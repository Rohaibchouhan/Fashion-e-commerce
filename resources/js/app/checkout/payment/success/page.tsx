"use client";

import React, { useEffect, useRef, useState, Suspense } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { CheckCircle2, Loader2, AlertCircle, ArrowRight } from "lucide-react";
import { CheckoutService } from "@/services/checkout.service";
import { useCartStore } from "@/stores/cart-store";

function PaymentSuccessContent() {
  const router = useRouter();
  const clearCart = useCartStore((s) => s.clearCart);
  const hasVerifiedRef = useRef(false);
  const searchParams = useSearchParams();
  const orderNumber = searchParams.get("order") || "";
  const provider = (searchParams.get("provider") || "stripe") as "stripe" | "paypal";
  const sessionId = searchParams.get("session_id") || undefined;
  const token = searchParams.get("token") || undefined;

  const [status, setStatus] = useState<"verifying" | "verified" | "error">(
    orderNumber ? "verifying" : "error"
  );
  const [message, setMessage] = useState(
    orderNumber ? "Verifying your payment with the provider..." : "Missing order reference."
  );
  const [orderId, setOrderId] = useState<string | null>(null);

  useEffect(() => {
    if (!orderNumber) {
      return;
    }

    let active = true;
    CheckoutService.verifyPaymentReturn({
      order_number: orderNumber,
      provider,
      session_id: sessionId,
      token,
    })
      .then((res) => {
        if (!active) return;
        if (!hasVerifiedRef.current) {
          hasVerifiedRef.current = true;
          void clearCart();
          if (typeof window !== "undefined") {
            sessionStorage.removeItem("wearday_checkout_guest_fields");
            sessionStorage.removeItem("wearday_checkout_idempotency_key");
          }
        }
        setStatus("verified");
        setOrderId(res.order.id);
        setMessage("Your payment has been verified and your order is confirmed.");
        setTimeout(() => {
          router.replace(`/order-confirmation/${res.order.id}`);
        }, 1200);
      })
      .catch((err: unknown) => {
        if (!active) return;
        const msg = err instanceof Error ? err.message : undefined;
        setStatus("error");
        setMessage(
          msg ||
            "We could not immediately verify your payment. If funds were authorized, your order will update automatically once the webhook arrives."
        );
      });

    return () => {
      active = false;
    };
  }, [orderNumber, provider, sessionId, token, router, clearCart]);

  return (
    <div className="max-w-xl mx-auto px-4 py-24 text-center space-y-5">
      {status === "verifying" && (
        <>
          <div className="w-16 h-16 rounded-full bg-neutral-100 text-neutral-800 flex items-center justify-center mx-auto">
            <Loader2 className="w-8 h-8 animate-spin" />
          </div>
          <h1 className="text-2xl font-black text-neutral-900">Verifying Payment...</h1>
          <p className="text-xs text-neutral-500">{message}</p>
        </>
      )}

      {status === "verified" && (
        <>
          <div className="w-16 h-16 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto border border-emerald-200">
            <CheckCircle2 className="w-8 h-8" />
          </div>
          <h1 className="text-2xl font-black text-neutral-900">Payment Verified!</h1>
          <p className="text-xs text-neutral-600">{message}</p>
          {orderId && (
            <Link
              href={`/order-confirmation/${orderId}`}
              className="inline-flex items-center gap-1.5 px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors"
            >
              <span>View Order Confirmation</span>
              <ArrowRight className="w-3.5 h-3.5" />
            </Link>
          )}
        </>
      )}

      {status === "error" && (
        <>
          <div className="w-16 h-16 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto border border-amber-200">
            <AlertCircle className="w-8 h-8" />
          </div>
          <h1 className="text-2xl font-black text-neutral-900">Verification Pending</h1>
          <p className="text-xs text-neutral-600 leading-relaxed">{message}</p>
          <div className="flex items-center justify-center gap-3 pt-2">
            <Link
              href="/account/orders"
              className="px-6 py-2.5 bg-neutral-900 text-white text-xs font-bold rounded-full hover:bg-neutral-800 transition-colors"
            >
              Check My Orders
            </Link>
            <Link
              href="/shop"
              className="px-5 py-2.5 bg-white border border-neutral-200 text-neutral-800 text-xs font-semibold rounded-full hover:bg-neutral-50 transition-colors"
            >
              Continue Shopping
            </Link>
          </div>
        </>
      )}
    </div>
  );
}

export default function PaymentSuccessPage() {
  return (
    <Suspense
      fallback={
        <div className="max-w-xl mx-auto px-4 py-24 text-center text-xs text-neutral-400">
          Loading payment verification...
        </div>
      }
    >
      <PaymentSuccessContent />
    </Suspense>
  );
}
