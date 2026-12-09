package ph.gov.paete.waterworks.reader.ui.screens

import android.Manifest
import android.os.Build
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.clickable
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
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.FilterChip
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import ph.gov.paete.waterworks.reader.printer.PairedPrinterDevice

@Composable
fun PrinterSettingsScreen(
    readerName: String,
    baseUrl: String,
    printerName: String,
    printerMac: String,
    paperWidthMm: Int,
    lguHeader: String,
    pairedPrinters: List<PairedPrinterDevice>,
    isBusy: Boolean,
    onRefreshPrinters: () -> Unit,
    onSelectPrinter: (PairedPrinterDevice) -> Unit,
    onSelectPaperWidth: (Int) -> Unit,
    onSaveHeader: (String) -> Unit,
    onTestPrint: () -> Unit,
    onLogout: () -> Unit
) {
    var headerText by remember(lguHeader) { mutableStateOf(lguHeader) }

    val btPermLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.RequestMultiplePermissions()
    ) { granted ->
        if (granted.values.all { it }) {
            onRefreshPrinters()
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(12.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        Text("Printer & Account Settings", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold)
        Text("Reader: $readerName • Server: $baseUrl", style = MaterialTheme.typography.bodySmall)

        Card(modifier = Modifier.fillMaxWidth()) {
            Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Thermal Printer (ESC/POS)", fontWeight = FontWeight.Bold)
                Text("Selected: $printerName ${if (printerMac.isNotBlank()) "($printerMac)" else ""}", style = MaterialTheme.typography.bodySmall)

                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    FilterChip(
                        selected = paperWidthMm == 58,
                        onClick = { onSelectPaperWidth(58) },
                        label = { Text("58mm (32 cols)") }
                    )
                    FilterChip(
                        selected = paperWidthMm == 80,
                        onClick = { onSelectPaperWidth(80) },
                        label = { Text("80mm (48 cols)") }
                    )
                }

                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedButton(onClick = {
                        val perms = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                            arrayOf(Manifest.permission.BLUETOOTH_CONNECT, Manifest.permission.BLUETOOTH_SCAN)
                        } else {
                            arrayOf(Manifest.permission.BLUETOOTH, Manifest.permission.ACCESS_FINE_LOCATION)
                        }
                        btPermLauncher.launch(perms)
                    }) {
                        Text("Load Paired Printers")
                    }
                    Button(onClick = onTestPrint, enabled = !isBusy && printerMac.isNotBlank()) {
                        Text("Test Print")
                    }
                }

                if (pairedPrinters.isNotEmpty()) {
                    HorizontalDivider()
                    LazyColumn(modifier = Modifier.height(140.dp)) {
                        items(pairedPrinters, key = { it.macAddress }) { device ->
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .clickable { onSelectPrinter(device) }
                                    .padding(vertical = 8.dp),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Text(device.name, fontWeight = FontWeight.Medium)
                                Text(device.macAddress, style = MaterialTheme.typography.bodySmall)
                            }
                        }
                    }
                }
            }
        }

        OutlinedTextField(
            value = headerText,
            onValueChange = { headerText = it },
            label = { Text("Receipt Header") },
            minLines = 2,
            modifier = Modifier.fillMaxWidth()
        )
        OutlinedButton(onClick = { onSaveHeader(headerText) }) {
            Text("Save Receipt Header")
        }

        Spacer(modifier = Modifier.weight(1f))
        Button(
            onClick = onLogout,
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error),
            modifier = Modifier.fillMaxWidth()
        ) {
            Text("Sign Out")
        }
    }
}
