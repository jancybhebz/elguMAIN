package ph.gov.paete.waterworks.reader.data.remote

import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class LoginRequest(
    val username: String,
    val password: String,
    @SerialName("device_id") val deviceId: String,
    @SerialName("device_name") val deviceName: String
)

@Serializable
data class UserDto(
    val id: Long,
    val username: String,
    val fullname: String
)

@Serializable
data class LoginResponse(
    val token: String,
    @SerialName("expires_at") val expiresAt: String,
    val user: UserDto
)

@Serializable
data class RateDto(
    val id: Long,
    val type: String,
    @SerialName("consumption_max_range") val consumptionMaxRange: Int,
    @SerialName("min_rate") val minRate: Double,
    @SerialName("excess_rate") val excessRate: Double
)

@Serializable
data class BarangayDto(
    val id: Long,
    val name: String
)

@Serializable
data class AreaDto(
    val id: Long,
    @SerialName("barangay_id") val barangayId: Long,
    val name: String
)

@Serializable
data class BatchDto(
    val id: Long,
    @SerialName("cycle_from") val cycleFrom: String,
    @SerialName("cycle_to") val cycleTo: String,
    @SerialName("barangay_id") val barangayId: Long? = null,
    @SerialName("area_id") val areaId: Long? = null,
    @SerialName("generated_count") val generatedCount: Int,
    @SerialName("skipped_count") val skippedCount: Int
)

@Serializable
data class BootstrapResponse(
    val rates: List<RateDto>,
    @SerialName("surcharge_rate") val surchargeRate: Double,
    val barangays: List<BarangayDto>,
    val areas: List<AreaDto>,
    val batches: List<BatchDto>,
    @SerialName("server_time") val serverTime: String
)

@Serializable
data class AccountDto(
    @SerialName("account_number") val accountNumber: String,
    @SerialName("full_name") val fullName: String,
    @SerialName("barangay_id") val barangayId: Long? = null,
    @SerialName("barangay_name") val barangayName: String,
    @SerialName("area_id") val areaId: Long? = null,
    @SerialName("area_name") val areaName: String,
    val purok: String,
    @SerialName("meter_number") val meterNumber: String? = null,
    @SerialName("connection_type") val connectionType: String,
    @SerialName("connection_status") val connectionStatus: String,
    @SerialName("previous_reading") val previousReading: Double,
    @SerialName("previous_reading_date") val previousReadingDate: String? = null,
    @SerialName("unpaid_balance") val unpaidBalance: Double,
    @SerialName("billing_meter_ips") val billingMeterIps: Double = 0.0,
    @SerialName("suggested_period") val suggestedPeriod: String
)

@Serializable
data class AccountsMetaDto(
    val page: Int,
    @SerialName("per_page") val perPage: Int,
    val total: Int,
    @SerialName("has_more") val hasMore: Boolean
)

@Serializable
data class AccountsResponse(
    val data: List<AccountDto>,
    val meta: AccountsMetaDto
)

@Serializable
data class SyncReadingItemDto(
    @SerialName("client_uuid") val clientUuid: String,
    @SerialName("account_number") val accountNumber: String,
    @SerialName("reading_date") val readingDate: String,
    @SerialName("reading_meter") val readingMeter: Double,
    @SerialName("period_covered") val periodCovered: String,
    @SerialName("batch_id") val batchId: Long? = null
)

@Serializable
data class SyncReadingsRequest(
    val readings: List<SyncReadingItemDto>
)

@Serializable
data class SyncReadingResultDto(
    @SerialName("client_uuid") val clientUuid: String,
    @SerialName("account_number") val accountNumber: String,
    val status: String,
    @SerialName("transaction_id") val transactionId: Long? = null,
    @SerialName("billing_number") val billingNumber: String? = null,
    @SerialName("billing_amount") val billingAmount: Double? = null,
    @SerialName("billing_surcharge") val billingSurcharge: Double? = null,
    @SerialName("billing_total") val billingTotal: Double? = null,
    val balance: Double? = null,
    val message: String? = null
)

@Serializable
data class SyncReadingsResponse(
    val results: List<SyncReadingResultDto>
)
