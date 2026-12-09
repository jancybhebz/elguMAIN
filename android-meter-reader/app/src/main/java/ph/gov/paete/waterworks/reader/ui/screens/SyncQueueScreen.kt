package ph.gov.paete.waterworks.reader.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.Card
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import ph.gov.paete.waterworks.reader.data.local.SyncStatus

@Composable
fun SyncQueueScreen(
    readings: List<PendingReadingEntity>,
    pendingCount: Int,
    conflictCount: Int,
    isBusy: Boolean,
    onSyncNow: () -> Unit,
    onPrint: (PendingReadingEntity) -> Unit,
    onRetryConflict: (PendingReadingEntity, String) -> Unit,
    onDiscard: (String) -> Unit
) {
    var editingReading by remember { mutableStateOf<PendingReadingEntity?>(null) }

    Column(modifier = Modifier.fillMaxSize().padding(12.dp)) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column {
                Text("Sync Queue", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
                Text(
                    "Pending: $pendingCount • Conflicts: $conflictCount",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Button(onClick = onSyncNow, enabled = !isBusy && pendingCount > 0) {
                Text("Sync Now")
            }
        }

        Spacer(modifier = Modifier.height(10.dp))
        LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            items(readings, key = { it.clientUuid }) { item ->
                val statusColor = when (item.syncStatus) {
                    SyncStatus.SYNCED -> Color(0xFF15803D)
                    SyncStatus.PENDING, SyncStatus.SYNCING -> Color(0xFFB45309)
                    SyncStatus.CONFLICT, SyncStatus.FAILED -> Color(0xFFB91C1C)
                }
                Card(modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${item.accountNumber} — ${item.consumerName}", fontWeight = FontWeight.Bold)
                            Text(item.syncStatus.name, color = statusColor, style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold)
                        }
                        Text(
                            "Read: ${item.readingMeter} m³ (${item.consumption} m³) • Total: ₱ ${item.estimatedTotal}",
                            style = MaterialTheme.typography.bodySmall
                        )
                        if (!item.serverBillingNumber.isNullOrBlank()) {
                            Text("Bill No: ${item.serverBillingNumber}", style = MaterialTheme.typography.bodySmall)
                        }
                        if (!item.errorMessage.isNullOrBlank()) {
                            Text(item.errorMessage, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
                        }
                        Spacer(modifier = Modifier.height(6.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            OutlinedButton(onClick = { onPrint(item) }) {
                                Text("Reprint")
                            }
                            if (item.syncStatus == SyncStatus.CONFLICT || item.syncStatus == SyncStatus.FAILED) {
                                OutlinedButton(onClick = { editingReading = item }) {
                                    Text("Edit & Retry")
                                }
                                TextButton(onClick = { onDiscard(item.clientUuid) }) {
                                    Text("Discard", color = MaterialTheme.colorScheme.error)
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    editingReading?.let { target ->
        var newMeter by remember(target.clientUuid) { mutableStateOf(target.readingMeter.toString()) }
        AlertDialog(
            onDismissRequest = { editingReading = null },
            title = { Text("Update Reading (${target.accountNumber})") },
            text = {
                Column {
                    Text("Previous reading: ${target.previousReading} m³")
                    Spacer(modifier = Modifier.height(8.dp))
                    OutlinedTextField(
                        value = newMeter,
                        onValueChange = { newMeter = it },
                        label = { Text("Corrected Meter Reading") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
                        singleLine = true
                    )
                }
            },
            confirmButton = {
                Button(onClick = {
                    onRetryConflict(target, newMeter)
                    editingReading = null
                }) {
                    Text("Queue Retry")
                }
            },
            dismissButton = {
                TextButton(onClick = { editingReading = null }) {
                    Text("Cancel")
                }
            }
        )
    }
}
