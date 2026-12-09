package ph.gov.paete.waterworks.reader.data.remote

import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Query

interface WaterworksApi {
    @POST("api/waterworks/v1/auth/login")
    suspend fun login(@Body request: LoginRequest): LoginResponse

    @POST("api/waterworks/v1/auth/logout")
    suspend fun logout()

    @GET("api/waterworks/v1/bootstrap")
    suspend fun bootstrap(): BootstrapResponse

    @GET("api/waterworks/v1/accounts")
    suspend fun accounts(
        @Query("barangay_id") barangayId: Long? = null,
        @Query("area_id") areaId: Long? = null,
        @Query("batch_id") batchId: Long? = null,
        @Query("q") query: String? = null,
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 200
    ): AccountsResponse

    @POST("api/waterworks/v1/readings/sync")
    suspend fun syncReadings(@Body request: SyncReadingsRequest): SyncReadingsResponse
}
