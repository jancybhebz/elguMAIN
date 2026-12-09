package ph.gov.paete.waterworks.reader.domain

import kotlin.math.roundToLong

data class BillQuote(
    val previousReading: Double,
    val currentReading: Double,
    val consumption: Double,
    val waterCharge: Double,
    val surcharge: Double,
    val previousBalance: Double,
    val meterIps: Double,
    val totalDue: Double
)

/**
 * Mirrors WaterworksService::readingQuote() in elguMAIN so offline estimates
 * and printed thermal bills match server-side billing calculations.
 */
object BillCalculator {

    fun calculate(
        previousReading: Double,
        currentReading: Double,
        consumptionMaxRange: Int,
        minRate: Double,
        excessRate: Double,
        surchargeRate: Double,
        previousBalance: Double,
        meterIps: Double = 0.0
    ): BillQuote {
        require(currentReading > previousReading) {
            "Current meter reading must be greater than previous reading ($previousReading)."
        }

        val consumption = currentReading - previousReading
        val rawAmount = if (consumption <= consumptionMaxRange) {
            minRate
        } else {
            minRate + (consumption - consumptionMaxRange) * excessRate
        }

        val amount = round2(rawAmount)
        val surcharge = if (previousBalance > 0.0) round2(previousBalance * surchargeRate) else 0.0
        val total = round2(previousBalance + surcharge + meterIps + amount)

        return BillQuote(
            previousReading = previousReading,
            currentReading = currentReading,
            consumption = round3(consumption),
            waterCharge = amount,
            surcharge = surcharge,
            previousBalance = round2(previousBalance),
            meterIps = round2(meterIps),
            totalDue = total
        )
    }

    private fun round2(value: Double): Double = (value * 100.0).roundToLong() / 100.0
    private fun round3(value: Double): Double = (value * 1000.0).roundToLong() / 1000.0
}
