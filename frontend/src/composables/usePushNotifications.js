import { onBeforeUnmount, onMounted } from "vue";
import {
  listenForForegroundPush,
  synchronizePushRegistration,
} from "../services/notifications";
export function usePushNotifications() {
  let unsubscribe = null;
  onMounted(async () => {
    try {
      await synchronizePushRegistration();
    } catch {}
    try {
      unsubscribe = await listenForForegroundPush((payload) =>
        window.dispatchEvent(
          new CustomEvent("bfp-alert:foreground-notification", {
            detail: payload,
          }),
        ),
      );
    } catch {}
  });
  onBeforeUnmount(() => unsubscribe?.());
}
