package com.arthabuanaprimacoal.abp_mobile

import io.flutter.embedding.android.FlutterFragmentActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import android.content.pm.PackageManager
import android.os.Build

class MainActivity : FlutterFragmentActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "abp_mobile/maps")
            .setMethodCallHandler { call, result ->
                if (call.method == "isConfigured") {
                    val metadata = packageManager.getApplicationInfo(packageName, PackageManager.GET_META_DATA).metaData
                    result.success(!metadata?.getString("com.google.android.geo.API_KEY").isNullOrBlank())
                } else if (call.method == "deviceInfo") {
                    val brand = Build.MANUFACTURER.trim().replaceFirstChar { it.uppercase() }
                    val model = Build.MODEL.trim()
                    val androidVersion = Build.VERSION.RELEASE
                    result.success("$brand $model · Android $androidVersion")
                } else {
                    result.notImplemented()
                }
            }
    }
}
