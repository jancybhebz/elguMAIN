package ph.gov.paete.waterworks.reader

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.List
import androidx.compose.material.icons.filled.Print
import androidx.compose.material.icons.filled.Sync
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.hilt.navigation.compose.hiltViewModel
import dagger.hilt.android.AndroidEntryPoint
import ph.gov.paete.waterworks.reader.ui.MainViewModel
import ph.gov.paete.waterworks.reader.ui.screens.LoginScreen
import ph.gov.paete.waterworks.reader.ui.screens.PrinterSettingsScreen
import ph.gov.paete.waterworks.reader.ui.screens.ReadingEntryDialog
import ph.gov.paete.waterworks.reader.ui.screens.RouteListScreen
import ph.gov.paete.waterworks.reader.ui.screens.SyncQueueScreen
import ph.gov.paete.waterworks.reader.ui.theme.WaterworksTheme

@AndroidEntryPoint
class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            WaterworksTheme {
                WaterworksRootScreen()
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun WaterworksRootScreen(viewModel: MainViewModel = hiltViewModel()) {
    val state by viewModel.uiState.collectAsState()
    val baseUrl by viewModel.baseUrl.collectAsState()
    val readerName by viewModel.readerName.collectAsState()
    val printerName by viewModel.printerName.collectAsState()
    val printerMac by viewModel.printerMac.collectAsState()
    val paperWidth by viewModel.paperWidthMm.collectAsState()
    val lguHeader by viewModel.lguHeader.collectAsState()
    val customers by viewModel.customers.collectAsState()
    val readings by viewModel.allReadings.collectAsState()
    val barangays by viewModel.barangays.collectAsState()
    val areas by viewModel.areas.collectAsState()
    val batches by viewModel.batches.collectAsState()
    val pendingCount by viewModel.pendingCount.collectAsState()
    val conflictCount by viewModel.conflictCount.collectAsState()

    val snackbarHostState = remember { SnackbarHostState() }
    var selectedTab by remember { mutableIntStateOf(0) }

    LaunchedEffect(state.statusMessage, state.errorMessage) {
        val msg = state.statusMessage ?: state.errorMessage
        if (!msg.isNullOrBlank() && state.activeCustomer == null) {
            snackbarHostState.showSnackbar(msg)
            viewModel.clearMessages()
        }
    }

    if (!state.isLoggedIn) {
        LoginScreen(
            initialBaseUrl = baseUrl,
            isBusy = state.isBusy,
            errorMessage = state.errorMessage,
            onLogin = viewModel::login
        )
        return
    }

    Scaffold(
        topBar = {
            TopAppBar(title = { Text("Waterworks Meter Reader") })
        },
        snackbarHost = { SnackbarHost(snackbarHostState) },
        bottomBar = {
            NavigationBar {
                NavigationBarItem(
                    selected = selectedTab == 0,
                    onClick = { selectedTab = 0 },
                    icon = { Icon(Icons.Default.List, contentDescription = "Route") },
                    label = { Text("Route") }
                )
                NavigationBarItem(
                    selected = selectedTab == 1,
                    onClick = { selectedTab = 1 },
                    icon = {
                        BadgedBox(badge = {
                            if (pendingCount + conflictCount > 0) {
                                Badge { Text("${pendingCount + conflictCount}") }
                            }
                        }) {
                            Icon(Icons.Default.Sync, contentDescription = "Sync")
                        }
                    },
                    label = { Text("Sync") }
                )
                NavigationBarItem(
                    selected = selectedTab == 2,
                    onClick = { selectedTab = 2 },
                    icon = { Icon(Icons.Default.Print, contentDescription = "Printer") },
                    label = { Text("Printer") }
                )
            }
        }
    ) { innerPadding ->
        androidx.compose.foundation.layout.Box(modifier = Modifier.padding(innerPadding)) {
            when (selectedTab) {
                0 -> RouteListScreen(
                    state = state,
                    customers = customers,
                    readings = readings,
                    barangays = barangays,
                    areas = areas,
                    batches = batches,
                    pendingCount = pendingCount,
                    onSearchChange = viewModel::updateSearch,
                    onSelectBarangay = viewModel::selectBarangay,
                    onSelectArea = viewModel::selectArea,
                    onSelectBatch = viewModel::selectBatch,
                    onSelectTab = viewModel::selectFilterTab,
                    onDownloadRoute = viewModel::downloadRoute,
                    onSyncNow = viewModel::syncNow,
                    onCustomerClick = viewModel::openReadingEntry
                )
                1 -> SyncQueueScreen(
                    readings = readings,
                    pendingCount = pendingCount,
                    conflictCount = conflictCount,
                    isBusy = state.isBusy,
                    onSyncNow = viewModel::syncNow,
                    onPrint = viewModel::printExistingReading,
                    onRetryConflict = viewModel::retryConflict,
                    onDiscard = viewModel::discardReading
                )
                2 -> PrinterSettingsScreen(
                    readerName = readerName,
                    baseUrl = baseUrl,
                    printerName = printerName,
                    printerMac = printerMac,
                    paperWidthMm = paperWidth,
                    lguHeader = lguHeader,
                    pairedPrinters = state.pairedPrinters,
                    isBusy = state.isBusy,
                    onRefreshPrinters = viewModel::refreshPairedPrinters,
                    onSelectPrinter = viewModel::selectPrinter,
                    onSelectPaperWidth = viewModel::setPaperWidth,
                    onSaveHeader = viewModel::setLguHeader,
                    onTestPrint = viewModel::printTestPage,
                    onLogout = viewModel::logout
                )
            }
        }
    }

    state.activeCustomer?.let { customer ->
        ReadingEntryDialog(
            customer = customer,
            previewQuote = state.previewQuote,
            isBusy = state.isBusy,
            errorMessage = state.errorMessage,
            onMeterChanged = { viewModel.computePreview(customer, it) },
            onSave = { meter, period, andPrint ->
                viewModel.saveReading(customer, meter, period, andPrint)
            },
            onDismiss = viewModel::closeReadingEntry
        )
    }
}
