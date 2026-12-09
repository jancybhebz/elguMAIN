package ph.gov.paete.waterworks.reader.printer

import android.Manifest
import android.annotation.SuppressLint
import android.bluetooth.BluetoothAdapter
import android.bluetooth.BluetoothDevice
import android.bluetooth.BluetoothManager
import android.content.Context
import android.content.pm.PackageManager
import android.os.Build
import androidx.core.content.ContextCompat
import dagger.hilt.android.qualifiers.ApplicationContext
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import java.util.UUID
import javax.inject.Inject
import javax.inject.Singleton

data class PairedPrinterDevice(
    val name: String,
    val macAddress: String
)

@Singleton
class BluetoothPrinterManager @Inject constructor(
    @ApplicationContext private val context: Context
) {
    private val sppUuid: UUID = UUID.fromString("00001101-0000-1000-8000-00805F9B34FB")

    private val adapter: BluetoothAdapter?
        get() = (context.getSystemService(Context.BLUETOOTH_SERVICE) as? BluetoothManager)?.adapter

    fun hasBluetoothPermission(): Boolean {
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            ContextCompat.checkSelfPermission(context, Manifest.permission.BLUETOOTH_CONNECT) ==
                PackageManager.PERMISSION_GRANTED
        } else {
            ContextCompat.checkSelfPermission(context, Manifest.permission.BLUETOOTH) ==
                PackageManager.PERMISSION_GRANTED
        }
    }

    @SuppressLint("MissingPermission")
    fun getPairedDevices(): Result<List<PairedPrinterDevice>> = runCatching {
        if (!hasBluetoothPermission()) error("Bluetooth permission is required.")
        val bt = adapter ?: error("Bluetooth is not supported on this device.")
        if (!bt.isEnabled) error("Please enable Bluetooth first.")
        bt.bondedDevices.map { device ->
            PairedPrinterDevice(
                name = device.name ?: "Unknown Printer",
                macAddress = device.address
            )
        }.sortedBy { it.name }
    }

    @SuppressLint("MissingPermission")
    suspend fun printBytes(macAddress: String, payload: ByteArray): Result<Unit> =
        withContext(Dispatchers.IO) {
            runCatching {
                if (macAddress.isBlank()) error("No Bluetooth printer selected. Configure one in Settings.")
                if (!hasBluetoothPermission()) error("Bluetooth permission is required.")
                val bt = adapter ?: error("Bluetooth is not supported on this device.")
                if (!bt.isEnabled) error("Please enable Bluetooth first.")

                val device: BluetoothDevice = bt.getRemoteDevice(macAddress)
                bt.cancelDiscovery()

                device.createRfcommSocketToServiceRecord(sppUuid).use { socket ->
                    socket.connect()
                    socket.outputStream.use { os ->
                        os.write(payload)
                        os.flush()
                    }
                }
            }
        }
}
