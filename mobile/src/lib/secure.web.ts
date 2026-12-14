// Browser/PWA: there is no keystore, so secrets are kept only for the browser session.
export const getItemAsync = async (k: string) => globalThis.sessionStorage?.getItem(k) ?? null;
export const setItemAsync = async (k: string, v: string) => globalThis.sessionStorage?.setItem(k, v);
export const deleteItemAsync = async (k: string) => globalThis.sessionStorage?.removeItem(k);
