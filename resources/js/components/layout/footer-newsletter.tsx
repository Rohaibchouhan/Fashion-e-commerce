"use client";

import React, { useState } from "react";
import { ArrowRight, Check, Loader2 } from "lucide-react";
import { NewsletterService } from "@/services/newsletter.service";

export function FooterNewsletter() {
  const [email, setEmail] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [statusMessage, setStatusMessage] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const handleSubscribe = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSubmitting || !email.trim()) return;

    setErrorMessage(null);
    setStatusMessage(null);

    try {
      setIsSubmitting(true);
      const res = await NewsletterService.subscribe(email.trim(), "footer_form");
      setStatusMessage(res.message);
      setEmail("");
    } catch (err: unknown) {
      const apiErr = err as { errors?: { email?: string[] }; message?: string };
      const msg =
        apiErr?.errors?.email?.[0] ||
        apiErr?.message ||
        "Unable to process subscription right now. Please try again.";
      setErrorMessage(msg);
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="pt-2">
      <h5 className="text-xs font-bold uppercase tracking-wider text-neutral-900 mb-2">
        Join the WearDay Community
      </h5>
      <p className="text-xs text-neutral-500 mb-3">
        Receive updates on seasonal capsules, styling guides, and new arrivals.
      </p>

      {statusMessage ? (
        <div className="p-3 rounded-2xl bg-emerald-50 text-emerald-800 border border-emerald-200 flex items-center gap-2 text-xs font-semibold">
          <Check className="w-4 h-4 text-emerald-600 shrink-0" />
          <span>{statusMessage}</span>
        </div>
      ) : (
        <form onSubmit={handleSubscribe} className="space-y-2 max-w-md">
          <div className="flex gap-2">
            <input
              type="email"
              required
              disabled={isSubmitting}
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="Enter your email address"
              className="flex-1 px-4 py-2.5 text-xs bg-white border border-neutral-300 rounded-full focus:outline-none focus:ring-2 focus:ring-neutral-900 disabled:opacity-60"
            />
            <button
              type="submit"
              disabled={isSubmitting}
              className="px-5 py-2.5 bg-neutral-900 text-white text-xs font-semibold rounded-full hover:bg-neutral-800 transition-colors flex items-center gap-1 shrink-0 cursor-pointer disabled:opacity-60"
            >
              {isSubmitting ? (
                <Loader2 className="w-3.5 h-3.5 animate-spin" />
              ) : (
                <>
                  <span>Subscribe</span>
                  <ArrowRight className="w-3.5 h-3.5" />
                </>
              )}
            </button>
          </div>
          {errorMessage && (
            <p className="text-[11px] text-rose-600 font-medium px-2">{errorMessage}</p>
          )}
        </form>
      )}
    </div>
  );
}
