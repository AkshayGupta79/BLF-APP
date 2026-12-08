package com.blf.app

import android.content.ClipData
import android.content.ContentValues
import android.content.Intent
import android.media.MediaScannerConnection
import android.net.Uri
import android.os.Build
import android.os.Environment
import android.provider.MediaStore
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File
import java.io.FileOutputStream
import java.io.OutputStream

class MainActivity : FlutterActivity() {
    private val CHANNEL = "com.blf.app/media_store"

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, CHANNEL).setMethodCallHandler { call, result ->
            when (call.method) {
                "saveImageToGallery" -> {
                    val bytes = call.argument<ByteArray>("bytes")
                    val fileName = call.argument<String>("fileName") ?: "BLF_Slip_${System.currentTimeMillis()}.png"

                    if (bytes != null) {
                        val savedPath = saveImageToDownloads(bytes, fileName)
                        if (savedPath != null) {
                            result.success(savedPath)
                        } else {
                            result.error("SAVE_FAILED", "Could not save image to Downloads", null)
                        }
                    } else {
                        result.error("INVALID_BYTES", "Image bytes were null", null)
                    }
                }
                "shareImage" -> {
                    val filePath = call.argument<String>("filePath")
                    val text = call.argument<String>("text") ?: ""

                    if (filePath != null) {
                        val shared = shareImageToWhatsApp(filePath, text)
                        result.success(shared)
                    } else {
                        result.error("INVALID_PATH", "File path was null", null)
                    }
                }
                else -> {
                    result.notImplemented()
                }
            }
        }
    }

    private fun saveImageToDownloads(bytes: ByteArray, fileName: String): String? {
        val resolver = contentResolver
        var cacheFilePath: String? = null

        // Always write a shareable copy in app cacheDir so FileProvider works reliably on Android 10-15
        try {
            val shareDir = File(cacheDir, "slips")
            if (!shareDir.exists()) {
                shareDir.mkdirs()
            }
            val cacheFile = File(shareDir, fileName)
            FileOutputStream(cacheFile).use { it.write(bytes) }
            cacheFilePath = cacheFile.absolutePath
        } catch (e: Exception) {
            e.printStackTrace()
        }

        // 1. Android 10+ (API 29+) MediaStore.Downloads API
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            try {
                val contentValues = ContentValues().apply {
                    put(MediaStore.MediaColumns.DISPLAY_NAME, fileName)
                    put(MediaStore.MediaColumns.MIME_TYPE, "image/png")
                    put(MediaStore.MediaColumns.RELATIVE_PATH, Environment.DIRECTORY_DOWNLOADS)
                    put(MediaStore.MediaColumns.IS_PENDING, 1)
                }

                val downloadsUri = MediaStore.Downloads.getContentUri(MediaStore.VOLUME_EXTERNAL_PRIMARY)
                val uri: Uri? = resolver.insert(downloadsUri, contentValues)

                if (uri != null) {
                    val outputStream: OutputStream? = resolver.openOutputStream(uri)
                    outputStream?.use { it.write(bytes) }

                    contentValues.clear()
                    contentValues.put(MediaStore.MediaColumns.IS_PENDING, 0)
                    resolver.update(uri, contentValues, null, null)

                    // Return cacheFilePath first if available so FileProvider sharing never hits EACCES
                    return cacheFilePath ?: getRealPathFromURI(uri)
                }
            } catch (e: Exception) {
                e.printStackTrace()
            }
        }

        // 2. Direct File write to Public Downloads folder (Android 9 and lower fallback)
        return fileFromPublicDownloads(fileName, bytes) ?: cacheFilePath
    }

    private fun fileFromPublicDownloads(fileName: String, bytes: ByteArray): String? {
        try {
            val downloadsDir = Environment.getExternalStoragePublicDirectory(Environment.DIRECTORY_DOWNLOADS)
            if (!downloadsDir.exists()) {
                downloadsDir.mkdirs()
            }
            val file = File(downloadsDir, fileName)
            FileOutputStream(file).use { it.write(bytes) }

            // Trigger MediaScanner so file is indexed immediately
            MediaScannerConnection.scanFile(context, arrayOf(file.absolutePath), arrayOf("image/png"), null)

            return file.absolutePath
        } catch (e: Exception) {
            e.printStackTrace()
        }
        return null
    }

    private fun getRealPathFromURI(contentUri: Uri): String? {
        try {
            val proj = arrayOf(MediaStore.MediaColumns.DATA)
            val cursor = contentResolver.query(contentUri, proj, null, null, null)
            cursor?.use {
                if (it.moveToFirst()) {
                    val columnIndex = it.getColumnIndexOrThrow(MediaStore.MediaColumns.DATA)
                    return it.getString(columnIndex)
                }
            }
        } catch (_: Exception) {}
        return null
    }

    private fun shareImageToWhatsApp(filePath: String, text: String): Boolean {
        try {
            val file = File(filePath)
            if (!file.exists()) return false

            val uri: Uri = FileProvider.getUriForFile(this, "$packageName.fileprovider", file)

            val intent = Intent(Intent.ACTION_SEND).apply {
                type = "image/png"
                putExtra(Intent.EXTRA_STREAM, uri)
                clipData = ClipData.newRawUri("", uri)
                if (text.isNotEmpty()) {
                    putExtra(Intent.EXTRA_TEXT, text)
                }
                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            }

            // Try opening WhatsApp or WhatsApp Business directly, fallback to chooser
            val whatsappIntent = Intent(intent).apply { setPackage("com.whatsapp") }
            val whatsappBizIntent = Intent(intent).apply { setPackage("com.whatsapp.w4b") }

            if (whatsappIntent.resolveActivity(packageManager) != null) {
                startActivity(whatsappIntent)
            } else if (whatsappBizIntent.resolveActivity(packageManager) != null) {
                startActivity(whatsappBizIntent)
            } else {
                val chooser = Intent.createChooser(intent, "Share Slip Image")
                chooser.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                startActivity(chooser)
            }
            return true
        } catch (e: Exception) {
            e.printStackTrace()
            return false
        }
    }
}
