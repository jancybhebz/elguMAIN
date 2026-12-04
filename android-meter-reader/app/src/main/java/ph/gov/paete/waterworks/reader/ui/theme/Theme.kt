package ph.gov.paete.waterworks.reader.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

private val WaterworksLightColors = lightColorScheme(
    primary = Color(0xFF0B5FA5),
    onPrimary = Color.White,
    primaryContainer = Color(0xFFD6E8FF),
    onPrimaryContainer = Color(0xFF001D36),
    secondary = Color(0xFF0E7490),
    onSecondary = Color.White,
    secondaryContainer = Color(0xFFCFFAFE),
    background = Color(0xFFF6F8FB),
    surface = Color.White,
    error = Color(0xFFB91C1C)
)

@Composable
fun WaterworksTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = WaterworksLightColors,
        content = content
    )
}
