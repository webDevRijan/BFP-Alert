import { nextTick, onBeforeUnmount, onMounted, ref } from "vue";

export function useSidebarScrollPosition(scope, user) {
  const navigationRef = ref(null);
  const identity = user.value?.id || user.value?.email || "anonymous";
  const storageKey = `bfp-alert:sidebar-scroll:v1:${scope}:${identity}`;

  function saveScrollPosition() {
    const navigation = navigationRef.value;
    if (!navigation) return;

    try {
      window.sessionStorage.setItem(storageKey, String(navigation.scrollTop));
    } catch {
      // Scroll restoration is only a UI enhancement.
    }
  }

  async function restoreScrollPosition() {
    await nextTick();

    window.requestAnimationFrame(() => {
      const navigation = navigationRef.value;
      if (!navigation) return;

      try {
        const savedPosition = Number(
          window.sessionStorage.getItem(storageKey),
        );
        if (Number.isFinite(savedPosition) && savedPosition >= 0) {
          navigation.scrollTop = savedPosition;
        }
      } catch {
        // Scroll restoration is only a UI enhancement.
      }
    });
  }

  onMounted(restoreScrollPosition);
  onBeforeUnmount(saveScrollPosition);

  return {
    navigationRef,
    saveScrollPosition,
  };
}
