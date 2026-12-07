import { apiClient } from "./api-client";

export interface NewsletterSubscribeResponse {
  status: "subscribed" | "unsubscribed";
  already_subscribed?: boolean;
}

export class NewsletterService {
  static async subscribe(email: string, consentSource = "footer_form"): Promise<{ message: string; data: NewsletterSubscribeResponse }> {
    const res = await apiClient.post<NewsletterSubscribeResponse>("/newsletter/subscribe", {
      email,
      consent_source: consentSource,
    });
    return {
      message: res.message || "Thank you for subscribing!",
      data: res.data,
    };
  }

  static async unsubscribe(token: string): Promise<{ message: string }> {
    const res = await apiClient.post<null>("/newsletter/unsubscribe", {
      token,
    });
    return {
      message: res.message || "You have been unsubscribed from the WearDay newsletter.",
    };
  }
}
