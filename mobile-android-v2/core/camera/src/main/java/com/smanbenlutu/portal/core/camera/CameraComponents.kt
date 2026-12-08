package com.smanbenlutu.portal.core.camera

import android.annotation.SuppressLint
import android.content.Context
import android.graphics.Bitmap
import android.location.Location
import android.util.Base64
import android.view.ViewGroup
import androidx.camera.core.CameraSelector
import androidx.camera.core.ExperimentalGetImage
import androidx.camera.core.ImageAnalysis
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
import com.google.mlkit.vision.barcode.BarcodeScanning
import com.google.mlkit.vision.common.InputImage
import com.google.mlkit.vision.face.FaceDetection
import com.google.mlkit.vision.face.FaceDetectorOptions
import kotlinx.coroutines.suspendCancellableCoroutine
import java.io.ByteArrayOutputStream
import java.util.concurrent.Executors
import java.util.concurrent.atomic.AtomicBoolean
import java.util.concurrent.atomic.AtomicReference
import kotlin.coroutines.resume
import kotlin.math.abs

data class FaceVerificationState(
    val faceDetected: Boolean = false,
    val livenessPassed: Boolean = false,
    val statusText: String = "Arahkan wajah ke bingkai kamera",
    val snapshotBase64: String? = null,
)

@OptIn(ExperimentalGetImage::class)
@Composable
fun FaceCameraPreview(
    modifier: Modifier = Modifier,
    onFaceStateChanged: (FaceVerificationState) -> Unit,
) {
    val lifecycleOwner = LocalLifecycleOwner.current
    val executor = remember { Executors.newSingleThreadExecutor() }
    val stickyLiveness = remember { AtomicBoolean(false) }
    val capturedSnapshot = remember { AtomicReference<String?>(null) }
    val faceDetector = remember {
        val opts = FaceDetectorOptions.Builder()
            .setPerformanceMode(FaceDetectorOptions.PERFORMANCE_MODE_FAST)
            .setClassificationMode(FaceDetectorOptions.CLASSIFICATION_MODE_ALL)
            .build()
        FaceDetection.getClient(opts)
    }

    DisposableEffect(Unit) {
        onDispose {
            executor.shutdown()
            faceDetector.close()
        }
    }

    AndroidView(
        modifier = modifier,
        factory = { ctx ->
            val previewView = PreviewView(ctx).apply {
                layoutParams = ViewGroup.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT,
                    ViewGroup.LayoutParams.MATCH_PARENT,
                )
            }
            val providerFuture = ProcessCameraProvider.getInstance(ctx)
            providerFuture.addListener({
                val provider = providerFuture.get()
                val preview = Preview.Builder().build().also {
                    it.surfaceProvider = previewView.surfaceProvider
                }
                val analysis = ImageAnalysis.Builder()
                    .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                    .build()
                    .also { imgAnalysis ->
                        imgAnalysis.setAnalyzer(executor) { proxy ->
                            val mediaImage = proxy.image
                            if (mediaImage != null) {
                                val image = InputImage.fromMediaImage(mediaImage, proxy.imageInfo.rotationDegrees)
                                faceDetector.process(image)
                                    .addOnSuccessListener { faces ->
                                        val primary = faces.firstOrNull()
                                        if (primary == null) {
                                            onFaceStateChanged(
                                                FaceVerificationState(
                                                    faceDetected = false,
                                                    livenessPassed = stickyLiveness.get(),
                                                    statusText = "Wajah belum terdeteksi",
                                                    snapshotBase64 = capturedSnapshot.get(),
                                                )
                                            )
                                        } else {
                                            val leftEye = primary.leftEyeOpenProbability ?: 1f
                                            val rightEye = primary.rightEyeOpenProbability ?: 1f
                                            val headTurn = abs(primary.headEulerAngleY) > 5f
                                            val aliveNow = (leftEye < 0.50f || rightEye < 0.50f) ||
                                                headTurn ||
                                                (primary.smilingProbability ?: 0f) > 0.30f
                                            if (aliveNow) {
                                                stickyLiveness.set(true)
                                            }
                                            val isAlive = stickyLiveness.get()
                                            if (isAlive && capturedSnapshot.get() == null) {
                                                runCatching {
                                                    val bmp = proxy.toBitmap()
                                                    val scaled = Bitmap.createScaledBitmap(bmp, 480, (bmp.height * 480 / bmp.width.coerceAtLeast(1)).coerceAtLeast(320), true)
                                                    val baos = ByteArrayOutputStream()
                                                    scaled.compress(Bitmap.CompressFormat.JPEG, 78, baos)
                                                    val b64 = "data:image/jpeg;base64," + Base64.encodeToString(baos.toByteArray(), Base64.NO_WRAP)
                                                    capturedSnapshot.set(b64)
                                                }
                                            }
                                            onFaceStateChanged(
                                                FaceVerificationState(
                                                    faceDetected = true,
                                                    livenessPassed = isAlive,
                                                    statusText = if (isAlive) "Wajah Terverifikasi" else "Kedipkan mata atau gerakkan kepala sedikit",
                                                    snapshotBase64 = capturedSnapshot.get(),
                                                )
                                            )
                                        }
                                    }
                                    .addOnCompleteListener { proxy.close() }
                            } else {
                                proxy.close()
                            }
                        }
                    }
                runCatching {
                    provider.unbindAll()
                    provider.bindToLifecycle(
                        lifecycleOwner,
                        CameraSelector.DEFAULT_FRONT_CAMERA,
                        preview,
                        analysis,
                    )
                }
            }, ContextCompat.getMainExecutor(ctx))
            previewView
        }
    )
}

@OptIn(ExperimentalGetImage::class)
@Composable
fun BarcodeCameraPreview(
    modifier: Modifier = Modifier,
    onBarcodeScanned: (String) -> Unit,
) {
    val lifecycleOwner = LocalLifecycleOwner.current
    val executor = remember { Executors.newSingleThreadExecutor() }
    val scanner = remember { BarcodeScanning.getClient() }

    DisposableEffect(Unit) {
        onDispose {
            executor.shutdown()
            scanner.close()
        }
    }

    AndroidView(
        modifier = modifier,
        factory = { ctx ->
            val previewView = PreviewView(ctx).apply {
                layoutParams = ViewGroup.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT,
                    ViewGroup.LayoutParams.MATCH_PARENT,
                )
            }
            val providerFuture = ProcessCameraProvider.getInstance(ctx)
            providerFuture.addListener({
                val provider = providerFuture.get()
                val preview = Preview.Builder().build().also {
                    it.surfaceProvider = previewView.surfaceProvider
                }
                val analysis = ImageAnalysis.Builder()
                    .setBackpressureStrategy(ImageAnalysis.STRATEGY_KEEP_ONLY_LATEST)
                    .build()
                    .also { imgAnalysis ->
                        imgAnalysis.setAnalyzer(executor) { proxy ->
                            val mediaImage = proxy.image
                            if (mediaImage != null) {
                                val image = InputImage.fromMediaImage(mediaImage, proxy.imageInfo.rotationDegrees)
                                scanner.process(image)
                                    .addOnSuccessListener { codes ->
                                        codes.firstOrNull()?.rawValue?.let(onBarcodeScanned)
                                    }
                                    .addOnCompleteListener { proxy.close() }
                            } else {
                                proxy.close()
                            }
                        }
                    }
                runCatching {
                    provider.unbindAll()
                    provider.bindToLifecycle(
                        lifecycleOwner,
                        CameraSelector.DEFAULT_BACK_CAMERA,
                        preview,
                        analysis,
                    )
                }
            }, ContextCompat.getMainExecutor(ctx))
            previewView
        }
    )
}

object LocationFetcher {
    @SuppressLint("MissingPermission")
    suspend fun getCurrentLocation(context: Context): Location? = suspendCancellableCoroutine { cont ->
        val client = LocationServices.getFusedLocationProviderClient(context)
        client.getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, null)
            .addOnSuccessListener { loc ->
                if (cont.isActive) cont.resume(loc)
            }
            .addOnFailureListener {
                if (cont.isActive) cont.resume(null)
            }
    }
}
