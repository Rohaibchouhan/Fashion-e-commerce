import { apiClient } from "./api-client";

export interface ContactSubmitPayload {
  name: string;
  email: string;
  order_number?: string;
  topic: string;
  message: string;
}

export interface ContactSubmitResponse {
  id: number;
  ticket_number: string;
  status: string;
  created_at: string;
}

export class ContactService {
  static async submit(payload: ContactSubmitPayload): Promise<ContactSubmitResponse> {
    const res = await apiClient.post<ContactSubmitResponse>("/contact", payload);
    if (res.data) {
      return res.data;
    }
    throw new Error(res.message || "Failed to submit contact inquiry.");
  }
}
