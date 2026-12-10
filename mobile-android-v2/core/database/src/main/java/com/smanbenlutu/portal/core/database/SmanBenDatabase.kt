package com.smanbenlutu.portal.core.database

import androidx.room.Dao
import androidx.room.Database
import androidx.room.Entity
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.PrimaryKey
import androidx.room.Query
import androidx.room.RoomDatabase
import kotlinx.coroutines.flow.Flow

@Entity(tableName = "cached_schedules")
data class ScheduleEntity(
    @PrimaryKey val id: Long,
    val hari: String,
    val jamMulai: String,
    val jamSelesai: String,
    val mapel: String,
    val kelas: String?,
    val guru: String?,
)

@Entity(tableName = "cached_mentees")
data class MenteeEntity(
    @PrimaryKey val id: Long,
    val studentKey: String,
    val nama: String,
    val nisn: String?,
    val kelas: String,
    val noWaOrtu: String?,
    val catatanCount: Int,
    val needsAttention: Boolean,
    val warningSummary: String,
)

@Entity(tableName = "cached_catatan")
data class CatatanEntity(
    @PrimaryKey(autoGenerate = true) val localId: Long = 0,
    val remoteId: Long? = null,
    val siswaId: Long,
    val tanggal: String,
    val tugasKe: Int,
    val topik: String,
    val permasalahan: String?,
    val solusiTindakan: String?,
    val pendingSync: Boolean = false,
)

@Dao
interface SmanBenDao {
    @Query("SELECT * FROM cached_schedules ORDER BY hari, jamMulai")
    fun observeSchedules(): Flow<List<ScheduleEntity>>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertSchedules(items: List<ScheduleEntity>)

    @Query("DELETE FROM cached_schedules")
    suspend fun clearSchedules()

    @Query("SELECT * FROM cached_mentees ORDER BY needsAttention DESC, nama ASC")
    fun observeMentees(): Flow<List<MenteeEntity>>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertMentees(items: List<MenteeEntity>)

    @Query("DELETE FROM cached_mentees")
    suspend fun clearMentees()

    @Query("SELECT * FROM cached_catatan WHERE siswaId = :siswaId ORDER BY tanggal DESC, localId DESC")
    fun observeCatatanForStudent(siswaId: Long): Flow<List<CatatanEntity>>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertCatatan(items: List<CatatanEntity>)

    @Query("DELETE FROM cached_catatan WHERE siswaId = :siswaId AND pendingSync = 0")
    suspend fun clearSyncedCatatanForStudent(siswaId: Long)

    @Query("DELETE FROM cached_catatan")
    suspend fun clearAllCatatan()

    @Query("SELECT * FROM cached_catatan WHERE pendingSync = 1")
    suspend fun getPendingSyncCatatan(): List<CatatanEntity>

    @Query("DELETE FROM cached_catatan WHERE localId = :localId")
    suspend fun deleteLocalCatatan(localId: Long)
}

@Database(
    entities = [ScheduleEntity::class, MenteeEntity::class, CatatanEntity::class],
    version = 1,
    exportSchema = false,
)
abstract class SmanBenDatabase : RoomDatabase() {
    abstract fun dao(): SmanBenDao
}
