package ph.gov.paete.waterworks.reader.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CloudDownload
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.Sync
import androidx.compose.material3.AssistChip
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import ph.gov.paete.waterworks.reader.data.local.AreaEntity
import ph.gov.paete.waterworks.reader.data.local.BarangayEntity
import ph.gov.paete.waterworks.reader.data.local.BatchEntity
import ph.gov.paete.waterworks.reader.data.local.CustomerEntity
import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import ph.gov.paete.waterworks.reader.data.local.SyncStatus
import ph.gov.paete.waterworks.reader.ui.CustomerFilterTab
import ph.gov.paete.waterworks.reader.ui.UiState

@Composable
fun RouteListScreen(
    state: UiState,
    customers: List<CustomerEntity>,
    readings: List<PendingReadingEntity>,
    barangays: List<BarangayEntity>,
    areas: List<AreaEntity>,
    batches: List<BatchEntity>,
    pendingCount: Int,
    onSearchChange: (String) -> Unit,
    onSelectBarangay: (Long?) -> Unit,
    onSelectArea: (Long?) -> Unit,
    onSelectBatch: (Long?) -> Unit,
    onSelectTab: (CustomerFilterTab) -> Unit,
    onDownloadRoute: () -> Unit,
    onSyncNow: () -> Unit,
    onCustomerClick: (CustomerEntity) -> Unit
) {
    val latestByAcct = remember(readings) {
        readings.groupBy { it.accountNumber }.mapValues { it.value.first() }
    }

    Column(modifier = Modifier.fillMaxSize().padding(12.dp)) {
        if (state.isBusy) {
            LinearProgressIndicator(modifier = Modifier.fillMaxWidth())
            Spacer(modifier = Modifier.height(8.dp))
        }

        // Route Filter Row: Barangay, Area, Batch + Download / Sync buttons
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            SelectorChip(
                label = barangays.firstOrNull { it.id == state.selectedBarangayId }?.name ?: "All Barangays",
                items = listOf(null to "All Barangays") + barangays.map { it.id to it.name },
                onSelect = onSelectBarangay,
                modifier = Modifier.weight(1f)
            )
            SelectorChip(
                label = areas.firstOrNull { it.id == state.selectedAreaId }?.name ?: "All Areas",
                items = listOf(null to "All Areas") + areas.map { it.id to it.name },
                onSelect = onSelectArea,
                modifier = Modifier.weight(1f)
            )
            IconButton(onClick = onDownloadRoute, enabled = !state.isBusy) {
                Icon(Icons.Default.CloudDownload, contentDescription = "Download Route")
            }
            IconButton(onClick = onSyncNow, enabled = !state.isBusy) {
                Icon(Icons.Default.Sync, contentDescription = "Sync Now ($pendingCount pending)")
            }
        }

        if (batches.isNotEmpty()) {
            Spacer(modifier = Modifier.height(4.dp))
            SelectorChip(
                label = batches.firstOrNull { it.id == state.selectedBatchId }?.let {
                    "Batch #${it.id} (${it.cycleFrom} to ${it.cycleTo})"
                } ?: "All Active Accounts (No Batch Filter)",
                items = listOf(null to "All Active Accounts (No Batch Filter)") + batches.map {
                    it.id to "Batch #${it.id}: ${it.cycleFrom} - ${it.cycleTo}"
                },
                onSelect = onSelectBatch,
                modifier = Modifier.fillMaxWidth()
            )
        }

        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = state.searchQuery,
            onValueChange = onSearchChange,
            leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
            placeholder = { Text("Search account no., meter no., or name") },
            singleLine = true,
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(8.dp))
        Row(
            modifier = Modifier.horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            CustomerFilterTab.entries.forEach { tab ->
                FilterChip(
                    selected = state.filterTab == tab,
                    onClick = { onSelectTab(tab) },
                    label = { Text(tab.name.lowercase().replaceFirstChar { it.uppercase() }) }
                )
            }
        }

        Spacer(modifier = Modifier.height(8.dp))
        if (customers.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Text("No accounts cached for this filter.")
                    Spacer(modifier = Modifier.height(8.dp))
                    OutlinedButton(onClick = onDownloadRoute) {
                        Text("Download Route")
                    }
                }
            }
        } else {
            LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                items(customers, key = { it.accountNumber }) { customer ->
                    val latest = latestByAcct[customer.accountNumber]
                    CustomerRowCard(
                        customer = customer,
                        latestReading = latest,
                        onClick = { onCustomerClick(customer) }
                    )
                }
            }
        }
    }
}

@Composable
private fun SelectorChip(
    label: String,
    items: List<Pair<Long?, String>>,
    onSelect: (Long?) -> Unit,
    modifier: Modifier = Modifier
) {
    var expanded by remember { mutableStateOf(false) }
    Box(modifier = modifier) {
        AssistChip(
            onClick = { expanded = true },
            label = { Text(label, maxLines = 1) },
            modifier = Modifier.fillMaxWidth()
        )
        DropdownMenu(expanded = expanded, onDismissRequest = { expanded = false }) {
            items.forEach { (id, title) ->
                DropdownMenuItem(
                    text = { Text(title) },
                    onClick = {
                        expanded = false
                        onSelect(id)
                    }
                )
            }
        }
    }
}

@Composable
private fun CustomerRowCard(
    customer: CustomerEntity,
    latestReading: PendingReadingEntity?,
    onClick: () -> Unit
) {
    val badgeColor = when (latestReading?.syncStatus) {
        SyncStatus.SYNCED -> Color(0xFF15803D)
        SyncStatus.PENDING, SyncStatus.SYNCING -> Color(0xFFB45309)
        SyncStatus.CONFLICT, SyncStatus.FAILED -> Color(0xFFB91C1C)
        null -> Color(0xFF64748B)
    }
    val badgeText = latestReading?.syncStatus?.name ?: "UNREAD"

    Card(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
    ) {
        Column(modifier = Modifier.padding(12.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = customer.accountNumber,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.primary
                )
                Text(
                    text = badgeText,
                    style = MaterialTheme.typography.labelSmall,
                    fontWeight = FontWeight.Bold,
                    color = badgeColor
                )
            }
            Text(text = customer.fullName, style = MaterialTheme.typography.titleMedium)
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Text(
                    text = "${customer.barangayName} • ${customer.areaName}",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.width(8.dp))
                Text(
                    text = "Prev: ${customer.previousReading} m³",
                    style = MaterialTheme.typography.bodySmall,
                    fontWeight = FontWeight.Medium
                )
            }
            if (!customer.meterNumber.isNullOrBlank()) {
                Text(
                    text = "Meter: ${customer.meterNumber} (${customer.connectionType})",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}
