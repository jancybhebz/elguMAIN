package ph.gov.paete.waterworks.reader.domain

import org.junit.Assert.assertEquals
import org.junit.Assert.assertThrows
import org.junit.Test

class BillCalculatorTest {

    @Test
    fun `consumption within base block charges minimum rate`() {
        val quote = BillCalculator.calculate(
            previousReading = 100.0,
            currentReading = 108.0,
            consumptionMaxRange = 10,
            minRate = 150.0,
            excessRate = 20.0,
            surchargeRate = 0.10,
            previousBalance = 0.0
        )

        assertEquals(8.0, quote.consumption, 0.001)
        assertEquals(150.0, quote.waterCharge, 0.001)
        assertEquals(0.0, quote.surcharge, 0.001)
        assertEquals(150.0, quote.totalDue, 0.001)
    }

    @Test
    fun `consumption above base block adds excess rate and overdue surcharge`() {
        val quote = BillCalculator.calculate(
            previousReading = 100.0,
            currentReading = 115.0,
            consumptionMaxRange = 10,
            minRate = 150.0,
            excessRate = 20.0,
            surchargeRate = 0.10,
            previousBalance = 200.0,
            meterIps = 15.0
        )

        assertEquals(15.0, quote.consumption, 0.001)
        assertEquals(250.0, quote.waterCharge, 0.001)
        assertEquals(20.0, quote.surcharge, 0.001)
        assertEquals(485.0, quote.totalDue, 0.001)
    }

    @Test
    fun `reading less than or equal to previous throws`() {
        assertThrows(IllegalArgumentException::class.java) {
            BillCalculator.calculate(
                previousReading = 100.0,
                currentReading = 100.0,
                consumptionMaxRange = 10,
                minRate = 150.0,
                excessRate = 20.0,
                surchargeRate = 0.10,
                previousBalance = 0.0
            )
        }
    }
}
