import { Address } from "@/types/auth";
import { CartItem } from "@/types/cart";
import { Order } from "@/types/order";
import { apiClient } from "./api-client";
import { useAuthStore } from "@/stores/auth-store";

export interface CheckoutQuoteItem {
  productId: string;
  variantId: string | null;
  name: string;
  sku: string;
  slug: string;
  color?: string;
  size?: string;
  image?: string;
  unitPrice: number;
  quantity: number;
  subtotal: number;
  availableStock: number;
}

export interface CheckoutQuote {
  subtotal: number;
  discount: number;
  shipping: number;
  shippingMethodId: string;
  shippingMethodName: string;
  estimatedDays: number;
  tax: number;
  taxRate: number;
  total: number;
  couponCode?: string | null;
  items: CheckoutQuoteItem[];
}

export interface PreviewQuotePayload {
  items: CartItem[];
  shippingMethodId?: string;
  couponCode?: string;
  shippingAddress?: Partial<Address>;
}

export interface BankTransferDetails {
  bank_name: string;
  account_title: string;
  account_number_or_iban: string;
  instructions?: string;
}

export interface PaymentMethodOption {
  code: "stripe" | "paypal" | "cod" | "bank";
  name: string;
  description: string;
  environment: "test" | "live";
  is_test: boolean;
  requires_redirect: boolean;
  global_environment: "test" | "live";
  bank_details?: BankTransferDetails;
}

export interface CheckoutPaymentResult {
  id: number;
  provider: string;
  status: string;
  environment: "test" | "live";
  is_test: boolean;
  requires_redirect: boolean;
  checkout_url: string | null;
  provider_checkout_id?: string | null;
}

export interface CheckoutProcessResult {
  order: Order;
  payment?: CheckoutPaymentResult | null;
}

export interface CreateOrderPayload {
  items: CartItem[];
  shippingAddressId?: string | number;
  shippingAddress?: Address;
  billingSameAsShipping?: boolean;
  billingAddressId?: string | number;
  billingAddress?: Address;
  shippingMethodId: string;
  paymentMethod: {
    type: "stripe" | "paypal" | "cod" | "bank" | "card";
  };
  couponCode?: string;
  notes?: string;
  idempotencyKey?: string;
  autoRegister?: {
    email: string;
    name: string;
    phone?: string;
  };
}

export class CheckoutService {
  /**
   * Fetch enabled payment methods from Laravel backend (public metadata only).
   */
  static async getPaymentMethods(): Promise<{
    environment: "test" | "live";
    methods: PaymentMethodOption[];
  }> {
    const res = await apiClient.get<{
      environment: "test" | "live";
      methods: PaymentMethodOption[];
    }>("/payments/methods");
    if (res.data) {
      return res.data;
    }
    return { environment: "test", methods: [] };
  }

  static async getShippingMethods(
    country?: string,
    state?: string
  ): Promise<
    Array<{
      id: string;
      code: string;
      name: string;
      description: string;
      price: number;
      minOrderFree?: number | null;
      estimatedDays: string;
    }>
  > {
    const params: Record<string, string> = {};
    if (country && country.trim()) params.country = country.trim();
    if (state && state.trim()) params.state = state.trim();

    const res = await apiClient.get<
      Array<{
        id: string;
        code: string;
        name: string;
        description: string;
        price: number;
        minOrderFree?: number | null;
        estimatedDays: string;
      }>
    >("/shipping/methods", params);
    return Array.isArray(res.data) ? res.data : [];
  }

  /**
   * Server-side verification/capture when returning from Stripe or PayPal.
   */
  static async verifyPaymentReturn(payload: {
    order_number: string;
    provider: "stripe" | "paypal";
    session_id?: string;
    token?: string;
  }): Promise<{ order: Order; payment: CheckoutPaymentResult | null }> {
    const res = await apiClient.post<{ order: Order; payment: CheckoutPaymentResult | null }>(
      "/payments/verify-return",
      payload
    );
    if (res.data) {
      return res.data;
    }
    throw new Error("Payment verification failed.");
  }

  /**
   * Record customer cancellation from provider checkout.
   */
  static async cancelPayment(payload: {
    order_number: string;
    provider?: string;
  }): Promise<void> {
    await apiClient.post("/payments/cancel", payload);
  }

  /**
   * Fetch an authoritative live quote from the Laravel backend.
   */
  static async getQuote(payload: PreviewQuotePayload): Promise<CheckoutQuote> {
    const formattedPayload = {
      items: payload.items.map((item) => ({
        productId: item.productId,
        variantId: item.variantId || null,
        product_id: item.productId,
        variant_id: item.variantId || null,
        quantity: item.quantity,
        color: item.selectedColor,
        size: item.selectedSize,
      })),
      shippingMethodId: payload.shippingMethodId || "standard",
      shipping_method_id: payload.shippingMethodId || "standard",
      couponCode: payload.couponCode || null,
      coupon_code: payload.couponCode || null,
      shippingAddress: payload.shippingAddress
        ? {
            firstName: payload.shippingAddress.firstName,
            lastName: payload.shippingAddress.lastName,
            street: payload.shippingAddress.street,
            city: payload.shippingAddress.city,
            state: payload.shippingAddress.state,
            zipCode: payload.shippingAddress.zipCode,
            country: payload.shippingAddress.country || "United States",
          }
        : undefined,
    };

    const res = await apiClient.post<CheckoutQuote>("/checkout/preview", formattedPayload);
    if (res.data) {
      return res.data;
    }

    throw new Error("Failed to calculate checkout quote.");
  }

  /**
   * Submit the order to Laravel with authoritative validation and inventory reservation.
   */
  static async processOrder(payload: CreateOrderPayload): Promise<CheckoutProcessResult> {
    // Generate unique idempotency key if not provided
    const idempotencyKey =
      payload.idempotencyKey ||
      (typeof crypto !== "undefined" && crypto.randomUUID
        ? crypto.randomUUID()
        : `idemp-${Date.now()}-${Math.random().toString(36).slice(2, 9)}`);

    const formattedPayload: Record<string, unknown> = {
      idempotency_key: idempotencyKey,
      items: payload.items.map((item) => ({
        productId: item.productId,
        variantId: item.variantId || null,
        product_id: item.productId,
        variant_id: item.variantId || null,
        quantity: item.quantity,
        color: item.selectedColor,
        size: item.selectedSize,
      })),
      shipping_method_id: payload.shippingMethodId,
      shippingMethodId: payload.shippingMethodId,
      payment_method: payload.paymentMethod.type,
      paymentMethod: payload.paymentMethod,
      coupon_code: payload.couponCode || null,
      couponCode: payload.couponCode || null,
      notes: payload.notes || null,
    };

    // Shipping address handling: either saved ID or full payload
    if (payload.shippingAddressId) {
      formattedPayload.shipping_address_id = Number(payload.shippingAddressId);
    } else if (payload.shippingAddress) {
      formattedPayload.shippingAddress = {
        firstName: payload.shippingAddress.firstName,
        lastName: payload.shippingAddress.lastName,
        first_name: payload.shippingAddress.firstName,
        last_name: payload.shippingAddress.lastName,
        street: payload.shippingAddress.street,
        apartment: payload.shippingAddress.apartment || "",
        city: payload.shippingAddress.city,
        state: payload.shippingAddress.state,
        zipCode: payload.shippingAddress.zipCode,
        postal_code: payload.shippingAddress.zipCode,
        country: payload.shippingAddress.country || "United States",
        phone: payload.shippingAddress.phone || "",
        email: (payload.shippingAddress as { email?: string }).email || payload.autoRegister?.email || "",
      };
    }

    // Billing address handling
    formattedPayload.billing_same_as_shipping = payload.billingSameAsShipping ?? true;
    if (!formattedPayload.billing_same_as_shipping) {
      if (payload.billingAddressId) {
        formattedPayload.billing_address_id = Number(payload.billingAddressId);
      } else if (payload.billingAddress) {
        formattedPayload.billingAddress = {
          firstName: payload.billingAddress.firstName,
          lastName: payload.billingAddress.lastName,
          street: payload.billingAddress.street,
          apartment: payload.billingAddress.apartment || "",
          city: payload.billingAddress.city,
          state: payload.billingAddress.state,
          zipCode: payload.billingAddress.zipCode,
          country: payload.billingAddress.country || "United States",
          phone: payload.billingAddress.phone || "",
        };
      }
    }

    // Customer Auto-registration if unauthenticated
    if (payload.autoRegister) {
      formattedPayload.autoRegister = payload.autoRegister;
      formattedPayload.customer = {
        name: payload.autoRegister.name,
        email: payload.autoRegister.email,
        phone: payload.autoRegister.phone || "",
      };
    }

    try {
      const res = await apiClient.post<{
        order: Order;
        payment?: CheckoutPaymentResult | null;
        token?: string;
        confirmation_token?: string | null;
        user?: Parameters<ReturnType<typeof useAuthStore.getState>["setAuth"]>[0];
      }>(
        "/checkout/process",
        formattedPayload,
        {
          headers: {
            "X-Idempotency-Key": idempotencyKey,
            "Idempotency-Key": idempotencyKey,
          },
        }
      );

      // If server created a new customer account or refreshed auth, sync with auth store
      if (res.data?.token && res.data?.user) {
        useAuthStore.getState().setAuth(res.data.user, res.data.token);
      }

      // Store high-entropy guest confirmation token in sessionStorage only (never in URLs or logs)
      if (typeof window !== "undefined" && res.data?.confirmation_token && res.data?.order) {
        try {
          const raw = sessionStorage.getItem("wearday_order_confirm_tokens");
          const map = raw ? JSON.parse(raw) : {};
          if (res.data.order.id) map[String(res.data.order.id)] = res.data.confirmation_token;
          if (res.data.order.orderNumber) map[String(res.data.order.orderNumber)] = res.data.confirmation_token;
          sessionStorage.setItem("wearday_order_confirm_tokens", JSON.stringify(map));
        } catch {
          // ignore storage quota errors
        }
      }

      if (res.data?.order) {
        return {
          order: res.data.order,
          payment: res.data.payment ?? null,
        };
      }
    } catch (err: unknown) {
      const apiErr = err as { message?: string };
      console.warn("Backend checkout API error:", apiErr?.message || err);
      throw err;
    }

    throw new Error("Failed to process order.");
  }

  static async submitBankTransferProof(
    orderNumber: string,
    payload: {
      transferReference: string;
      proofFile: File;
      notes?: string;
    }
  ): Promise<{ message: string; payment_status: string }> {
    const formData = new FormData();
    formData.append("transfer_reference", payload.transferReference);
    formData.append("proof_file", payload.proofFile);
    if (payload.notes) {
      formData.append("notes", payload.notes);
    }

    const res = await apiClient.post<{ payment_status: string }>(
      `/orders/${encodeURIComponent(orderNumber)}/bank-transfer-proof`,
      formData
    );

    return {
      message: res.message || "Bank transfer proof submitted.",
      payment_status: res.data?.payment_status || "awaiting_verification",
    };
  }
}
