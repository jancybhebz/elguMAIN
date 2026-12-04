package ph.gov.paete.waterworks.reader.printer

import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import java.io.ByteArrayOutputStream
import java.text.DecimalFormat
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Pure Kotlin ESC/POS command builder for 58mm (32-col) and 80mm (48-col) thermal printers.
 */
object EscPosFormatter {
    private val INIT = byteArrayOf(0x1B, 0x40)
    private val ALIGN_LEFT = byteArrayOf(0x1B, 0x61, 0x00)
    private val ALIGN_CENTER = byteArrayOf(0x1B, 0x61, 0x01)
    private val BOLD_ON = byteArrayOf(0x1B, 0x45, 0x01)
    private val BOLD_OFF = byteArrayOf(0x1B, 0x45, 0x00)
    private val DOUBLE_HEIGHT_ON = byteArrayOf(0x1D, 0x21, 0x01)
    private val NORMAL_SIZE = byteArrayOf(0x1D, 0x21, 0x00)
    private val FEED_3 = byteArrayOf(0x1B, 0x64, 0x03)
    private val CUT_PARTIAL = byteArrayOf(0x1D, 0x56, 0x42, 0x00)

    private val moneyFmt = DecimalFormat("#,##0.00")
    private val meterFmt = DecimalFormat("#,##0.###")

    fun columnsForWidth(paperWidthMm: Int): Int = if (paperWidthMm >= 80) 48 else 32

    fun formatWaterBill(
        reading: PendingReadingEntity,
        lguHeader: String,
        readerName: String,
        paperWidthMm: Int
    ): ByteArray {
        val cols = columnsForWidth(paperWidthMm)
        val out = ByteArrayOutputStream()
        val sep = "-".repeat(cols)
        val eqSep = "=".repeat(cols)
        val billNo = reading.serverBillingNumber ?: ("OFFLINE-" + reading.clientUuid.take(8).uppercase(Locale.ROOT))
        val printedAt = SimpleDateFormat("yyyy-MM-dd HH:mm", Locale.US).format(Date())

        out.write(INIT)
        out.write(ALIGN_CENTER)
        out.write(BOLD_ON)
        lguHeader.lines().filter { it.isNotBlank() }.forEach { line ->
            out.writeLine(line.trim().take(cols))
        }
        out.writeLine("WATER BILL NOTICE")
        out.write(BOLD_OFF)
        out.writeLine(eqSep)

        out.write(ALIGN_LEFT)
        out.writeLine(keyValue("Bill No:", billNo, cols))
        out.writeLine(keyValue("Account:", reading.accountNumber, cols))
        out.writeLine("Name: ${reading.consumerName}".take(cols))
        out.writeLine("Area: ${reading.barangayArea}".take(cols))
        if (!reading.meterNumber.isNullOrBlank()) {
            out.writeLine(keyValue("Meter No:", reading.meterNumber, cols))
        }
        out.writeLine(keyValue("Period:", reading.periodCovered, cols))
        out.writeLine(keyValue("Read Date:", reading.readingDate, cols))
        out.writeLine(sep)

        out.writeLine(keyValue("Prev Reading:", meterFmt.format(reading.previousReading), cols))
        out.writeLine(keyValue("Curr Reading:", meterFmt.format(reading.readingMeter), cols))
        out.write(BOLD_ON)
        out.writeLine(keyValue("Consumption:", "${meterFmt.format(reading.consumption)} m3", cols))
        out.write(BOLD_OFF)
        out.writeLine(sep)

        out.writeLine(keyValue("Water Charge:", "P ${moneyFmt.format(reading.estimatedAmount)}", cols))
        if (reading.previousBalance > 0.0) {
            out.writeLine(keyValue("Prev Balance:", "P ${moneyFmt.format(reading.previousBalance)}", cols))
        }
        if (reading.estimatedSurcharge > 0.0) {
            out.writeLine(keyValue("Surcharge:", "P ${moneyFmt.format(reading.estimatedSurcharge)}", cols))
        }
        out.writeLine(eqSep)

        out.write(BOLD_ON)
        out.write(DOUBLE_HEIGHT_ON)
        out.writeLine(keyValue("TOTAL DUE:", "P ${moneyFmt.format(reading.estimatedTotal)}", cols))
        out.write(NORMAL_SIZE)
        out.write(BOLD_OFF)
        out.writeLine(eqSep)

        out.write(ALIGN_CENTER)
        if (readerName.isNotBlank()) {
            out.writeLine("Reader: $readerName".take(cols))
        }
        out.writeLine("Printed: $printedAt")
        out.writeLine("Pay at Municipal Treasurer's Office")
        out.write(FEED_3)
        out.write(CUT_PARTIAL)
        return out.toByteArray()
    }

    fun formatTestPage(lguHeader: String, printerName: String, paperWidthMm: Int): ByteArray {
        val cols = columnsForWidth(paperWidthMm)
        val out = ByteArrayOutputStream()
        out.write(INIT)
        out.write(ALIGN_CENTER)
        out.write(BOLD_ON)
        lguHeader.lines().filter { it.isNotBlank() }.forEach {
            out.writeLine(it.trim().take(cols))
        }
        out.writeLine("PRINTER TEST PAGE")
        out.write(BOLD_OFF)
        out.writeLine("-".repeat(cols))
        out.write(ALIGN_LEFT)
        out.writeLine(keyValue("Printer:", printerName, cols))
        out.writeLine(keyValue("Paper Width:", "${paperWidthMm}mm ($cols cols)", cols))
        out.writeLine("1234567890".repeat(cols / 10 + 1).take(cols))
        out.write(ALIGN_CENTER)
        out.writeLine("ESC/POS OK")
        out.write(FEED_3)
        out.write(CUT_PARTIAL)
        return out.toByteArray()
    }

    internal fun keyValue(label: String, value: String, cols: Int): String {
        val cleanLabel = label.trim()
        val cleanValue = value.trim()
        val spaces = cols - cleanLabel.length - cleanValue.length
        return if (spaces >= 1) {
            cleanLabel + " ".repeat(spaces) + cleanValue
        } else {
            "$cleanLabel $cleanValue".take(cols)
        }
    }

    private fun ByteArrayOutputStream.writeLine(text: String) {
        write((text + "\n").toByteArray(Charsets.US_ASCII))
    }
}
