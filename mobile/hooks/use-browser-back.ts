import { useCallback, useEffect, useRef } from "react";
import { Platform } from "react-native";
import { NavigationContainerRefWithCurrent, ParamListBase, StackActions } from "@react-navigation/native";

type NavigationRef = NavigationContainerRefWithCurrent<ParamListBase>;

function openScreens(navigationRef: NavigationRef): number {
  return navigationRef.isReady() ? navigationRef.getRootState()?.routes.length ?? 1 : 1;
}

/**
 * Web only: the browser's Back button goes back one screen instead of leaving the app, which would sign the guardian
 * out. The browser's history gets one entry per open screen, and each entry remembers how many screens were open.
 * Returns the function to call whenever the open screens change.
 */
export function useBrowserBack(navigationRef: NavigationRef): () => void {
  const entryDepth = useRef(1);
  const isMoving = useRef(false);

  const matchHistory = useCallback(() => {
    if (Platform.OS !== "web" || isMoving.current) {
      return;
    }

    const depth = openScreens(navigationRef);

    if (depth < entryDepth.current) {
      isMoving.current = true;
      window.history.go(depth - entryDepth.current);
      return;
    }

    while (entryDepth.current < depth) {
      entryDepth.current += 1;
      window.history.pushState({ depth: entryDepth.current }, "");
    }
  }, [navigationRef]);

  useEffect(() => {
    if (Platform.OS !== "web") {
      return undefined;
    }

    const handlePopState = (event: PopStateEvent) => {
      const pressedByUser = !isMoving.current;
      isMoving.current = false;
      entryDepth.current = typeof event.state?.depth === "number" ? event.state.depth : 1;

      const screensToClose = openScreens(navigationRef) - entryDepth.current;

      if (pressedByUser && screensToClose > 0) {
        navigationRef.dispatch(StackActions.pop(screensToClose));
      } else {
        matchHistory();
      }
    };

    window.history.replaceState({ depth: 1 }, "");
    window.addEventListener("popstate", handlePopState);

    return () => window.removeEventListener("popstate", handlePopState);
  }, [matchHistory, navigationRef]);

  return matchHistory;
}
