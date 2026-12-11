package com.smanbenlutu.portal.core.common

import kotlinx.coroutines.flow.MutableSharedFlow
import java.util.concurrent.ConcurrentHashMap

/**
 * Thread-safe in-memory TTL cache & cross-screen event bus for instant menu switching (<16ms)
 * and zero redundant API traffic when hundreds of users navigate rapidly.
 */
object PortalMemoryCache {
    private data class Entry(val value: Any, val savedAtMs: Long)

    private val store = ConcurrentHashMap<String, Entry>()

    /** Emitted whenever attendance is submitted so Dashboard immediately updates check-in status. */
    val attendanceUpdated = MutableSharedFlow<Long>(extraBufferCapacity = 4)

    @Suppress("UNCHECKED_CAST")
    fun <T> get(key: String, maxAgeMs: Long = 30_000L): T? {
        val entry = store[key] ?: return null
        if (System.currentTimeMillis() - entry.savedAtMs > maxAgeMs) {
            store.remove(key)
            return null
        }
        return entry.value as? T
    }

    fun put(key: String, value: Any) {
        store[key] = Entry(value, System.currentTimeMillis())
    }

    fun invalidate(prefix: String) {
        store.keys.filter { it.startsWith(prefix) }.forEach { store.remove(it) }
    }

    fun clearAll() {
        store.clear()
    }

    fun notifyAttendanceChanged() {
        invalidate("dashboard")
        invalidate("absensi")
        invalidate("monitoring")
        invalidate("activity")
        attendanceUpdated.tryEmit(System.currentTimeMillis())
    }
}
