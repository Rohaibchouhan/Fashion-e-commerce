"use client";

import React, { useState, useEffect, Suspense } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { toast } from "@/components/ui/toast";
import { useAuthStore } from "@/stores/auth-store";
import { useCartStore } from "@/stores/cart-store";
import { AuthService } from "@/services/auth.service";
import { CheckCircle2 } from "lucide-react";
import { APP_CONFIG } from "@/constants";

function ActivationForm() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const setAuth = useAuthStore((s) => s.setAuth);

  const initialEmail = searchParams.get("email") || "";
  const [email, setEmail] = useState(
    () => initialEmail || (typeof window !== "undefined" ? sessionStorage.getItem("wearday_pending_activation_email") || "" : "")
  );
  const [code, setCode] = useState("");
  const [isVerifying, setIsVerifying] = useState(false);
  const [isResending, setIsResending] = useState(false);
  const [cooldown, setCooldown] = useState(0);
  const [verified, setVerified] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  useEffect(() => {
    if (cooldown <= 0) return;
    const timer = setTimeout(() => setCooldown((c) => Math.max(0, c - 1)), 1000);
    return () => clearTimeout(timer);
  }, [cooldown]);

  const handleVerify = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isVerifying) return;
    setErrorMessage(null);

    if (!email.trim() || code.trim().length !== 6) {
      setErrorMessage("Please enter your email and the 6-digit verification code.");
      return;
    }

    try {
      setIsVerifying(true);
      const res = await AuthService.verifyActivationOtp(email.trim(), code.trim());
      setAuth(res.user, res.token);
      void useCartStore.getState().syncCart();
      if (typeof window !== "undefined") {
        sessionStorage.removeItem("wearday_pending_activation_email");
      }
      setVerified(true);
      toast.success("Account Activated!", "Your email has been verified. Welcome aboard!");
    } catch (err: unknown) {
      const apiErr = err as { errors?: { code?: string[]; email?: string[] }; message?: string };
      const msg =
        apiErr?.errors?.code?.[0] ||
        apiErr?.errors?.email?.[0] ||
        apiErr?.message ||
        "Invalid or expired verification code.";
      setErrorMessage(msg);
      toast.error("Verification Failed", msg);
    } finally {
      setIsVerifying(false);
    }
  };

  const handleResend = async () => {
    if (isResending || cooldown > 0) return;
    if (!email.trim()) {
      setErrorMessage("Please enter your email address to resend the code.");
      return;
    }

    setErrorMessage(null);
    try {
      setIsResending(true);
      const res = await AuthService.resendActivationOtp(email.trim());
      setCooldown(60);
      toast.info("Code Sent", res.message);
    } catch (err: unknown) {
      const apiErr = err as { errors?: { email?: string[] }; message?: string };
      const msg =
        apiErr?.errors?.email?.[0] ||
        apiErr?.message ||
        "Unable to resend verification code right now.";
      setErrorMessage(msg);
      toast.error("Resend Failed", msg);
    } finally {
      setIsResending(false);
    }
  };

  return (
    <div className="min-h-[75vh] flex items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
      <div className="w-full max-w-md space-y-8 bg-white p-8 sm:p-10 rounded-3xl border border-neutral-200 shadow-sm text-center">
        <div className="space-y-2">
          <Link href="/" className="text-2xl font-black text-neutral-900 tracking-tight">
            {APP_CONFIG.name}
          </Link>
          <h2 className="text-xl font-bold text-neutral-900">Email Verification</h2>
          <p className="text-xs text-neutral-500">
            Enter the 6-digit confirmation code sent to your email address.
          </p>
        </div>

        {verified ? (
          <div className="py-6 space-y-4">
            <div className="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
              <CheckCircle2 className="w-8 h-8" />
            </div>
            <h3 className="text-base font-bold text-neutral-900">Account Successfully Activated</h3>
            <p className="text-xs text-neutral-600 max-w-xs mx-auto">
              Your email is verified and you are now signed in.
            </p>
            <Button
              onClick={() => router.push("/account")}
              className="w-full h-12 rounded-full font-bold text-xs"
            >
              Go to Account Dashboard
            </Button>
          </div>
        ) : (
          <form onSubmit={handleVerify} className="space-y-4">
            <div className="text-left">
              <Input
                label="Email Address *"
                type="email"
                placeholder="you@example.com"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>

            <div className="space-y-1.5 text-left">
              <label className="block text-xs font-semibold uppercase tracking-wider text-neutral-700">
                Verification Code *
              </label>
              <input
                type="text"
                inputMode="numeric"
                maxLength={6}
                placeholder="000000"
                value={code}
                onChange={(e) => setCode(e.target.value.replace(/\D/g, "").slice(0, 6))}
                className="w-full h-14 text-center tracking-[0.5em] text-xl font-black text-neutral-900 bg-neutral-50 border border-neutral-300 rounded-2xl focus:outline-none focus:ring-2 focus:ring-neutral-900 font-mono"
                required
              />
            </div>

            {errorMessage && (
              <p className="text-xs text-rose-600 font-medium text-left">{errorMessage}</p>
            )}

            <Button type="submit" isLoading={isVerifying} disabled={isVerifying} className="w-full h-12 rounded-full font-bold text-xs">
              Verify & Activate Account
            </Button>

            <button
              type="button"
              onClick={handleResend}
              disabled={isResending || cooldown > 0}
              className="text-xs text-neutral-500 hover:text-neutral-900 underline block mx-auto pt-2 cursor-pointer disabled:opacity-50 disabled:no-underline"
            >
              {cooldown > 0
                ? `Resend available in ${cooldown}s`
                : isResending
                ? "Sending..."
                : "Didn't receive code? Resend"}
            </button>
          </form>
        )}
      </div>
    </div>
  );
}

export default function AccountActivationPage() {
  return (
    <Suspense fallback={<div className="min-h-[75vh] flex items-center justify-center text-xs text-neutral-400">Loading...</div>}>
      <ActivationForm />
    </Suspense>
  );
}
