package ph.gov.paete.waterworks.reader.di

import android.content.Context
import androidx.room.Room
import com.jakewharton.retrofit2.converter.kotlinx.serialization.asConverterFactory
import dagger.Module
import dagger.Provides
import dagger.hilt.InstallIn
import dagger.hilt.android.qualifiers.ApplicationContext
import dagger.hilt.components.SingletonComponent
import kotlinx.coroutines.runBlocking
import kotlinx.serialization.json.Json
import okhttp3.HttpUrl.Companion.toHttpUrlOrNull
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import ph.gov.paete.waterworks.reader.data.local.AppPreferences
import ph.gov.paete.waterworks.reader.data.local.CustomerDao
import ph.gov.paete.waterworks.reader.data.local.PendingReadingDao
import ph.gov.paete.waterworks.reader.data.local.ReferenceDao
import ph.gov.paete.waterworks.reader.data.local.WaterworksDatabase
import ph.gov.paete.waterworks.reader.data.remote.WaterworksApi
import retrofit2.Retrofit
import java.io.IOException
import java.util.concurrent.TimeUnit
import javax.inject.Singleton

@Module
@InstallIn(SingletonComponent::class)
object AppModule {

    @Provides
    @Singleton
    fun provideJson(): Json = Json {
        ignoreUnknownKeys = true
        isLenient = true
        encodeDefaults = true
    }

    @Provides
    @Singleton
    fun provideDatabase(@ApplicationContext context: Context): WaterworksDatabase =
        Room.databaseBuilder(context, WaterworksDatabase::class.java, "waterworks_reader.db")
            .fallbackToDestructiveMigration()
            .build()

    @Provides
    fun provideCustomerDao(db: WaterworksDatabase): CustomerDao = db.customerDao()

    @Provides
    fun provideReferenceDao(db: WaterworksDatabase): ReferenceDao = db.referenceDao()

    @Provides
    fun providePendingReadingDao(db: WaterworksDatabase): PendingReadingDao = db.pendingReadingDao()

    @Provides
    @Singleton
    fun provideOkHttpClient(prefs: AppPreferences): OkHttpClient {
        val dynamicBaseUrlAndAuthInterceptor = Interceptor { chain ->
            val original = chain.request()
            val rawBase = runBlocking { prefs.getBaseUrl() }
            val configuredBase = AppPreferences.normalizeBaseUrl(rawBase).toHttpUrlOrNull()
                ?: throw IOException("Invalid server URL: $rawBase")

            val baseSegments = configuredBase.encodedPathSegments.filter { it.isNotEmpty() }
            val reqSegments = original.url.encodedPathSegments.filter { it.isNotEmpty() }
            val combinedPath = "/" + (baseSegments + reqSegments).joinToString("/")

            val newUrl = original.url.newBuilder()
                .scheme(configuredBase.scheme)
                .host(configuredBase.host)
                .port(configuredBase.port)
                .encodedPath(combinedPath)
                .build()

            val reqBuilder = original.newBuilder().url(newUrl)
            val token = prefs.getAuthToken()
            if (!token.isNullOrBlank() && original.header("Authorization") == null) {
                reqBuilder.addHeader("Authorization", "Bearer $token")
            }
            reqBuilder.addHeader("Accept", "application/json")
            chain.proceed(reqBuilder.build())
        }

        val logging = HttpLoggingInterceptor().apply {
            level = HttpLoggingInterceptor.Level.BASIC
        }

        return OkHttpClient.Builder()
            .addInterceptor(dynamicBaseUrlAndAuthInterceptor)
            .addInterceptor(logging)
            .connectTimeout(20, TimeUnit.SECONDS)
            .readTimeout(30, TimeUnit.SECONDS)
            .writeTimeout(30, TimeUnit.SECONDS)
            .build()
    }

    @Provides
    @Singleton
    fun provideWaterworksApi(client: OkHttpClient, json: Json): WaterworksApi =
        Retrofit.Builder()
            .baseUrl("http://10.0.2.2:8080/")
            .client(client)
            .addConverterFactory(json.asConverterFactory("application/json".toMediaType()))
            .build()
            .create(WaterworksApi::class.java)
}
