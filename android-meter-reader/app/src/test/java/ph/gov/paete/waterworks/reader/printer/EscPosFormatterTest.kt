package ph.gov.paete.waterworks.reader.printer

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test
import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import ph.gov.paete.waterworks.reader.data.local.SyncStatus

class EscPosFormatterTest {

    @Test
    fun `keyValue pads to exact column width`() {
        val line58 = EscPosFormatter.keyValue("Account:", "WW-0001", 32)
        assertEquals(32, line58.length)

        val line80 = EscPosFormatter.keyValue("Account:", "WW-0001", 48)
        assertEquals(48, line80.length)
    }

    @Test
    fun `formatWaterBill includes bill number and total due`() {
        val reading = PendingReadingEntity(
            clientUuid = "11111111-2222-4333-8444-555555555555",
            accountNumber = "WW-0001",
            consumerName = "Juan Dela Cruz",
            meterNumber = "MTR-1001",
            barangayArea = "Barangay 1 - Purok 1",
            batchId = null,
            periodCovered = "Dec 2026",
            readingDate = "2026-12-05",
            previousReading = 100.0,
            readingMeter = 115.0,
            consumption = 15.0,
            estimatedAmount = 250.0,
            estimatedSurcharge = 0.0,
            previousBalance = 0.0,
            estimatedTotal = 250.0,
            syncStatus = SyncStatus.SYNCED,
            serverBillingNumber = "0000000042",
            createdAt = 1L
        )

        val bytes = EscPosFormatter.formatWaterBill(
            reading = reading,
            lguHeader = "MUNICIPALITY OF PAETE\nWATERWORKS SYSTEM",
            readerName = "Meter Reader",
            paperWidthMm = 58
        )
        val text = String(bytes, Charsets.US_ASCII)
        assertTrue(text.contains("0000000042"))
        assertTrue(text.contains("WW-0001"))
        assertTrue(text.contains("250.00"))
    }
}
