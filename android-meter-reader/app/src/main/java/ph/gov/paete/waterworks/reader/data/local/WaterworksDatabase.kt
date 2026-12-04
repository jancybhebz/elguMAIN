package ph.gov.paete.waterworks.reader.data.local

import androidx.room.Database
import androidx.room.RoomDatabase
import androidx.room.TypeConverter
import androidx.room.TypeConverters

class Converters {
    @TypeConverter
    fun fromSyncStatus(value: SyncStatus): String = value.name

    @TypeConverter
    fun toSyncStatus(value: String): SyncStatus = SyncStatus.valueOf(value)
}

@Database(
    entities = [
        CustomerEntity::class,
        RateEntity::class,
        SurchargeEntity::class,
        BarangayEntity::class,
        AreaEntity::class,
        BatchEntity::class,
        PendingReadingEntity::class
    ],
    version = 1,
    exportSchema = false
)
@TypeConverters(Converters::class)
abstract class WaterworksDatabase : RoomDatabase() {
    abstract fun customerDao(): CustomerDao
    abstract fun referenceDao(): ReferenceDao
    abstract fun pendingReadingDao(): PendingReadingDao
}
