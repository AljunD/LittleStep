import { useCallback, useRef, useState } from "react";
import { useFocusEffect, useNavigation } from "@react-navigation/native";
import {
  getGuardianApiErrorMessage,
  isSessionEndedError,
} from "../services/guardianApi";

export type ApiResource<T> = {
  data: T | null;
  loading: boolean;
  refreshing: boolean;
  error: string | null;
  retry: () => void;
  refresh: () => void;
};

type ResourceState<T> = Pick<ApiResource<T>, "data" | "loading" | "refreshing" | "error"> & {
  load: () => Promise<T>;
};

const SESSION_ENDED_MESSAGE = "You were signed out to keep your child's records safe.";

export function useSessionEndedRedirect(): (error: unknown) => boolean {
  const navigation = useNavigation<any>();

  return useCallback((error: unknown) => {
    if (!isSessionEndedError(error)) {
      return false;
    }

    navigation.reset({
      index: 0,
      routes: [{ name: "Login", params: { initialError: SESSION_ENDED_MESSAGE } }],
    });
    return true;
  }, [navigation]);
}

function notLoaded<T>(load: () => Promise<T>): ResourceState<T> {
  return { load, data: null, loading: true, refreshing: false, error: null };
}

export function useApiResource<T>(load: () => Promise<T>): ApiResource<T> {
  const redirectIfSessionEnded = useSessionEndedRedirect();
  const [state, setState] = useState<ResourceState<T>>(() => notLoaded(load));
  const latestRequest = useRef(0);

  const run = useCallback(async (status: Partial<ResourceState<T>> = {}) => {
    const request = ++latestRequest.current;
    // A slow answer to an earlier request must not replace a newer one.
    const isLatest = () => request === latestRequest.current;
    const update = (change: Partial<ResourceState<T>>) =>
      setState((current) => ({ ...(current.load === load ? current : notLoaded(load)), ...change }));

    update(status);

    try {
      const data = await load();
      if (isLatest()) {
        update({ data, loading: false, refreshing: false, error: null });
      }
    } catch (error) {
      if (isLatest() && !redirectIfSessionEnded(error)) {
        update({ loading: false, refreshing: false, error: getGuardianApiErrorMessage(error) });
      }
    }
  }, [load, redirectIfSessionEnded]);

  useFocusEffect(
    useCallback(() => {
      void run();

      return () => {
        latestRequest.current += 1;
      };
    }, [run]),
  );

  // Another child has another loader: what was loaded for the previous child must not show meanwhile.
  const { data, loading, refreshing, error } = state.load === load ? state : notLoaded(load);

  return {
    data,
    loading,
    refreshing,
    error,
    retry: () => void run({ loading: true, error: null }),
    refresh: () => void run({ refreshing: true }),
  };
}
