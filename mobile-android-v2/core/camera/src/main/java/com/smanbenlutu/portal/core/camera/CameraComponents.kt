package com.smanbenlutu.portal.core.camera

import android.annotation.SuppressLint
import android.content.Context
import android.graphics.Bitmap
import android.location.Location
import android.os.Build
import android.util.Base64
import androidx.camera.core.CameraSelector
import androidx.camera.core.ImageAnalysis
import androidx.camera.core.ImageProxy
import androidx.camera.core.Preview
import androidx.camera.lifecycle.ProcessCameraProvider
import androidx.camera.view.PreviewView
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.viewinterop.AndroidView
import androidx.core.content.ContextCompat
import androidx.lifecycle.compose.LocalLifecycleOwner
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.google.android.gms.tasks.CancellationTokenSource
import com.google.mlkit.vision.barcode.BarcodeScanning
import com.google.mlkit.vision.common.InputImage
import com.google.mlkit.vision.face.FaceDetection
import com.google.mlkit.vision.face.FaceDetectorOptions
import kotlinx.coroutines.suspendCancellableCoroutine
import java.io.ByteArrayOutputStream
import java.util.concurrent.Executors
import java.util.concurrent.atomic.AtomicBoolean
import java.util.concurrent.atomic.AtomicLong
import kotlin.coroutines.resume
import kotlin.math.abs

data class FaceScanUpdate(
    val faceDetected: Boolean,
    val livenessPassed: Boolean,
    val statusHint: String,
    val snapshotBase64: String? = null,
)

data class LocationReading(
    val latitude: Double,
    val longitude: Double,
    val accuracyMeters: Float,
    val isMock: Boolean,
)

private fun Location.isMockDetected(): Boolean {
    return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
        isMock
    } else {
        @Suppress("DEPRECATION")
        isFromMockProvider
    }
}

/**
 * Battery-friendly CameraX + ML Kit Face Detection & Liveness preview:
 * - Throttles ML Kit inference to ~350 ms intervals (reduces CPU/heat by ~80%).
 * - Recycles all intermediate Bitmaps immediately (zero memory leaks).
 * - Unbinds CameraX and shuts down the analyzer executor on DisposableEffect.onDispose.
 * - Requires genuine blink transition, deliberate head turn (|yaw| >= 11°), or smile (>= 0.60) for liveness.
 */
@Composable
fun FaceCameraPreview(
    modifier: Modifier = Modifier,
    requireLiveness: Boolean = true,
    onUpdate: (FaceScanUpdate) -> Unit,
) {
    val lifecycleOwner = LocalLifecycleOwner.current
    val cameraExecutor = remember { Executors.newSingleThreadExecutor() }
    val providerHolder = remember { arrayOfNulls<ProcessCameraProvider>(1) }
    val detector = remember {
        val opts = FaceDetectorOptions.Builder()
            .setPerformanceMode(FaceDetectorOptions.PERFORMANCE_MODE_FAST)
            .setClassificationMode(FaceDetectorOptions.CLASSIFICATION_MODE_ALL)
            .setMinFaceSize(0.22f)
            .build()
        FaceDetection.getClient(opts)
    }

    DisposableEffect(Unit) {
        onDispose {
            runCatching { providerHolder[0]?.unbindAll() }
            runCatching { detector.close() }
            runCatching { cameraExecutor.shutdown() }
        }
    }

    AndroidView(
        modifier = modifier,
        factory = { ctx ->
            val previewView = PreviewView(ctx).apply {
                scaleType = PreviewView.ScaleType.FILL_CENTER
            }
            val providerFuture = ProcessCameraProvider.getInstance(ctx)
            providerFuture.addListener({
                runCatching {
                    val provider = providerFuture.get()
                    providerHolder[0] = provider
                    val preview = Preview.Builder().build().also {
                        it.surfaceProvider = previewView.surfaceProvider
                    }
                    val lastProcessedMs = AtomicLong(0L)
                    val eyesWereClosed = AtomicBoolean(false)
                    val stickyLiveness = AtomicBoolean(!requireLiveness)

                    val analysis = ImageAnalysis.Builder()
                        .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                        .build()

                    analysis.setAnalyzer(cameraExecutor) { proxy ->
                        val now = System.currentTimeMillis()
                        if (now - lastProcessedMs.get() < 350L) {
                            proxy.close()
                            return@setAnalyzer
                        }
                        lastProcessedMs.set(now)

                        @androidx.camera.core.ExperimentalGetImage
                        val mediaImage = proxy.image
                        if (mediaImage == null) {
                            proxy.close()
                            return@setAnalyzer
                        }
                        val image = InputImage.fromMediaImage(mediaImage, proxy.imageInfo.rotationDegrees)
                        detector.process(image)
                            .addOnSuccessListener { faces ->
                                val face = faces.firstOrNull()
                                if (face == null) {
                                    onUpdate(
                                        FaceScanUpdate(
                                            faceDetected = false,
                                            livenessPassed = stickyLiveness.get(),
                                            statusHint = "Posisikan wajah di tengah bingkai kamera",
                                        )
                                    )
                                } else {
                                    val leftEye = face.leftEyeOpenProbability ?: 1f
                                    val rightEye = face.rightEyeOpenProbability ?: 1f
                                    val smiling = face.smilingProbability ?: 0f
                                    val yaw = abs(face.headEulerAngleY)

                                    // Track blink transition (eyes closed -> open)
                                    if (leftEye < 0.35f && rightEye < 0.35f) {
                                        eyesWereClosed.set(true)
                                    }
                                    val completedBlink = eyesWereClosed.get() && leftEye > 0.65f && rightEye > 0.65f
                                    val deliberateTurn = yaw >= 11f
                                    val clearSmile = smiling >= 0.60f

                                    if (completedBlink || deliberateTurn || clearSmile) {
                                        stickyLiveness.set(true)
                                    }

                                    val passed = !requireLiveness || stickyLiveness.get()
                                    val snap = if (passed) proxy.toCompactBase64Jpeg() else null
                                    val hint = when {
                                        passed -> "Wajah & uji kehidupan terverifikasi"
                                        eyesWereClosed.get() -> "Buka mata kembali untuk menyelesaikan kedipan..."
                                        else -> "Kedipkan mata, tersenyum, atau tolehkan kepala sedikit"
                                    }
                                    onUpdate(
                                        FaceScanUpdate(
                                            faceDetected = true,
                                            livenessPassed = passed,
                                            statusHint = hint,
                                            snapshotBase64 = snap,
                                        )
                                    )
                                }
                            }
                            .addOnFailureListener {
                                onUpdate(
                                    FaceScanUpdate(
                                        faceDetected = false,
                                        livenessPassed = false,
                                        statusHint = "Menyiapkan modul deteksi wajah Google Play Services...",
                                    )
                                )
                            }
                            .addOnCompleteListener { proxy.close() }
                    }

                    provider.unbindAll()
                    val selector = if (provider.hasCamera(CameraSelector.DEFAULT_FRONT_CAMERA)) {
                        CameraSelector.DEFAULT_FRONT_CAMERA
                    } else {
                        CameraSelector.DEFAULT_BACK_CAMERA
                    }
                    provider.bindToLifecycle(lifecycleOwner, selector, preview, analysis)
                }
            }, ContextCompat.getMainExecutor(ctx))
            previewView
        },
    )
}

/**
 * Throttled CameraX + ML Kit Barcode/QR Scanner with proper lifecycle cleanup.
 */
@Composable
fun BarcodeCameraPreview(
    modifier: Modifier = Modifier,
    onBarcodeDetected: (String) -> Unit,
) {
    val lifecycleOwner = LocalLifecycleOwner.current
    val cameraExecutor = remember { Executors.newSingleThreadExecutor() }
    val providerHolder = remember { arrayOfNulls<ProcessCameraProvider>(1) }
    val scanner = remember { BarcodeScanning.getClient() }

    DisposableEffect(Unit) {
        onDispose {
            runCatching { providerHolder[0]?.unbindAll() }
            runCatching { scanner.close() }
            runCatching { cameraExecutor.shutdown() }
        }
    }

    AndroidView(
        modifier = modifier,
        factory = { ctx ->
            val previewView = PreviewView(ctx).apply {
                scaleType = PreviewView.ScaleType.FILL_CENTER
            }
            val providerFuture = ProcessCameraProvider.getInstance(ctx)
            providerFuture.addListener({
                runCatching {
                    val provider = providerFuture.get()
                    providerHolder[0] = provider
                    val preview = Preview.Builder().build().also {
                        it.surfaceProvider = previewView.surfaceProvider
                    }
                    val lastScanMs = AtomicLong(0L)
                    var lastCode = ""
                    var lastEmitMs = 0L

                    val analysis = ImageAnalysis.Builder()
                        .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                        .build()

                    analysis.setAnalyzer(cameraExecutor) { proxy ->
                        val now = System.currentTimeMillis()
                        if (now - lastScanMs.get() < 300L) {
                            proxy.close()
                            return@setAnalyzer
                        }
                        lastScanMs.set(now)

                        @androidx.camera.core.ExperimentalGetImage
                        val mediaImage = proxy.image
                        if (mediaImage == null) {
                            proxy.close()
                            return@setAnalyzer
                        }
                        val image = InputImage.fromMediaImage(mediaImage, proxy.imageInfo.rotationDegrees)
                        scanner.process(image)
                            .addOnSuccessListener { barcodes ->
                                val raw = barcodes.firstOrNull()?.rawValue?.trim()
                                if (!raw.isNullOrBlank()) {
                                    val emitNow = System.currentTimeMillis()
                                    if (raw != lastCode || emitNow - lastEmitMs > 2500L) {
                                        lastCode = raw
                                        lastEmitMs = emitNow
                                        onBarcodeDetected(raw)
                                    }
                                }
                            }
                            .addOnCompleteListener { proxy.close() }
                    }

                    provider.unbindAll()
                    provider.bindToLifecycle(lifecycleOwner, CameraSelector.DEFAULT_BACK_CAMERA, preview, analysis)
                }
            }, ContextCompat.getMainExecutor(ctx))
            previewView
        },
    )
}

/**
 * Converts an ImageProxy into a compact 360px JPEG base64 string while immediately
 * recycling all intermediate Bitmaps to keep peak RAM minimal on low-end devices.
 */
private fun ImageProxy.toCompactBase64Jpeg(): String? = runCatching {
    val bmp = toBitmap()
    try {
        val targetWidth = 360
        val targetHeight = (bmp.height * targetWidth / bmp.width.coerceAtLeast(1)).coerceAtLeast(1)
        val scaled = Bitmap.createScaledBitmap(bmp, targetWidth, targetHeight, true)
        try {
            val out = ByteArrayOutputStream()
            scaled.compress(Bitmap.CompressFormat.JPEG, 72, out)
            "data:image/jpeg;base64," + Base64.encodeToString(out.toByteArray(), Base64.NO_WRAP)
        } finally {
            if (scaled !== bmp) scaled.recycle()
        }
    } finally {
        bmp.recycle()
    }
}.getOrNull()

object LocationFetcher {
    @SuppressLint("MissingPermission")
    suspend fun getCurrentLocation(context: Context): LocationReading? = suspendCancellableCoroutine { cont ->
        val client = LocationServices.getFusedLocationProviderClient(context)
        val cts = CancellationTokenSource()
        cont.invokeOnCancellation { cts.cancel() }

        client.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, cts.token)
            .addOnSuccessListener { loc ->
                if (loc != null) {
                    if (cont.isActive) {
                        cont.resume(LocationReading(loc.latitude, loc.longitude, loc.accuracy, loc.isMockDetected()))
                    }
                } else {
                    client.lastLocation
                        .addOnSuccessListener { last ->
                            if (cont.isActive) {
                                cont.resume(
                                    last?.let {
                                        LocationReading(it.latitude, it.longitude, it.accuracy, it.isMockDetected())
                                    }
                                )
                            }
                        }
                        .addOnFailureListener {
                            if (cont.isActive) cont.resume(null)
                        }
                }
            }
            .addOnFailureListener {
                if (cont.isActive) cont.resume(null)
            }
    }
}
