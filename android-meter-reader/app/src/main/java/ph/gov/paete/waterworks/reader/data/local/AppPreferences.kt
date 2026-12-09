package ph.gov.paete.waterworks.reader.data.local

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.intPreferencesKey
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import javax.inject.Inject
import javax.inject.Singleton

private val Context.dataStore by preferencesDataStore(name = "waterworks_reader_prefs")

@Singleton
class AppPreferences @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private object Keys {
        val BASE_URL = stringPreferencesKey("base_url")
        val USERNAME = stringPreferencesKey("username")
        val FULLNAME = stringPreferencesKey("fullname")
        val PRINTER_MAC = stringPreferencesKey("printer_mac")
        val PRINTER_NAME = stringPreferencesKey("printer_name")
        val PAPER_WIDTH_MM = intPreferencesKey("paper_width_mm")
        val LGU_HEADER = stringPreferencesKey("lgu_header")
        val LAST_SYNC_AT = longPreferencesKey("last_sync_at")
    }

    private val encryptedPrefs by lazy {
        val masterKey = MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()
        EncryptedSharedPreferences.create(
            context,
            "waterworks_secure_prefs",
            masterKey,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        )
    }

    val baseUrlFlow: Flow<String> = context.dataStore.data.map {
        it[Keys.BASE_URL] ?: "http://10.0.2.2:8080/"
    }

    val fullnameFlow: Flow<String> = context.dataStore.data.map {
        it[Keys.FULLNAME] ?: ""
    }

    val printerMacFlow: Flow<String> = context.dataStore.data.map {
        it[Keys.PRINTER_MAC] ?: ""
    }

    val printerNameFlow: Flow<String> = context.dataStore.data.map {
        it[Keys.PRINTER_NAME] ?: "No printer selected"
    }

    val paperWidthMmFlow: Flow<Int> = context.dataStore.data.map {
        it[Keys.PAPER_WIDTH_MM] ?: 58
    }

    val lguHeaderFlow: Flow<String> = context.dataStore.data.map {
        it[Keys.LGU_HEADER] ?: "MUNICIPALITY OF PAETE\nWATERWORKS SYSTEM"
    }

    val lastSyncAtFlow: Flow<Long> = context.dataStore.data.map {
        it[Keys.LAST_SYNC_AT] ?: 0L
    }

    suspend fun getBaseUrl(): String = baseUrlFlow.first()

    fun getAuthToken(): String? = encryptedPrefs.getString("bearer_token", null)

    fun saveAuthToken(token: String?) {
        encryptedPrefs.edit().apply {
            if (token == null) remove("bearer_token") else putString("bearer_token", token)
            apply()
        }
    }

    suspend fun saveSession(baseUrl: String, username: String, fullname: String, token: String) {
        saveAuthToken(token)
        context.dataStore.edit { prefs ->
            prefs[Keys.BASE_URL] = normalizeBaseUrl(baseUrl)
            prefs[Keys.USERNAME] = username
            prefs[Keys.FULLNAME] = fullname
        }
    }

    suspend fun clearSession() {
        saveAuthToken(null)
        context.dataStore.edit { prefs ->
            prefs.remove(Keys.USERNAME)
            prefs.remove(Keys.FULLNAME)
        }
    }

    suspend fun savePrinter(mac: String, name: String) {
        context.dataStore.edit { prefs ->
            prefs[Keys.PRINTER_MAC] = mac
            prefs[Keys.PRINTER_NAME] = name
        }
    }

    suspend fun savePaperWidth(widthMm: Int) {
        context.dataStore.edit { prefs ->
            prefs[Keys.PAPER_WIDTH_MM] = if (widthMm == 80) 80 else 58
        }
    }

    suspend fun saveLguHeader(header: String) {
        context.dataStore.edit { prefs ->
            prefs[Keys.LGU_HEADER] = header
        }
    }

    suspend fun updateLastSyncAt(timestampMs: Long) {
        context.dataStore.edit { prefs ->
            prefs[Keys.LAST_SYNC_AT] = timestampMs
        }
    }

    companion object {
        fun normalizeBaseUrl(raw: String): String {
            val trimmed = raw.trim()
            val withScheme = if (
                trimmed.startsWith("http://", ignoreCase = true) ||
                trimmed.startsWith("https://", ignoreCase = true)
            ) {
                trimmed
            } else {
                "https://$trimmed"
            }
            return if (withScheme.endsWith("/")) withScheme else "$withScheme/"
        }
    }
}
