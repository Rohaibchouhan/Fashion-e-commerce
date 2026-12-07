export type ReturnStatus =
  | "requested"
  | "under_review"
  | "approved"
  | "rejected"
  | "pickup_scheduled"
  | "in_transit"
  | "received"
  | "inspected"
  | "refund_processing"
  | "refunded"
  | "exchange_processing"
  | "completed";

export type ReturnReason =
  | "wrong_size"
  | "damaged_defective"
  | "not_as_described"
  | "quality_issue"
  | "changed_mind"
  | "received_wrong_item";

export interface ReturnImageAsset {
  id: string;
  url: string;
}

export interface ReturnItem {
  orderItemId: string;
  productId: string;
  name: string;
  color: string;
  size: string;
  image: string;
  price: number;
  quantity: number;
  reason: ReturnReason;
  comment?: string;
  images?: ReturnImageAsset[];
}

export interface ReturnTimelineEvent {
  status: ReturnStatus;
  label: string;
  date: string;
  completed: boolean;
  current?: boolean;
}

export interface ReturnRequest {
  id: string;
  rmaNumber: string;
  orderId: string;
  orderNumber: string;
  createdAt: string;
  status: ReturnStatus;
  items: ReturnItem[];
  resolution: "refund" | "exchange";
  exchangeDetails?: string;
  refundAmount: number;
  trackingNumber?: string;
  labelUrl?: string;
  timeline: ReturnTimelineEvent[];
}

