import api from "./api";
export async function registerNotificationDevice(payload) {
  const { data } = await api.post("/notification-devices", payload);
  return data;
}
export async function revokeCurrentNotificationDevice(fcmToken) {
  const { data } = await api.delete("/notification-devices/current", {
    data: { fcm_token: fcmToken },
  });
  return data;
}
