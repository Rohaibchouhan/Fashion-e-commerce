"use client";

import React, { useState } from "react";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Modal } from "@/components/ui/modal";
import { toast } from "@/components/ui/toast";
import { AuthService } from "@/services/auth.service";
import { ApiError } from "@/services/api-client";
import { useAuthStore } from "@/stores/auth-store";
import { formatDate } from "@/lib/utils";
import { Smartphone, Trash2, AlertCircle, Clock } from "lucide-react";

export default function AccountSecurityPage() {
  const { user, updateUser } = useAuthStore();

  const [currentPassword, setCurrentPassword] = useState("");
  const [newPassword, setNewPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [isUpdatingPassword, setIsUpdatingPassword] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});

  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
  const [deletePassword, setDeletePassword] = useState("");
  const [deleteConfirmText, setDeleteConfirmText] = useState("");
  const [isRequestingDeletion, setIsRequestingDeletion] = useState(false);
  const [deleteError, setDeleteError] = useState<string | null>(null);
  const [deletePasswordError, setDeletePasswordError] = useState<string | undefined>(undefined);

  const clearFieldError = (field: string) => {
    if (fieldErrors[field]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[field];
        return next;
      });
    }
  };

  const handlePasswordUpdate = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isUpdatingPassword) return;
    setFieldErrors({});

    const newErrors: Record<string, string> = {};
    if (!currentPassword) newErrors.current_password = "Your current password is required.";
    if (!newPassword) newErrors.new_password = "A new password is required.";
    else if (newPassword.length < 8) newErrors.new_password = "Password must be at least 8 characters.";
    else if (newPassword === currentPassword) newErrors.new_password = "New password must be different from current password.";

    if (newPassword !== confirmPassword) {
      newErrors.new_password_confirmation = "Passwords do not match.";
    }

    if (Object.keys(newErrors).length > 0) {
      setFieldErrors(newErrors);
      toast.error("Validation Required", "Please correct the indicated password fields.");
      return;
    }

    try {
      setIsUpdatingPassword(true);
      await AuthService.changePassword(currentPassword, newPassword, confirmPassword);
      setCurrentPassword("");
      setNewPassword("");
      setConfirmPassword("");
      toast.success("Security Updated", "Your account password has been changed successfully.");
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
        err instanceof Error
          ? err.message
          : "Failed to update password. Please check your credentials.";
      toast.error("Update Failed", message);
    } finally {
      setIsUpdatingPassword(false);
    }
  };

  const handleRequestDeletion = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isRequestingDeletion || user?.deletionRequestedAt) return;

    setDeleteError(null);
    setDeletePasswordError(undefined);

    if (!deletePassword) {
      setDeletePasswordError("Please enter your current password to verify your identity.");
      return;
    }

    if (deleteConfirmText.trim() !== "DELETE") {
      setDeleteError('Please type "DELETE" to confirm your account deletion request.');
      return;
    }

    setIsRequestingDeletion(true);
    try {
      const result = await AuthService.requestAccountDeletion(deletePassword);
      updateUser({
        deletionRequestedAt: result.deletionRequestedAt ?? new Date().toISOString(),
      });
      setIsDeleteModalOpen(false);
      setDeletePassword("");
      setDeleteConfirmText("");
      toast.success("Deletion Request Submitted", result.message);
    } catch (err: unknown) {
      if (err instanceof ApiError && err.errors) {
        const pwdErr = err.errors.current_password?.[0];
        const acctErr = err.errors.account?.[0];
        if (pwdErr) setDeletePasswordError(pwdErr);
        if (acctErr) setDeleteError(acctErr);
        else if (!pwdErr) setDeleteError(err.message);
      } else {
        setDeleteError(
          err instanceof Error
            ? err.message
            : "Unable to submit account deletion request."
        );
      }
      toast.error("Request Failed", err instanceof Error ? err.message : "Could not submit request.");
    } finally {
      setIsRequestingDeletion(false);
    }
  };

  const deletionPending = Boolean(user?.deletionRequestedAt);

  return (
    <div className="space-y-6">
      {/* Change Password Card */}
      <div className="bg-white rounded-3xl border border-neutral-200 p-6 sm:p-8 shadow-xs space-y-6">
        <div>
          <h1 className="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">
            Security & Login Settings
          </h1>
          <p className="text-xs text-neutral-500 mt-1">
            Manage your account password and review security availability.
          </p>
        </div>

        <form onSubmit={handlePasswordUpdate} className="space-y-4 max-w-xl">
          <Input
            label="Current Password *"
            type="password"
            value={currentPassword}
            onChange={(e) => {
              setCurrentPassword(e.target.value);
              clearFieldError("current_password");
            }}
            error={fieldErrors.current_password}
            required
          />

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <Input
              label="New Password *"
              type="password"
              placeholder="At least 8 chars"
              value={newPassword}
              onChange={(e) => {
                setNewPassword(e.target.value);
                clearFieldError("new_password");
              }}
              error={fieldErrors.new_password}
              required
            />
            <Input
              label="Confirm New Password *"
              type="password"
              placeholder="Re-enter password"
              value={confirmPassword}
              onChange={(e) => {
                setConfirmPassword(e.target.value);
                clearFieldError("new_password_confirmation");
              }}
              error={fieldErrors.new_password_confirmation}
              required
            />
          </div>

          <div className="pt-2">
            <Button
              type="submit"
              isLoading={isUpdatingPassword}
              disabled={isUpdatingPassword}
              className="px-6 h-11 rounded-full font-bold text-xs"
            >
              Update Password
            </Button>
          </div>
        </form>
      </div>

      {/* Two-Factor Authentication Availability Notice */}
      <div className="bg-white rounded-3xl border border-neutral-200 p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div className="flex items-start gap-4">
          <div className="p-3 rounded-2xl bg-neutral-100 text-neutral-800 shrink-0">
            <Smartphone className="w-5 h-5" />
          </div>
          <div>
            <h3 className="text-sm font-bold text-neutral-900">Two-Factor Authentication (2FA)</h3>
            <p className="text-xs text-neutral-500 mt-0.5">
              Two-factor authentication is not currently available for customer accounts.
            </p>
          </div>
        </div>

        <span className="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-600 shrink-0 self-start sm:self-center">
          Unavailable
        </span>
      </div>

      {/* Account Deletion Request Card */}
      <div className="bg-white rounded-3xl border border-rose-200/80 p-6 sm:p-8 shadow-xs space-y-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex items-start gap-4">
            <div className="p-3 rounded-2xl bg-rose-50 text-rose-700 shrink-0">
              <Trash2 className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-sm font-bold text-neutral-900">Account Deletion Request</h3>
              <p className="text-xs text-neutral-500 mt-0.5 max-w-xl">
                Submit a request for our team to review and close your account. Your account is not
                erased immediately; order, payment, and return records required for financial or
                legal compliance are preserved.
              </p>
            </div>
          </div>

          {deletionPending ? (
            <span className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shrink-0 self-start sm:self-center">
              <Clock className="w-3.5 h-3.5" />
              Request Pending
            </span>
          ) : (
            <button
              type="button"
              onClick={() => {
                setDeleteError(null);
                setDeletePasswordError(undefined);
                setDeletePassword("");
                setDeleteConfirmText("");
                setIsDeleteModalOpen(true);
              }}
              className="px-4 py-2 rounded-full border border-rose-300 text-rose-700 hover:bg-rose-50 text-xs font-bold transition-colors cursor-pointer shrink-0 self-start sm:self-center"
            >
              Request Account Deletion
            </button>
          )}
        </div>

        {deletionPending && user?.deletionRequestedAt && (
          <div className="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 text-xs text-amber-900">
            Your account deletion request was submitted on{" "}
            <strong>{formatDate(user.deletionRequestedAt)}</strong> and is pending administrative
            review.
          </div>
        )}
      </div>

      {/* Confirm Account Deletion Request Modal */}
      <Modal
        isOpen={isDeleteModalOpen}
        onClose={() => {
          if (!isRequestingDeletion) {
            setIsDeleteModalOpen(false);
          }
        }}
        maxWidth="md"
        title="Request Account Deletion"
        description="Verify your password to submit a deletion request for administrative review."
      >
        <form onSubmit={handleRequestDeletion} className="space-y-4 pt-2">
          <p className="text-xs text-neutral-600 leading-relaxed">
            This submits a deletion request for administrative review. Active orders or open
            return/refund requests must be resolved before a request can be submitted, and historical
            transaction records are retained as required.
          </p>

          <Input
            label="Current Password *"
            type="password"
            value={deletePassword}
            onChange={(e) => {
              setDeletePassword(e.target.value);
              if (deletePasswordError) setDeletePasswordError(undefined);
            }}
            error={deletePasswordError}
            required
          />

          <Input
            label='Type "DELETE" to Confirm *'
            value={deleteConfirmText}
            onChange={(e) => {
              setDeleteConfirmText(e.target.value);
              if (deleteError) setDeleteError(null);
            }}
            placeholder="DELETE"
            required
          />

          {deleteError && (
            <div className="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 flex items-start gap-2">
              <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
              <span>{deleteError}</span>
            </div>
          )}

          <div className="pt-3 flex justify-end gap-2 border-t border-neutral-100">
            <button
              type="button"
              disabled={isRequestingDeletion}
              onClick={() => setIsDeleteModalOpen(false)}
              className="px-4 py-2 border border-neutral-200 rounded-full text-xs font-semibold text-neutral-600 hover:bg-neutral-50 cursor-pointer"
            >
              Cancel
            </button>
            <Button
              type="submit"
              isLoading={isRequestingDeletion}
              disabled={isRequestingDeletion}
              className="px-5 rounded-full font-bold text-xs bg-rose-600 hover:bg-rose-700 text-white"
            >
              Submit Deletion Request
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
