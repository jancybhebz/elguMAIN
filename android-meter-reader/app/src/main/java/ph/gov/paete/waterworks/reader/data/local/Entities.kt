package ph.gov.paete.waterworks.reader.data.local

import androidx.room.Entity
import androidx.room.Index
import androidx.room.PrimaryKey

enum class SyncStatus {
    PENDING,
    SYNCING,
    SYNCED,
    CONFLICT,
    FAILED
}

@Entity(
    tableName = "customers",
    indices = [
        Index(value = ["barangayId"]),
        Index(value = ["areaId"]),
        Index(value = ["batchId"]),
        Index(value = ["meterNumber"])
    ]
)
data class CustomerEntity(
    @PrimaryKey val accountNumber: String,
    val fullName: String,
    val barangayId: Long?,
    val barangayName: String,
    val areaId: Long?,
    val areaName: String,
    val purok: String,
    val meterNumber: String?,
    val connectionType: String,
    val connectionStatus: String,
    val previousReading: Double,
    val previousReadingDate: String?,
    val unpaidBalance: Double,
    val billingMeterIps: Double,
    val suggestedPeriod: String,
    val batchId: Long?,
    val syncedAt: Long
)

@Entity(tableName = "rates")
data class RateEntity(
    @PrimaryKey val id: Long,
    val type: String,
    val consumptionMaxRange: Int,
    val minRate: Double,
    val excessRate: Double
)

@Entity(tableName = "surcharges")
data class SurchargeEntity(
    @PrimaryKey val id: Int = 1,
    val rate: Double
)

@Entity(tableName = "barangays")
data class BarangayEntity(
    @PrimaryKey val id: Long,
    val name: String
)

@Entity(tableName = "areas")
data class AreaEntity(
    @PrimaryKey val id: Long,
    val barangayId: Long,
    val name: String
)

@Entity(tableName = "batches")
data class BatchEntity(
    @PrimaryKey val id: Long,
    val cycleFrom: String,
    val cycleTo: String,
    val barangayId: Long?,
    val areaId: Long?,
    val generatedCount: Int,
    val skippedCount: Int
)

@Entity(
    tableName = "pending_readings",
    indices = [
        Index(value = ["accountNumber"]),
        Index(value = ["syncStatus"])
    ]
)
data class PendingReadingEntity(
    @PrimaryKey val clientUuid: String,
    val accountNumber: String,
    val consumerName: String,
    val meterNumber: String?,
    val barangayArea: String,
    val batchId: Long?,
    val periodCovered: String,
    val readingDate: String,
    val previousReading: Double,
    val readingMeter: Double,
    val consumption: Double,
    val estimatedAmount: Double,
    val estimatedSurcharge: Double,
    val previousBalance: Double,
    val estimatedTotal: Double,
    val syncStatus: SyncStatus,
    val serverTransactionId: Long? = null,
    val serverBillingNumber: String? = null,
    val errorMessage: String? = null,
    val createdAt: Long,
    val syncedAt: Long? = null
)
