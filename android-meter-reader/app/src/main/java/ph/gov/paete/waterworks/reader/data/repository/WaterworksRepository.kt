package ph.gov.paete.waterworks.reader.data.repository

import android.os.Build
import kotlinx.coroutines.flow.Flow
import ph.gov.paete.waterworks.reader.data.local.AppPreferences
import ph.gov.paete.waterworks.reader.data.local.AreaEntity
import ph.gov.paete.waterworks.reader.data.local.BarangayEntity
import ph.gov.paete.waterworks.reader.data.local.BatchEntity
import ph.gov.paete.waterworks.reader.data.local.CustomerDao
import ph.gov.paete.waterworks.reader.data.local.CustomerEntity
import ph.gov.paete.waterworks.reader.data.local.PendingReadingDao
import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import ph.gov.paete.waterworks.reader.data.local.RateEntity
import ph.gov.paete.waterworks.reader.data.local.ReferenceDao
import ph.gov.paete.waterworks.reader.data.local.SyncStatus
import ph.gov.paete.waterworks.reader.data.remote.LoginRequest
import ph.gov.paete.waterworks.reader.data.remote.SyncReadingItemDto
import ph.gov.paete.waterworks.reader.data.remote.SyncReadingsRequest
import ph.gov.paete.waterworks.reader.data.remote.WaterworksApi
import ph.gov.paete.waterworks.reader.domain.BillCalculator
import ph.gov.paete.waterworks.reader.domain.BillQuote
import java.time.LocalDate
import java.util.UUID
import javax.inject.Inject
import javax.inject.Singleton

data class SyncSummary(
    val uploaded: Int,
    val synced: Int,
    val conflicts: Int,
    val errors: Int
)

@Singleton
class WaterworksRepository @Inject constructor(
    private val api: WaterworksApi,
    private val customerDao: CustomerDao,
    private val referenceDao: ReferenceDao,
    private val pendingReadingDao: PendingReadingDao,
    private val prefs: AppPreferences
) {
    fun isLoggedIn(): Boolean = !prefs.getAuthToken().isNullOrBlank()

    fun observeCustomers(barangayId: Long?, areaId: Long?, batchId: Long?, query: String): Flow<List<CustomerEntity>> =
        customerDao.observeCustomers(barangayId, areaId, batchId, query)

    fun observeTotalCustomerCount(): Flow<Int> = customerDao.observeTotalCount()
    fun observeAllReadings(): Flow<List<PendingReadingEntity>> = pendingReadingDao.observeAllReadings()
    fun observePendingCount(): Flow<Int> = pendingReadingDao.observePendingCount()
    fun observeConflictCount(): Flow<Int> = pendingReadingDao.observeConflictCount()
    fun observeBarangays(): Flow<List<BarangayEntity>> = referenceDao.observeBarangays()
    fun observeAreas(barangayId: Long?): Flow<List<AreaEntity>> = referenceDao.observeAreas(barangayId)
    fun observeBatches(): Flow<List<BatchEntity>> = referenceDao.observeBatches()

    suspend fun login(baseUrl: String, username: String, password: String): Result<Unit> = runCatching {
        prefs.saveSession(baseUrl, username, "", "")
        val response = api.login(
            LoginRequest(
                username = username.trim(),
                password = password,
                deviceId = Build.MODEL ?: "android",
                deviceName = "${Build.MANUFACTURER} ${Build.MODEL}"
            )
        )
        prefs.saveSession(baseUrl, response.user.username, response.user.fullname, response.token)
    }

    suspend fun logout() {
        runCatching { api.logout() }
        prefs.clearSession()
    }

    suspend fun downloadBootstrapAndAccounts(
        barangayId: Long? = null,
        areaId: Long? = null,
        batchId: Long? = null
    ): Result<Int> = runCatching {
        val boot = api.bootstrap()
        referenceDao.replaceBootstrap(
            rates = boot.rates.map {
                RateEntity(it.id, it.type, it.consumptionMaxRange, it.minRate, it.excessRate)
            },
            surchargeRate = boot.surchargeRate,
            barangays = boot.barangays.map { BarangayEntity(it.id, it.name) },
            areas = boot.areas.map { AreaEntity(it.id, it.barangayId, it.name) },
            batches = boot.batches.map {
                BatchEntity(it.id, it.cycleFrom, it.cycleTo, it.barangayId, it.areaId, it.generatedCount, it.skippedCount)
            }
        )

        var page = 1
        var totalDownloaded = 0
        val now = System.currentTimeMillis()
        do {
            val res = api.accounts(
                barangayId = barangayId,
                areaId = areaId,
                batchId = batchId,
                page = page,
                perPage = 200
            )
            val entities = res.data.map { dto ->
                CustomerEntity(
                    accountNumber = dto.accountNumber,
                    fullName = dto.fullName,
                    barangayId = dto.barangayId,
                    barangayName = dto.barangayName,
                    areaId = dto.areaId,
                    areaName = dto.areaName,
                    purok = dto.purok,
                    meterNumber = dto.meterNumber,
                    connectionType = dto.connectionType,
                    connectionStatus = dto.connectionStatus,
                    previousReading = dto.previousReading,
                    previousReadingDate = dto.previousReadingDate,
                    unpaidBalance = dto.unpaidBalance,
                    billingMeterIps = dto.billingMeterIps,
                    suggestedPeriod = dto.suggestedPeriod,
                    batchId = batchId,
                    syncedAt = now
                )
            }
            customerDao.upsertAll(entities)
            totalDownloaded += entities.size
            page++
        } while (res.meta.hasMore)

        prefs.updateLastSyncAt(now)
        totalDownloaded
    }

    suspend fun previewOfflineBill(customer: CustomerEntity, newMeter: Double): Result<BillQuote> = runCatching {
        val rate = referenceDao.getRateForType(customer.connectionType)
            ?: error("No tariff cached for ${customer.connectionType}. Download route first.")
        val surchargeRate = referenceDao.getSurchargeRate() ?: 0.0
        BillCalculator.calculate(
            previousReading = customer.previousReading,
            currentReading = newMeter,
            consumptionMaxRange = rate.consumptionMaxRange,
            minRate = rate.minRate,
            excessRate = rate.excessRate,
            surchargeRate = surchargeRate,
            previousBalance = customer.unpaidBalance,
            meterIps = customer.billingMeterIps
        )
    }

    suspend fun saveOfflineReading(
        customer: CustomerEntity,
        newMeter: Double,
        periodCovered: String,
        readingDate: String = LocalDate.now().toString()
    ): Result<PendingReadingEntity> = runCatching {
        val quote = previewOfflineBill(customer, newMeter).getOrThrow()
        val entity = PendingReadingEntity(
            clientUuid = UUID.randomUUID().toString(),
            accountNumber = customer.accountNumber,
            consumerName = customer.fullName,
            meterNumber = customer.meterNumber,
            barangayArea = "${customer.barangayName} - ${customer.areaName}",
            batchId = customer.batchId,
            periodCovered = periodCovered.trim(),
            readingDate = readingDate,
            previousReading = quote.previousReading,
            readingMeter = quote.currentReading,
            consumption = quote.consumption,
            estimatedAmount = quote.waterCharge,
            estimatedSurcharge = quote.surcharge,
            previousBalance = quote.previousBalance,
            estimatedTotal = quote.totalDue,
            syncStatus = SyncStatus.PENDING,
            createdAt = System.currentTimeMillis()
        )
        pendingReadingDao.upsert(entity)
        entity
    }

    suspend fun retryReading(reading: PendingReadingEntity, newMeter: Double): Result<PendingReadingEntity> = runCatching {
        val customer = customerDao.getCustomer(reading.accountNumber)
            ?: error("Customer ${reading.accountNumber} not found locally.")
        val quote = previewOfflineBill(customer, newMeter).getOrThrow()
        val updated = reading.copy(
            readingMeter = quote.currentReading,
            consumption = quote.consumption,
            estimatedAmount = quote.waterCharge,
            estimatedSurcharge = quote.surcharge,
            estimatedTotal = quote.totalDue,
            syncStatus = SyncStatus.PENDING,
            errorMessage = null
        )
        pendingReadingDao.upsert(updated)
        updated
    }

    suspend fun deleteReading(clientUuid: String) {
        pendingReadingDao.deleteByUuid(clientUuid)
    }

    suspend fun syncPendingReadings(): Result<SyncSummary> = runCatching {
        var uploaded = 0
        var synced = 0
        var conflicts = 0
        var errors = 0

        while (true) {
            val batch = pendingReadingDao.getUploadBatch(50)
            if (batch.isEmpty()) break

            val req = SyncReadingsRequest(
                readings = batch.map {
                    SyncReadingItemDto(
                        clientUuid = it.clientUuid,
                        accountNumber = it.accountNumber,
                        readingDate = it.readingDate,
                        readingMeter = it.readingMeter,
                        periodCovered = it.periodCovered,
                        batchId = it.batchId
                    )
                }
            )
            val response = api.syncReadings(req)
            val now = System.currentTimeMillis()

            for (res in response.results) {
                uploaded++
                when (res.status) {
                    "synced", "already_synced" -> {
                        synced++
                        pendingReadingDao.updateSyncResult(
                            clientUuid = res.clientUuid,
                            status = SyncStatus.SYNCED,
                            txId = res.transactionId,
                            billingNumber = res.billingNumber,
                            errorMessage = null,
                            syncedAt = now
                        )
                        val local = batch.firstOrNull { it.clientUuid == res.clientUuid }
                        if (local != null) {
                            customerDao.updatePreviousReading(
                                accountNumber = local.accountNumber,
                                newReading = local.readingMeter,
                                readingDate = local.readingDate
                            )
                        }
                    }
                    "conflict" -> {
                        conflicts++
                        pendingReadingDao.updateSyncResult(
                            clientUuid = res.clientUuid,
                            status = SyncStatus.CONFLICT,
                            txId = null,
                            billingNumber = null,
                            errorMessage = res.message ?: "Conflict on server.",
                            syncedAt = null
                        )
                    }
                    else -> {
                        errors++
                        pendingReadingDao.updateSyncResult(
                            clientUuid = res.clientUuid,
                            status = SyncStatus.FAILED,
                            txId = null,
                            billingNumber = null,
                            errorMessage = res.message ?: "Sync failed.",
                            syncedAt = null
                        )
                    }
                }
            }
            if (batch.size < 50) break
        }

        prefs.updateLastSyncAt(System.currentTimeMillis())
        SyncSummary(uploaded, synced, conflicts, errors)
    }
}
