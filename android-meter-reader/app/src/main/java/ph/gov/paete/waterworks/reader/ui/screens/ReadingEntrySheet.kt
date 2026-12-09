package ph.gov.paete.waterworks.reader.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import ph.gov.paete.waterworks.reader.data.local.CustomerEntity
import ph.gov.paete.waterworks.reader.domain.BillQuote
import java.text.DecimalFormat

@Composable
fun ReadingEntryDialog(
    customer: CustomerEntity,
    previewQuote: BillQuote?,
    isBusy: Boolean,
    errorMessage: String?,
    onMeterChanged: (String) -> Unit,
    onSave: (meterText: String, periodCovered: String, andPrint: Boolean) -> Unit,
    onDismiss: () -> Unit
) {
    var meterText by remember(customer.accountNumber) { mutableStateOf("") }
    var periodCovered by remember(customer.accountNumber) { mutableStateOf(customer.suggestedPeriod) }
    val money = remember { DecimalFormat("#,##0.00") }

    LaunchedEffect(meterText) {
        onMeterChanged(meterText)
    }

    val enteredVal = meterText.toDoubleOrNull()
    val isLowerOrEqual = enteredVal != null && enteredVal <= customer.previousReading
    val isSpike = previewQuote != null && previewQuote.consumption > 100.0

    AlertDialog(
        onDismissRequest = onDismiss,
        title = {
            Column {
                Text(customer.fullName, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                Text(
                    "${customer.accountNumber} • Meter: ${customer.meterNumber ?: "N/A"}",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text(
                    "Previous Reading: ${customer.previousReading} m³" +
                        (customer.previousReadingDate?.let { " ($it)" } ?: ""),
                    style = MaterialTheme.typography.bodyMedium,
                    fontWeight = FontWeight.Medium
                )

                OutlinedTextField(
                    value = periodCovered,
                    onValueChange = { periodCovered = it },
                    label = { Text("Period Covered") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                OutlinedTextField(
                    value = meterText,
                    onValueChange = { meterText = it },
                    label = { Text("Current Meter Reading (m³)") },
                    singleLine = true,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                    isError = isLowerOrEqual,
                    supportingText = {
                        if (isLowerOrEqual) {
                            Text("Must be greater than ${customer.previousReading}")
                        } else if (isSpike) {
                            Text("High consumption alert (> 100 m³). Double-check meter.")
                        }
                    },
                    modifier = Modifier.fillMaxWidth()
                )

                if (previewQuote != null) {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.4f)),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(10.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            QuoteLine("Consumption", "${previewQuote.consumption} m³")
                            QuoteLine("Water Charge", "₱ ${money.format(previewQuote.waterCharge)}")
                            if (previewQuote.previousBalance > 0) {
                                QuoteLine("Prev Balance", "₱ ${money.format(previewQuote.previousBalance)}")
                            }
                            if (previewQuote.surcharge > 0) {
                                QuoteLine("Surcharge", "₱ ${money.format(previewQuote.surcharge)}")
                            }
                            HorizontalDivider()
                            QuoteLine("Total Due", "₱ ${money.format(previewQuote.totalDue)}", bold = true)
                        }
                    }
                }

                if (!errorMessage.isNullOrBlank()) {
                    Text(errorMessage, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
                }
            }
        },
        confirmButton = {
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                OutlinedButton(
                    onClick = { onSave(meterText, periodCovered, false) },
                    enabled = !isBusy && previewQuote != null && periodCovered.isNotBlank()
                ) {
                    Text("Save")
                }
                Button(
                    onClick = { onSave(meterText, periodCovered, true) },
                    enabled = !isBusy && previewQuote != null && periodCovered.isNotBlank()
                ) {
                    Text("Save & Print")
                }
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Cancel")
            }
        }
    )
}

@Composable
private fun QuoteLine(label: String, value: String, bold: Boolean = false) {
    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, fontWeight = if (bold) FontWeight.Bold else FontWeight.Normal)
        Text(value, fontWeight = if (bold) FontWeight.Bold else FontWeight.Medium)
    }
}
