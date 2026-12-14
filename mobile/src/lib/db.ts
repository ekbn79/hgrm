import * as Crypto from 'expo-crypto';
import * as SecureStore from './secure';
import * as SQLite from 'expo-sqlite';
import type { GrmCase, OutboxItem } from './types';

/**
 * Encrypted on-device store (FRQ030, FRQ037). The database is SQLCipher-encrypted with a random key
 * kept in the platform keystore (SecureStore). Holds cached cases, lookups and the offline outbox.
 */
let dbPromise: Promise<SQLite.SQLiteDatabase> | null = null;

async function encryptionKey(): Promise<string> {
  let key = await SecureStore.getItemAsync('hgrm.dbkey');
  if (!key) {
    const bytes = await Crypto.getRandomBytesAsync(32);
    key = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    await SecureStore.setItemAsync('hgrm.dbkey', key);
  }
  return key;
}

export function db(): Promise<SQLite.SQLiteDatabase> {
  if (!dbPromise) {
    dbPromise = (async () => {
      const conn = await SQLite.openDatabaseAsync('hgrm.db');
      await conn.execAsync(`PRAGMA key = "x'${await encryptionKey()}'";`);
      await conn.execAsync(`
        PRAGMA journal_mode = WAL;
        CREATE TABLE IF NOT EXISTS cases (reference TEXT PRIMARY KEY NOT NULL, json TEXT NOT NULL, status TEXT, updated_at TEXT);
        CREATE TABLE IF NOT EXISTS outbox (client_uuid TEXT PRIMARY KEY NOT NULL, op TEXT NOT NULL, data TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'pending', error TEXT, created_at TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS kv (key TEXT PRIMARY KEY NOT NULL, value TEXT NOT NULL);
      `);
      return conn;
    })();
  }
  return dbPromise;
}

export const kv = {
  async get<T>(key: string): Promise<T | null> {
    const row = await (await db()).getFirstAsync<{ value: string }>('SELECT value FROM kv WHERE key = ?', key);
    return row ? (JSON.parse(row.value) as T) : null;
  },
  async set(key: string, value: unknown) {
    await (await db()).runAsync('INSERT OR REPLACE INTO kv (key, value) VALUES (?, ?)', key, JSON.stringify(value));
  },
};

export const caseStore = {
  async upsertMany(cases: GrmCase[]) {
    const conn = await db();
    await conn.withTransactionAsync(async () => {
      for (const c of cases) {
        await conn.runAsync('INSERT OR REPLACE INTO cases (reference, json, status, updated_at) VALUES (?, ?, ?, ?)', c.reference, JSON.stringify(c), c.status, c.updated_at);
      }
    });
  },
  async all(): Promise<GrmCase[]> {
    const rows = await (await db()).getAllAsync<{ json: string }>('SELECT json FROM cases ORDER BY updated_at DESC');
    return rows.map((r) => JSON.parse(r.json));
  },
  async get(reference: string): Promise<GrmCase | null> {
    const row = await (await db()).getFirstAsync<{ json: string }>('SELECT json FROM cases WHERE reference = ?', reference);
    return row ? JSON.parse(row.json) : null;
  },
  async remove(reference: string) {
    await (await db()).runAsync('DELETE FROM cases WHERE reference = ?', reference);
  },
};

export const outbox = {
  async add(op: OutboxItem['op'], data: Record<string, unknown>): Promise<string> {
    const id = Crypto.randomUUID();
    await (await db()).runAsync('INSERT INTO outbox (client_uuid, op, data, status, created_at) VALUES (?, ?, ?, ?, ?)', id, op, JSON.stringify(data), 'pending', new Date().toISOString());
    return id;
  },
  async list(status?: OutboxItem['status']): Promise<OutboxItem[]> {
    const rows = await (await db()).getAllAsync<any>(status ? 'SELECT * FROM outbox WHERE status = ? ORDER BY created_at' : 'SELECT * FROM outbox ORDER BY created_at', ...(status ? [status] : []));
    return rows.map((r) => ({ ...r, data: JSON.parse(r.data) }));
  },
  async mark(id: string, status: OutboxItem['status'], error: string | null) {
    await (await db()).runAsync('UPDATE outbox SET status = ?, error = ? WHERE client_uuid = ?', status, error, id);
  },
  async update(id: string, data: Record<string, unknown>) {
    await (await db()).runAsync("UPDATE outbox SET data = ?, status = 'pending', error = NULL WHERE client_uuid = ?", JSON.stringify(data), id);
  },
  async remove(id: string) {
    await (await db()).runAsync('DELETE FROM outbox WHERE client_uuid = ?', id);
  },
};

/** Wipe everything on sign-out so another user of the device cannot read cached cases. */
export async function wipeLocalData() {
  const conn = await db();
  await conn.execAsync('DELETE FROM cases; DELETE FROM outbox; DELETE FROM kv;');
}
