package ph.gov.paete.waterworks.reader.ui

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import dagger.hilt.android.lifecycle.HiltViewModel
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.flatMapLatest
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import ph.gov.paete.waterworks.reader.data.local.AppPreferences
import ph.gov.paete.waterworks.reader.data.local.AreaEntity
import ph.gov.paete.waterworks.reader.data.local.BarangayEntity
import ph.gov.paete.waterworks.reader.data.local.BatchEntity
import ph.gov.paete.waterworks.reader.data.local.CustomerEntity
import ph.gov.paete.waterworks.reader.data.local.PendingReadingEntity
import ph.gov.paete.waterworks.reader.data.repository.WaterworksRepository
import ph.gov.paete.waterworks.reader.domain.BillQuote
import ph.gov.paete.waterworks.reader.printer.BluetoothPrinterManager
import ph.gov.paete.waterworks.reader.printer.EscPosFormatter
import ph.gov.paete.waterworks.reader.printer.PairedPrinterDevice
import ph.gov.paete.waterworks.reader.sync.SyncReadingsWorker
import javax.inject.Inject

enum class CustomerFilterTab { ALL, UNREAD, PENDING, SYNCED, CONFLICT }

data class UiState(
    val isLoggedIn: Boolean = false,
    val isBusy: Boolean = false,
    val statusMessage: String? = null,
    val errorMessage: String? = null,
    val searchQuery: String = "",
    val selectedBarangayId: Long? = null,
    val selectedAreaId: Long? = null,
    val selectedBatchId: Long? = null,
    val filterTab: CustomerFilterTab = CustomerFilterTab.ALL,
    val activeCustomer: CustomerEntity? = null,
    val previewQuote: BillQuote? = null,
    val pairedPrinters: List<PairedPrinterDevice> = emptyList()
)

@OptIn(ExperimentalCoroutinesApi::class)
@HiltViewModel
class MainViewModel @Inject constructor(
    @ApplicationContext private val appContext: Context,
    private val repository: WaterworksRepository,
    private val prefs: AppPreferences,
    private val printerManager: BluetoothPrinterManager
) : ViewModel() {

    private val _uiState = MutableStateFlow(UiState(isLoggedIn = repository.isLoggedIn()))
    val uiState: StateFlow<UiState> = _uiState.asStateFlow()

    val baseUrl: StateFlow<String> = prefs.baseUrlFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "http://10.0.2.2:8080/")
    val readerName: StateFlow<String> = prefs.fullnameFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "")
    val printerMac: StateFlow<String> = prefs.printerMacFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "")
    val printerName: StateFlow<String> = prefs.printerNameFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "No printer selected")
    val paperWidthMm: StateFlow<Int> = prefs.paperWidthMmFlow.stateIn(viewModelScope, SharingStarted.Eagerly, 58)
    val lguHeader: StateFlow<String> = prefs.lguHeaderFlow.stateIn(viewModelScope, SharingStarted.Eagerly, "MUNICIPALITY OF PAETE\nWATERWORKS SYSTEM")
    val lastSyncAt: StateFlow<Long> = prefs.lastSyncAtFlow.stateIn(viewModelScope, SharingStarted.Eagerly, 0L)

    val barangays: StateFlow<List<BarangayEntity>> = repository.observeBarangays()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val areas: StateFlow<List<AreaEntity>> = _uiState
        .flatMapLatest { repository.observeAreas(it.selectedBarangayId) }
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val batches: StateFlow<List<BatchEntity>> = repository.observeBatches()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val allReadings: StateFlow<List<PendingReadingEntity>> = repository.observeAllReadings()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val pendingCount: StateFlow<Int> = repository.observePendingCount()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), 0)

    val conflictCount: StateFlow<Int> = repository.observeConflictCount()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), 0)

    val customers: StateFlow<List<CustomerEntity>> = _uiState
        .flatMapLatest { state ->
            repository.observeCustomers(
                barangayId = state.selectedBarangayId,
                areaId = state.selectedAreaId,
                batchId = state.selectedBatchId,
                query = state.searchQuery
            )
        }
        .combine(allReadings) { list, readings ->
            val tab = _uiState.value.filterTab
            if (tab == CustomerFilterTab.ALL) return@combine list
            val latestByAcct = readings.groupBy { it.accountNumber }.mapValues { it.value.first() }
            list.filter { c ->
                val r = latestByAcct[c.accountNumber]
                when (tab) {
                    CustomerFilterTab.ALL -> true
                    CustomerFilterTab.UNREAD -> r == null
                    CustomerFilterTab.PENDING -> r != null && (r.syncStatus.name == "PENDING" || r.syncStatus.name == "FAILED")
                    CustomerFilterTab.SYNCED -> r != null && r.syncStatus.name == "SYNCED"
                    CustomerFilterTab.CONFLICT -> r != null && r.syncStatus.name == "CONFLICT"
                }
            }
        }
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    fun clearMessages() {
        _uiState.update { it.copy(statusMessage = null, errorMessage = null) }
    }

    fun login(url: String, username: String, password: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, errorMessage = null, statusMessage = null) }
            repository.login(url, username, password).fold(
                onSuccess = {
                    _uiState.update { it.copy(isBusy = false, isLoggedIn = true) }
                    downloadRoute()
                },
                onFailure = { e ->
                    _uiState.update { it.copy(isBusy = false, errorMessage = e.message ?: "Login failed.") }
                }
            )
        }
    }

    fun logout() {
        viewModelScope.launch {
            repository.logout()
            _uiState.update { UiState(isLoggedIn = false) }
        }
    }

    fun downloadRoute() {
        viewModelScope.launch {
            val s = _uiState.value
            _uiState.update { it.copy(isBusy = true, errorMessage = null) }
            repository.downloadBootstrapAndAccounts(
                barangayId = s.selectedBarangayId,
                areaId = s.selectedAreaId,
                batchId = s.selectedBatchId
            ).fold(
                onSuccess = { count ->
                    _uiState.update { it.copy(isBusy = false, statusMessage = "Downloaded $count consumer accounts.") }
                },
                onFailure = { e ->
                    _uiState.update { it.copy(isBusy = false, errorMessage = e.message ?: "Download failed.") }
                }
            )
        }
    }

    fun syncNow() {
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, errorMessage = null) }
            repository.syncPendingReadings().fold(
                onSuccess = { summary ->
                    _uiState.update {
                        it.copy(
                            isBusy = false,
                            statusMessage = "Sync complete: ${summary.synced} synced, ${summary.conflicts} conflicts, ${summary.errors} failed."
                        )
                    }
                },
                onFailure = { e ->
                    SyncReadingsWorker.enqueue(appContext)
                    _uiState.update {
                        it.copy(
                            isBusy = false,
                            errorMessage = "Sync queued for retry (${e.message ?: "offline"})."
                        )
                    }
                }
            )
        }
    }

    fun updateSearch(q: String) = _uiState.update { it.copy(searchQuery = q) }
    fun selectBarangay(id: Long?) = _uiState.update { it.copy(selectedBarangayId = id, selectedAreaId = null) }
    fun selectArea(id: Long?) = _uiState.update { it.copy(selectedAreaId = id) }
    fun selectBatch(id: Long?) = _uiState.update { it.copy(selectedBatchId = id) }
    fun selectFilterTab(tab: CustomerFilterTab) = _uiState.update { it.copy(filterTab = tab) }

    fun openReadingEntry(customer: CustomerEntity) {
        _uiState.update { it.copy(activeCustomer = customer, previewQuote = null, errorMessage = null) }
    }

    fun closeReadingEntry() {
        _uiState.update { it.copy(activeCustomer = null, previewQuote = null) }
    }

    fun computePreview(customer: CustomerEntity, meterText: String) {
        val meter = meterText.toDoubleOrNull()
        if (meter == null) {
            _uiState.update { it.copy(previewQuote = null) }
            return
        }
        viewModelScope.launch {
            repository.previewOfflineBill(customer, meter).fold(
                onSuccess = { quote -> _uiState.update { it.copy(previewQuote = quote, errorMessage = null) } },
                onFailure = { _uiState.update { it.copy(previewQuote = null) } }
            )
        }
    }

    fun saveReading(customer: CustomerEntity, meterText: String, periodCovered: String, andPrint: Boolean) {
        val meter = meterText.toDoubleOrNull()
        if (meter == null) {
            _uiState.update { it.copy(errorMessage = "Enter a valid numeric meter reading.") }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, errorMessage = null) }
            repository.saveOfflineReading(customer, meter, periodCovered).fold(
                onSuccess = { saved ->
                    SyncReadingsWorker.enqueue(appContext)
                    if (andPrint) {
                        printReadingInternal(saved)
                    } else {
                        _uiState.update {
                            it.copy(
                                isBusy = false,
                                activeCustomer = null,
                                previewQuote = null,
                                statusMessage = "Reading saved offline for ${customer.accountNumber}."
                            )
                        }
                    }
                },
                onFailure = { e ->
                    _uiState.update { it.copy(isBusy = false, errorMessage = e.message ?: "Could not save reading.") }
                }
            )
        }
    }

    fun printExistingReading(reading: PendingReadingEntity) {
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, errorMessage = null) }
            printReadingInternal(reading)
        }
    }

    private suspend fun printReadingInternal(reading: PendingReadingEntity) {
        val mac = prefs.printerMacFlow.first()
        val width = prefs.paperWidthMmFlow.first()
        val header = prefs.lguHeaderFlow.first()
        val reader = prefs.fullnameFlow.first()
        val bytes = EscPosFormatter.formatWaterBill(reading, header, reader, width)
        printerManager.printBytes(mac, bytes).fold(
            onSuccess = {
                _uiState.update {
                    it.copy(
                        isBusy = false,
                        activeCustomer = null,
                        previewQuote = null,
                        statusMessage = "Bill printed for ${reading.accountNumber}."
                    )
                }
            },
            onFailure = { e ->
                _uiState.update {
                    it.copy(
                        isBusy = false,
                        activeCustomer = null,
                        previewQuote = null,
                        errorMessage = "Saved offline, but print failed: ${e.message}"
                    )
                }
            }
        )
    }

    fun retryConflict(reading: PendingReadingEntity, newMeterText: String) {
        val meter = newMeterText.toDoubleOrNull() ?: return
        viewModelScope.launch {
            repository.retryReading(reading, meter).fold(
                onSuccess = {
                    SyncReadingsWorker.enqueue(appContext)
                    _uiState.update { it.copy(statusMessage = "Reading updated and queued for sync.") }
                },
                onFailure = { e ->
                    _uiState.update { it.copy(errorMessage = e.message) }
                }
            )
        }
    }

    fun discardReading(clientUuid: String) {
        viewModelScope.launch {
            repository.deleteReading(clientUuid)
            _uiState.update { it.copy(statusMessage = "Pending reading removed.") }
        }
    }

    fun refreshPairedPrinters() {
        printerManager.getPairedDevices().fold(
            onSuccess = { devices -> _uiState.update { it.copy(pairedPrinters = devices, errorMessage = null) } },
            onFailure = { e -> _uiState.update { it.copy(errorMessage = e.message) } }
        )
    }

    fun selectPrinter(device: PairedPrinterDevice) {
        viewModelScope.launch {
            prefs.savePrinter(device.macAddress, device.name)
            _uiState.update { it.copy(statusMessage = "Selected printer: ${device.name}") }
        }
    }

    fun setPaperWidth(widthMm: Int) {
        viewModelScope.launch { prefs.savePaperWidth(widthMm) }
    }

    fun setLguHeader(header: String) {
        viewModelScope.launch { prefs.saveLguHeader(header) }
    }

    fun printTestPage() {
        viewModelScope.launch {
            _uiState.update { it.copy(isBusy = true, errorMessage = null) }
            val mac = prefs.printerMacFlow.first()
            val name = prefs.printerNameFlow.first()
            val width = prefs.paperWidthMmFlow.first()
            val header = prefs.lguHeaderFlow.first()
            val bytes = EscPosFormatter.formatTestPage(header, name, width)
            printerManager.printBytes(mac, bytes).fold(
                onSuccess = { _uiState.update { it.copy(isBusy = false, statusMessage = "Test page printed.") } },
                onFailure = { e -> _uiState.update { it.copy(isBusy = false, errorMessage = "Print failed: ${e.message}") } }
            )
        }
    }
}
