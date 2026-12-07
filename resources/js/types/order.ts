import { Address } from "./auth";

export type OrderStatus =
  | "placed"
  | "confirmed"
  | "processing"
  | "packed"
  | "dispatched"
  | "in_transit"
  | "out_for_delivery"
  | "delivered"
  | "cancelled"
  | "payment_received_stock_unavailable";

export type PaymentStatus =
  | "pending"
  | "awaiting_verification"
  | "authorized"
  | "paid"
  | "failed"
  | "cancelled"
  | "partially_refunded"
  | "refunded";
export type FulfillmentStatus = "unfulfilled" | "partially_fulfilled" | "fulfilled";

export interface TimelineEvent {
  status: OrderStatus;
  label: string;
  description: string;
  timestamp: string;
  completed: boolean;
  current?: boolean;
  location?: string;
}

export interface OrderItemReview {
  id: string;
  rating: number;
  title: string;
  comment: string;
  isVerifiedPurchase: boolean;
  isApproved: boolean;
  status: "approved" | "pending" | "rejected" | "hidden";
  createdAt: string;
}

export interface OrderItem {
  id: string;
  productId: string;
  variantId?: string | null;
  slug: string;
  name: string;
  sku?: string;
  price: number;
  quantity: number;
  color: string;
  size: string;
  image: string;
  review?: OrderItemReview | null;
}

export interface Order {
  id: string;
  orderNumber: string;
  date: string;
  status: OrderStatus;
  canCancel?: boolean;
  cancelledAt?: string | null;
  cancellationReason?: string;
  paymentStatus: PaymentStatus;
  fulfillmentStatus: FulfillmentStatus;
  trackingNumber: string;
  carrier: string;
  trackingUrl?: string | null;
  estimatedDelivery: string;
  items: OrderItem[];
  subtotal: number;
  discount: number;
  shipping: number;
  tax: number;
  total: number;
  shippingAddress: Address;
  billingAddress: Address;
  paymentMethod: string;
  paymentLast4?: string;
  timeline: TimelineEvent[];
  notes?: string;
}

