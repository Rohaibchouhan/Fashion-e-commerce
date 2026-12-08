"use client";

import React, { useState } from "react";
import { useAuthStore } from "@/stores/auth-store";
import { Input } from "@/components/ui/input";
import { Button } from "@/components/ui/button";
import { Modal } from "@/components/ui/modal";
import { toast } from "@/components/ui/toast";
import { AuthService } from "@/services/auth.service";
import { ApiError } from "@/services/api-client";
import { MapPin, Plus, Trash2, CheckCircle2, Pencil } from "lucide-react";
import { Address } from "@/types/auth";

const EMPTY_ADDRESS_FORM = {
  firstName: "",
  lastName: "",
  street: "",
  apartment: "",
  city: "",
  state: "",
  zipCode: "",
  country: "United States",
  phone: "",
  isDefaultShipping: false,
  isDefaultBilling: false,
};

export default function AccountAddressesPage() {
  const {
    user,
    isHydratingProfile,
    addAddress,
    updateAddress,
    removeAddress,
    setDefaultAddress,
    refreshUser,
  } = useAuthStore();
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [editingAddressId, setEditingAddressId] = useState<string | null>(null);
  const [isSaving, setIsSaving] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [form, setForm] = useState(EMPTY_ADDRESS_FORM);

  const clearFieldError = (field: string) => {
    if (fieldErrors[field]) {
      setFieldErrors((prev) => {
        const next = { ...prev };
        delete next[field];
        return next;
      });
    }
  };

  const openAddModal = () => {
    setEditingAddressId(null);
    setFieldErrors({});
    setForm({
      ...EMPTY_ADDRESS_FORM,
      isDefaultShipping: (user?.addresses?.length ?? 0) === 0,
    });
    setIsModalOpen(true);
  };

  const openEditModal = (addr: Address) => {
    setEditingAddressId(addr.id);
    setFieldErrors({});
    setForm({
      firstName: addr.firstName ?? "",
      lastName: addr.lastName ?? "",
      street: addr.street ?? "",
      apartment: addr.apartment ?? "",
      city: addr.city ?? "",
      state: addr.state ?? "",
      zipCode: addr.zipCode ?? "",
      country: addr.country ?? "United States",
      phone: addr.phone ?? "",
      isDefaultShipping: Boolean(addr.isDefaultShipping),
      isDefaultBilling: Boolean(addr.isDefaultBilling),
    });
    setIsModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSaving) return;
    setFieldErrors({});

    const newErrors: Record<string, string> = {};
    if (!form.firstName.trim()) newErrors.first_name = "First name is required.";
    if (!form.lastName.trim()) newErrors.last_name = "Last name is required.";
    if (!form.street.trim()) newErrors.street = "Street address is required.";
    if (!form.city.trim()) newErrors.city = "City is required.";
    if (!form.state.trim()) newErrors.state = "State is required.";
    if (!form.zipCode.trim()) newErrors.zip_code = "Postal code is required.";
    if (!form.country.trim()) newErrors.country = "Country is required.";

    if (Object.keys(newErrors).length > 0) {
      setFieldErrors(newErrors);
      toast.error("Required Fields", "Please complete all required fields.");
      return;
    }

    setIsSaving(true);
    try {
      if (editingAddressId) {
        const updated = await AuthService.updateAddress(editingAddressId, form);
        updateAddress(editingAddressId, updated);
        toast.success("Address Updated", "Your saved address changes were persisted.");
      } else {
        const saved = await AuthService.addAddress(form);
        addAddress(saved);
        toast.success("Address Saved", "New shipping destination added.");
      }
      setIsModalOpen(false);
      setEditingAddressId(null);
      setForm(EMPTY_ADDRESS_FORM);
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
        err instanceof Error ? err.message : "Could not save address to server.";
      toast.error("Failed to Save", message);
    } finally {
      setIsSaving(false);
    }
  };

  const addresses = user?.addresses || [];

  if (isHydratingProfile && !user) {
    return (
      <div className="bg-white rounded-3xl border border-neutral-200 p-8 text-center">
        <p className="text-xs text-neutral-400">Loading your saved addresses...</p>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="bg-white rounded-3xl border border-neutral-200 p-6 sm:p-8 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-xl sm:text-2xl font-black text-neutral-900 tracking-tight">
            Shipping & Billing Addresses
          </h1>
          <p className="text-xs text-neutral-500 mt-1">
            Manage your saved delivery destinations for effortless one-click checkout.
          </p>
        </div>

        <button
          onClick={openAddModal}
          className="px-5 py-2.5 bg-neutral-900 hover:bg-neutral-800 text-white rounded-full text-xs font-bold transition-colors flex items-center gap-1.5 shadow-xs self-start sm:self-auto cursor-pointer"
        >
          <Plus className="w-3.5 h-3.5" /> Add New Address
        </button>
      </div>

      {addresses.length === 0 ? (
        <div className="bg-white rounded-3xl border border-neutral-200 p-10 text-center space-y-3">
          <MapPin className="w-8 h-8 text-neutral-300 mx-auto" />
          <h2 className="text-sm font-bold text-neutral-900">No Saved Addresses</h2>
          <p className="text-xs text-neutral-500 max-w-sm mx-auto">
            Add a delivery address to speed up future checkouts.
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {addresses.map((addr) => (
            <div
              key={addr.id}
              className={`bg-white rounded-3xl border p-6 shadow-xs flex flex-col justify-between transition-all ${
                addr.isDefaultShipping
                  ? "border-neutral-900 ring-2 ring-neutral-900/10"
                  : "border-neutral-200"
              }`}
            >
              <div className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-xs font-bold text-neutral-900">
                    {addr.firstName} {addr.lastName}
                  </span>
                  <div className="flex items-center gap-1.5">
                    {addr.isDefaultShipping && (
                      <span className="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-neutral-900 text-white rounded-full">
                        Default Destination
                      </span>
                    )}
                    {addr.isDefaultBilling && (
                      <span className="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-neutral-100 text-neutral-700 rounded-full">
                        Default Billing
                      </span>
                    )}
                  </div>
                </div>

                <div className="text-xs text-neutral-600 space-y-1">
                  <p>
                    {addr.street} {addr.apartment}
                  </p>
                  <p>
                    {addr.city}, {addr.state} {addr.zipCode}
                  </p>
                  <p>{addr.country}</p>
                  {addr.phone && <p className="text-neutral-500 pt-1">Phone: {addr.phone}</p>}
                </div>
              </div>

              <div className="pt-6 mt-4 border-t border-neutral-100 flex items-center justify-between text-xs">
                {!addr.isDefaultShipping ? (
                  <button
                    onClick={async () => {
                      try {
                        const updated = await AuthService.updateAddress(addr.id, {
                          isDefaultShipping: true,
                        });
                        updateAddress(addr.id, updated);
                        setDefaultAddress(addr.id);
                        toast.success("Default Updated", "Primary shipping address set.");
                      } catch (err: unknown) {
                        const msg =
                          err instanceof Error ? err.message : "Could not set default.";
                        toast.error("Error", msg);
                      }
                    }}
                    className="font-semibold text-neutral-900 hover:underline cursor-pointer"
                  >
                    Set as Default
                  </button>
                ) : (
                  <span className="text-emerald-700 font-semibold flex items-center gap-1 text-[11px]">
                    <CheckCircle2 className="w-3.5 h-3.5" /> Primary Address
                  </span>
                )}

                <div className="flex items-center gap-1">
                  <button
                    type="button"
                    onClick={() => openEditModal(addr)}
                    className="text-neutral-500 hover:text-neutral-900 transition-colors p-1.5 rounded-lg hover:bg-neutral-100 cursor-pointer"
                    aria-label="Edit address"
                  >
                    <Pencil className="w-4 h-4" />
                  </button>
                  <button
                    type="button"
                    onClick={async () => {
                      try {
                        await AuthService.deleteAddress(addr.id);
                        removeAddress(addr.id);
                        void refreshUser();
                        toast.info("Address Removed", "Address removed from your profile.");
                      } catch (err: unknown) {
                        const msg =
                          err instanceof Error ? err.message : "Could not delete address.";
                        toast.error("Error", msg);
                      }
                    }}
                    className="text-neutral-400 hover:text-rose-600 transition-colors p-1.5 rounded-lg hover:bg-rose-50 cursor-pointer"
                    aria-label="Delete address"
                  >
                    <Trash2 className="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Add / Edit Address Modal */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => {
          if (!isSaving) {
            setIsModalOpen(false);
          }
        }}
        maxWidth="lg"
        title={editingAddressId ? "Edit Shipping Address" : "Add New Shipping Address"}
        description={
          editingAddressId
            ? "Update your saved delivery destination."
            : "Provide your delivery coordinates."
        }
      >
        <form onSubmit={handleSubmit} className="space-y-4 pt-2">
          <div className="grid grid-cols-2 gap-3">
            <Input
              label="First Name *"
              value={form.firstName}
              onChange={(e) => {
                setForm({ ...form, firstName: e.target.value });
                clearFieldError("first_name");
              }}
              error={fieldErrors.first_name}
              required
            />
            <Input
              label="Last Name *"
              value={form.lastName}
              onChange={(e) => {
                setForm({ ...form, lastName: e.target.value });
                clearFieldError("last_name");
              }}
              error={fieldErrors.last_name}
              required
            />
          </div>

          <Input
            label="Street Address *"
            placeholder="Street address"
            value={form.street}
            onChange={(e) => {
              setForm({ ...form, street: e.target.value });
              clearFieldError("street");
            }}
            error={fieldErrors.street}
            required
          />

          <div className="grid grid-cols-3 gap-3">
            <Input
              label="Apt / Suite"
              placeholder="Optional"
              value={form.apartment}
              onChange={(e) => {
                setForm({ ...form, apartment: e.target.value });
                clearFieldError("apartment");
              }}
              error={fieldErrors.apartment}
            />
            <Input
              label="City *"
              value={form.city}
              onChange={(e) => {
                setForm({ ...form, city: e.target.value });
                clearFieldError("city");
              }}
              error={fieldErrors.city}
              required
            />
            <Input
              label="State *"
              value={form.state}
              onChange={(e) => {
                setForm({ ...form, state: e.target.value });
                clearFieldError("state");
              }}
              error={fieldErrors.state}
              required
            />
          </div>

          <div className="grid grid-cols-3 gap-3">
            <Input
              label="Postal Code *"
              value={form.zipCode}
              onChange={(e) => {
                setForm({ ...form, zipCode: e.target.value });
                clearFieldError("zip_code");
              }}
              error={fieldErrors.zip_code}
              required
            />
            <Input
              label="Country *"
              value={form.country}
              onChange={(e) => {
                setForm({ ...form, country: e.target.value });
                clearFieldError("country");
              }}
              error={fieldErrors.country}
              required
            />
            <Input
              label="Phone Number"
              value={form.phone}
              onChange={(e) => {
                setForm({ ...form, phone: e.target.value });
                clearFieldError("phone");
              }}
              error={fieldErrors.phone}
              placeholder="Optional"
            />
          </div>

          <div className="pt-2 space-y-2">
            <label className="flex items-center gap-2 cursor-pointer text-xs font-semibold text-neutral-800">
              <input
                type="checkbox"
                checked={form.isDefaultShipping}
                onChange={(e) => setForm({ ...form, isDefaultShipping: e.target.checked })}
                className="rounded accent-neutral-900"
              />
              <span>Set as default delivery address</span>
            </label>
            <label className="flex items-center gap-2 cursor-pointer text-xs font-semibold text-neutral-800">
              <input
                type="checkbox"
                checked={form.isDefaultBilling}
                onChange={(e) => setForm({ ...form, isDefaultBilling: e.target.checked })}
                className="rounded accent-neutral-900"
              />
              <span>Set as default billing address</span>
            </label>
          </div>

          <div className="pt-4 flex justify-end gap-2 border-t border-neutral-100">
            <button
              type="button"
              onClick={() => setIsModalOpen(false)}
              disabled={isSaving}
              className="px-4 py-2 border border-neutral-200 rounded-full text-xs font-semibold text-neutral-600 hover:bg-neutral-50 cursor-pointer"
            >
              Cancel
            </button>
            <Button
              type="submit"
              isLoading={isSaving}
              disabled={isSaving}
              className="px-6 rounded-full font-bold text-xs"
            >
              {editingAddressId ? "Save Changes" : "Save Address"}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  );
}
