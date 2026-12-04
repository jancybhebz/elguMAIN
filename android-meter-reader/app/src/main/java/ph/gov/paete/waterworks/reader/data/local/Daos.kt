package ph.gov.paete.waterworks.reader.data.local

import androidx.room.Dao
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import androidx.room.Transaction
import kotlinx.coroutines.flow.Flow

@Dao
interface CustomerDao {
    @Query(
        """
        SELECT * FROM customers
        WHERE (:barangayId IS NULL OR barangayId = :barangayId)
          AND (:areaId IS NULL OR areaId = :areaId)
          AND (:batchId IS NULL OR batchId = :batchId)
          AND (:query = '' OR accountNumber LIKE '%' || :query || '%'
               OR fullName LIKE '%' || :query || '%'
               OR IFNULL(meterNumber, '') LIKE '%' || :query || '%')
        ORDER BY barangayName ASC, areaName ASC, accountNumber ASC
        """
    )
    fun observeCustomers(
        barangayId: Long?,
        areaId: Long?,
        batchId: Long?,
        query: String
    ): Flow<List<CustomerEntity>>

    @Query("SELECT * FROM customers WHERE accountNumber = :accountNumber LIMIT 1")
    suspend fun getCustomer(accountNumber: String): CustomerEntity?

    @Query("SELECT COUNT(*) FROM customers")
    fun observeTotalCount(): Flow<Int>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun upsertAll(customers: List<CustomerEntity>)

    @Query("UPDATE customers SET previousReading = :newReading, previousReadingDate = :readingDate WHERE accountNumber = :accountNumber")
    suspend fun updatePreviousReading(accountNumber: String, newReading: Double, readingDate: String)

    @Query("DELETE FROM customers")
    suspend fun clearAll()
}

@Dao
interface ReferenceDao {
    @Query("SELECT * FROM rates ORDER BY type ASC, consumptionMaxRange ASC")
    suspend fun getRates(): List<RateEntity>

    @Query("SELECT * FROM rates WHERE type = :connectionType ORDER BY consumptionMaxRange ASC LIMIT 1")
    suspend fun getRateForType(connectionType: String): RateEntity?

    @Query("SELECT rate FROM surcharges WHERE id = 1 LIMIT 1")
    suspend fun getSurchargeRate(): Double?

    @Query("SELECT * FROM barangays ORDER BY name ASC")
    fun observeBarangays(): Flow<List<BarangayEntity>>

    @Query("SELECT * FROM areas WHERE (:barangayId IS NULL OR barangayId = :barangayId) ORDER BY name ASC")
    fun observeAreas(barangayId: Long?): Flow<List<AreaEntity>>

    @Query("SELECT * FROM batches ORDER BY id DESC")
    fun observeBatches(): Flow<List<BatchEntity>>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertRates(rates: List<RateEntity>)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertSurcharge(surcharge: SurchargeEntity)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertBarangays(barangays: List<BarangayEntity>)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAreas(areas: List<AreaEntity>)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertBatches(batches: List<BatchEntity>)

    @Query("DELETE FROM rates")
    suspend fun clearRates()

    @Query("DELETE FROM barangays")
    suspend fun clearBarangays()

    @Query("DELETE FROM areas")
    suspend fun clearAreas()

    @Query("DELETE FROM batches")
    suspend fun clearBatches()

    @Transaction
    suspend fun replaceBootstrap(
        rates: List<RateEntity>,
        surchargeRate: Double,
        barangays: List<BarangayEntity>,
        areas: List<AreaEntity>,
        batches: List<BatchEntity>
    ) {
        clearRates()
        clearBarangays()
        clearAreas()
        clearBatches()
        insertRates(rates)
        insertSurcharge(SurchargeEntity(id = 1, rate = surchargeRate))
        insertBarangays(barangays)
        insertAreas(areas)
        insertBatches(batches)
    }
}

@Dao
interface PendingReadingDao {
    @Query("SELECT * FROM pending_readings ORDER BY createdAt DESC")
    fun observeAllReadings(): Flow<List<PendingReadingEntity>>

    @Query("SELECT * FROM pending_readings WHERE syncStatus IN ('PENDING', 'FAILED') ORDER BY createdAt ASC LIMIT :limit")
    suspend fun getUploadBatch(limit: Int = 50): List<PendingReadingEntity>

    @Query("SELECT * FROM pending_readings WHERE accountNumber = :accountNumber ORDER BY createdAt DESC LIMIT 1")
    suspend fun getLatestForAccount(accountNumber: String): PendingReadingEntity?

    @Query("SELECT COUNT(*) FROM pending_readings WHERE syncStatus IN ('PENDING', 'FAILED', 'SYNCING')")
    fun observePendingCount(): Flow<Int>

    @Query("SELECT COUNT(*) FROM pending_readings WHERE syncStatus = 'CONFLICT'")
    fun observeConflictCount(): Flow<Int>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun upsert(reading: PendingReadingEntity)

    @Query(
        """
        UPDATE pending_readings
        SET syncStatus = :status,
            serverTransactionId = :txId,
            serverBillingNumber = :billingNumber,
            errorMessage = :errorMessage,
            syncedAt = :syncedAt
        WHERE clientUuid = :clientUuid
        """
    )
    suspend fun updateSyncResult(
        clientUuid: String,
        status: SyncStatus,
        txId: Long?,
        billingNumber: String?,
        errorMessage: String?,
        syncedAt: Long?
    )

    @Query("DELETE FROM pending_readings WHERE clientUuid = :clientUuid")
    suspend fun deleteByUuid(clientUuid: String)
}
