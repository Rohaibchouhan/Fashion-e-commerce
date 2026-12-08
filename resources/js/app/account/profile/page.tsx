"use client";

import React, { useState } from "react";
import { useRouter } from "next/navigation";
import { useAuthStore } from "@/stores/auth-store";
import { AuthService } from "@/services/auth.service";
import { ApiError } from "@/services/api-client";
import type { User as AuthUser } from "@/types/auth";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { toast } from "@/components/ui/toast";
import { User, AlertCircle } from "lucide-react";

function ProfileForm({
  user,
  onUpdated,
  onEmailVerificationRequired,
}: {
  user: AuthUser;
  onUpdated: (updated: Partial<AuthUser>) => void;
  onEmailVerificationRequired: (newEmail: string) => void;
}) {
  const [name, setName] = useState(user.name ?? "");
  const [email, setEmail] = useState(user.email ?? "");
  const [phone, setPhone] = useState(user.phone ?? "");
  const [isSaving, setIsSaving] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const clearFieldError = (field: string) => {
    if (fieldErrors[field]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[field];
        return next;
      });
    }
  };

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    setFieldErrors({});

    const trimmedName = name.trim();
    const trimmedEmail = email.trim();
    const trimmedPhone = phone.trim();

    const newErrors: Record<string, string> = {};
    if (!trimmedName) newErrors.name = "Full name cannot be empty.";
    if (!trimmedEmail) newErrors.email = "Email address cannot be empty.";

    if (Object.keys(newErrors).length > 0) {
      setFieldErrors(newErrors);
      toast.error("Validation Required", "Please check your required profile fields.");
      return;
    }

    setIsSaving(true);
    try {
      const updatedUser = await AuthService.updateProfile({
        name: trimmedName,
        email: trimmedEmail,
        phone: trimmedPhone || null,
      });
      if (updatedUser.status === "pending_activation") {
        onEmailVerificationRequired(updatedUser.email);
        return;
      }
      onUpdated(updatedUser);
      toast.success("Profile Updated", "Your contact preferences were saved.");
    } catch (err: unknown) {
      if (err instanceof ApiError && err.errors) {
        const mappedErrors: Record<string, string> = {};
        Object.entries(err.errors).forEach(([field, messages]) => {
          if (Array.isArray(messages) && messages.length > 0) {
            mappedErrors[field] = messages[0];
          }
        });
        setFieldErrors(mappedErrors);
      }
      const message =
        err instanceof Error ? err.message : "Could not save profile changes.";
      toast.error("Update Failed", message);
    } finally {
      setIsSaving(false);
    }
  };

  return (
    <form onSubmit={handleSave} className="space-y-5 pt-6 max-w-xl">
      <Input
        label="Full Name *"
        value={name}
        onChange={(e) => {
          setName(e.target.value);
          clearFieldError("name");
        }}
        error={fieldErrors.name}
        placeholder="Enter your full name"
        required
      />

      <Input
        label="Primary Email Address *"
        type="email"
        value={email}
        onChange={(e) => {
          setEmail(e.target.value);
          clearFieldError("email");
        }}
        error={fieldErrors.email}
        placeholder="Enter your email address"
        required
      />

      <Input
        label="Phone Number"
        type="tel"
        value={phone}
        onChange={(e) => {
          setPhone(e.target.value);
          clearFieldError("phone");
        }}
        error={fieldErrors.phone}
        placeholder="Not provided"
      />

      <div className="pt-2">
        <Button
          type="submit"
          isLoading={isSaving}
          disabled={isSaving}
          className="px-8 h-11 rounded-full font-bold text-xs"
        >
          Save Profile Changes
        </Button>
      </div>
    </form>
  );
}

export default function AccountProfilePage() {
  const router = useRouter();
  const {
    user,
    isAuthenticated,
    isHydratingProfile,
    profileError,
    refreshUser,
    updateUser,
    logout,
  } = useAuthStore();

  const handleEmailVerificationRequired = async (newEmail: string) => {
    if (typeof window !== "undefined") {
      try {
        window.sessionStorage.setItem("wearday_pending_activation_email", newEmail);
      } catch {
        // Ignore storage errors in restricted environments.
      }
    }
    await logout();
    toast.info(
      "Verification Required",
      "Your email changed. Please verify your new email address to continue."
    );
    router.replace(`/auth/activation?email=${encodeURIComponent(newEmail)}`);
  };

  if (isHydratingProfile && !user) {
    return (
      <div className="bg-white rounded-3xl border border-neutral-200 p-8 text-center">
        <p className="text-xs text-neutral-400">Loading your profile details...</p>
      </div>
    );
  }

  if (!isAuthenticated || (!user && !profileError)) {
    return (
      <div className="bg-white rounded-3xl border border-neutral-200 p-8 text-center space-y-2">
        <h2 className="text-base font-bold text-neutral-900">Sign in required</h2>
        <p className="text-xs text-neutral-500">
          Please sign in to view and manage your personal profile information.
        </p>
      </div>
    );
  }

  const initials = user?.name?.trim()
    ? user.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((n) => n[0]?.toUpperCase() ?? "")
        .join("")
    : "";

  const formKey = user
    ? `${user.id}:${user.name}:${user.email}:${user.phone ?? ""}`
    : "empty";

  return (
    <div className="space-y-6">
      {profileError && (
        <div className="bg-rose-50 border border-rose-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2.5 text-xs text-rose-800">
            <AlertCircle className="w-4 h-4 shrink-0" />
            <span>{profileError}</span>
          </div>
          <Button
            type="button"
            variant="outline"
            onClick={() => void refreshUser()}
            disabled={isHydratingProfile}
            className="h-8 px-4 rounded-full text-xs font-semibold"
          >
            {isHydratingProfile ? "Retrying..." : "Retry"}
          </Button>
        </div>
      )}

      <div className="bg-white rounded-3xl border border-neutral-200 p-6 sm:p-8 shadow-xs">
        <h1 className="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">
          Personal Information
        </h1>
        <p className="text-xs text-neutral-500 mt-1">
          Update your public profile and verified contact details.
        </p>

        {/* Profile Avatar Banner */}
        <div className="flex items-center gap-4 py-6 border-b border-neutral-100">
          <div className="relative w-16 h-16 rounded-full overflow-hidden bg-neutral-900 text-white font-black text-lg flex items-center justify-center shrink-0">
            {initials || <User className="w-6 h-6" />}
          </div>
          <div>
            <h3 className="text-sm font-bold text-neutral-900">
              {user?.name || "Account Member"}
            </h3>
            <p className="text-xs text-neutral-500">
              Role:{" "}
              <span className="font-semibold text-neutral-800">
                {user?.role || "Customer"}
              </span>
            </p>
          </div>
        </div>

        {user && (
          <ProfileForm
            key={formKey}
            user={user}
            onUpdated={updateUser}
            onEmailVerificationRequired={handleEmailVerificationRequired}
          />
        )}
      </div>
    </div>
  );
}
